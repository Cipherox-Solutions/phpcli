<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Tests;

use Cipherox\PhpCli\Argument;
use Cipherox\PhpCli\Choice;
use Cipherox\PhpCli\InvalidDefinition;
use Cipherox\PhpCli\Rule;
use Cipherox\PhpCli\RuleViolationKind;
use Cipherox\PhpCli\Violation;
use Cipherox\PhpCli\ViolationReason;
use PHPUnit\Framework\TestCase;

final class ArgumentTest extends TestCase
{
    public function testTextWithRule(): void
    {
        $port = Argument::text('port')->withRule(Rule::integer(1, 65535));

        $ok = $port->validate('8080');
        self::assertTrue($ok->isOk());
        self::assertSame('8080', $ok->value);

        $tooHigh = $port->validate('70000');
        $violation = $tooHigh->violation ?? self::fail('70000 should break the rule.');
        self::assertSame(ViolationReason::BrokenRule, $violation->reason);
        $broken = $violation->rule ?? self::fail('A broken rule should say which.');
        self::assertSame(RuleViolationKind::AboveMaximum, $broken->kind);
        self::assertSame(65535, $broken->limit);

        $empty = $port->validate('');
        $violation = $empty->violation ?? self::fail('An empty value should fail.');
        self::assertSame(ViolationReason::Empty, $violation->reason);
        self::assertSame('port', $violation->argument);
        self::assertTrue($port->isRequired());
    }

    public function testChoiceAcceptsOnlyItsValues(): void
    {
        $scope = Argument::choice('scope', ['user', 'machine']);

        self::assertSame(['user', 'machine'], $scope->choiceValues());
        self::assertTrue($scope->validate('machine')->isOk());
        $wrong = $scope->validate('system');
        self::assertFalse($wrong->isOk());
        self::assertSame(ViolationReason::NotAChoice, $wrong->violation?->reason);
    }

    public function testChoicesWithDescriptions(): void
    {
        $language = Argument::choice('language', ['en' => 'English', 'es' => 'Spanish']);

        self::assertEquals([new Choice('en', 'English'), new Choice('es', 'Spanish')], $language->choices);
    }

    public function testConfirmNormalizesAnswers(): void
    {
        $force = Argument::confirm('force')->withDefault(false);

        self::assertSame('y', $force->normalize(' Yes '));
        self::assertSame('n', $force->normalize('0'));
        self::assertSame('maybe', $force->normalize('maybe'));
        $wrong = $force->validate('maybe');
        self::assertFalse($wrong->isOk());
        self::assertSame(ViolationReason::NotYesOrNo, $wrong->violation?->reason);
        self::assertSame('n', $force->default);
        self::assertFalse($force->isRequired());
    }

    public function testUsageLabelAndCondition(): void
    {
        $scope = Argument::text('scope')->atPosition(1)->onlyWhen('action', 'set', 'unset');

        self::assertSame('<scope>', $scope->usageLabel());
        self::assertSame('scope=', Argument::text('scope')->usageLabel());
        self::assertTrue($scope->appliesGiven(['action' => 'unset']));
        self::assertFalse($scope->appliesGiven(['action' => 'list']));
        self::assertTrue(Argument::text('x')->appliesGiven([]));
    }

    public function testConditionOnAnUndeclaredArgumentFails(): void
    {
        $this->expectException(InvalidDefinition::class);
        $this->expectExceptionMessage("Argument 'scope' depends on 'action', which must be declared before it.");
        Argument::text('scope')->onlyWhen('action', 'set')->appliesGiven([]);
    }

    public function testInvalidDefaultFailsAtDeclaration(): void
    {
        $this->expectException(InvalidDefinition::class);
        Argument::choice('scope', ['user', 'machine'])->withDefault('system');
    }

    public function testInvalidNameFails(): void
    {
        $this->expectException(InvalidDefinition::class);
        Argument::text('has space');
    }

    public function testNegativePositionFails(): void
    {
        $this->expectException(InvalidDefinition::class);
        Argument::text('name')->atPosition(-1);
    }

    public function testEmptyChoiceListFails(): void
    {
        $this->expectException(InvalidDefinition::class);
        Argument::choice('scope', []);
    }

    public function testEmptyChoiceValueFails(): void
    {
        $this->expectException(InvalidDefinition::class);
        new Choice('');
    }

    public function testDependingOnItselfFails(): void
    {
        $this->expectException(InvalidDefinition::class);
        Argument::text('scope')->onlyWhen('scope', 'x');
    }

    public function testConditionWithoutValuesFails(): void
    {
        $this->expectException(InvalidDefinition::class);
        Argument::text('scope')->onlyWhen('action');
    }

    public function testBrokenRuleViolationNeedsItsRuleViolation(): void
    {
        $this->expectException(\LogicException::class);
        new Violation('name', ViolationReason::BrokenRule);
    }
}
