<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Tests;

use Cipherox\PhpCli\InvalidDefinition;
use Cipherox\PhpCli\Rule;
use Cipherox\PhpCli\RuleViolationKind;
use PHPUnit\Framework\TestCase;

final class RuleTest extends TestCase
{
    public function testValidValuesPass(): void
    {
        self::assertTrue(Rule::email()->check('a@b.co')->isOk());
        self::assertTrue(Rule::url()->check('https://cipherox.com')->isOk());
        self::assertTrue(Rule::existingDirectory()->check(__DIR__)->isOk());
        self::assertTrue(Rule::existingFile()->check(__FILE__)->isOk());
        self::assertTrue(Rule::pattern('/^[a-z]+$/', 'lower case')->check('abc')->isOk());
        $port = Rule::integer(1, 65535)->check('443');
        self::assertTrue($port->isOk());
        self::assertSame('443', $port->value);
    }

    public function testEachRuleReportsItsKind(): void
    {
        self::assertKind(RuleViolationKind::NotAnEmail, Rule::email(), 'a@');
        self::assertKind(RuleViolationKind::NotAUrl, Rule::url(), 'cipherox');
        self::assertKind(RuleViolationKind::NoDirectory, Rule::existingDirectory(), __FILE__);
        self::assertKind(RuleViolationKind::NoFile, Rule::existingFile(), __DIR__);
        self::assertKind(RuleViolationKind::NoMatch, Rule::pattern('/^[a-z]+$/', 'lower case'), 'Abc');
        self::assertKind(RuleViolationKind::NotAWholeNumber, Rule::integer(), '1.5');
        self::assertKind(RuleViolationKind::BelowMinimum, Rule::integer(2), '1');
        self::assertKind(RuleViolationKind::AboveMaximum, Rule::integer(null, 9), '10');
        self::assertKind(RuleViolationKind::Custom, new EvenLengthRule(), 'abc');
    }

    public function testViolationCarriesItsDetails(): void
    {
        $belowMinimum = Rule::integer(2)->check('1');
        $violation = $belowMinimum->violation ?? self::fail('1 is below the minimum.');
        self::assertSame(2, $violation->limit);
        self::assertSame('1', $violation->value);

        $noMatch = Rule::pattern('/^[a-z]+$/', 'lower case')->check('Abc');
        self::assertFalse($noMatch->isOk());
        self::assertSame('lower case', $noMatch->violation?->message);
    }

    public function testInvalidPatternFailsAtDeclaration(): void
    {
        $this->expectException(InvalidDefinition::class);
        Rule::pattern('/[a-z', 'broken');
    }

    public function testMinimumAboveMaximumFails(): void
    {
        $this->expectException(InvalidDefinition::class);
        Rule::integer(5, 1);
    }

    private static function assertKind(RuleViolationKind $kind, Rule $rule, string $value): void
    {
        $result = $rule->check($value);
        self::assertFalse($result->isOk(), "'$value' should break the rule");
        self::assertSame($kind, $result->violation?->kind);
    }
}
