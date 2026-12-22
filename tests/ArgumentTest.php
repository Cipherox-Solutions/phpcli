<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Tests;

use Cipherox\PhpCli\Argument;
use Cipherox\PhpCli\Choice;
use Cipherox\PhpCli\ChoiceList;
use Cipherox\PhpCli\InvalidDefinition;
use Cipherox\PhpCli\Rule;
use Cipherox\PhpCli\RuleViolationKind;
use Cipherox\PhpCli\Violation;
use Cipherox\PhpCli\ViolationReason;
use Icphp\Core\StringMap;
use PHPUnit\Framework\TestCase;

final class ArgumentTest extends TestCase
{
    public function testTextWithRule(): void
    {
        $port = Argument::text('port')->withRule(Rule::integer(1, 65535));

        $ok = $port->validate('8080');
        self::assertTrue($ok->isOk());
        self::assertSame('8080', $ok->value());

        $tooHigh = $port->validate('70000');
        self::assertTrue($tooHigh->isErr());
        self::assertSame(ViolationReason::BrokenRule, $tooHigh->error()->reason);
        self::assertSame(RuleViolationKind::AboveMaximum, $tooHigh->error()->rule?->kind);
        self::assertSame(65535, $tooHigh->error()->rule->limit);

        $empty = $port->validate('');
        self::assertTrue($empty->isErr());
        self::assertSame(ViolationReason::Empty, $empty->error()->reason);
        self::assertSame('port', $empty->error()->argument);
        self::assertTrue($port->isRequired());
    }

    public function testChoiceAcceptsOnlyItsValues(): void
    {
        $scope = Argument::choice('scope', Choice::list('user', 'machine'));

        self::assertSame(['user', 'machine'], $scope->choiceValues()->toArray());
        self::assertTrue($scope->validate('machine')->isOk());
        $wrong = $scope->validate('system');
        self::assertTrue($wrong->isErr());
        self::assertSame(ViolationReason::NotAChoice, $wrong->error()->reason);
    }

    public function testChoicesWithDescriptions(): void
    {
        $language = Argument::choice('language', new ChoiceList(new Choice('en', 'English'), new Choice('es', 'Spanish')));

        self::assertSame('Spanish', $language->choices->get(1)->description);
    }

    public function testConfirmNormalizesAnswers(): void
    {
        $force = Argument::confirm('force')->withDefault(false);

        self::assertSame('y', $force->normalize(' Yes '));
        self::assertSame('n', $force->normalize('0'));
        self::assertSame('maybe', $force->normalize('maybe'));
        $wrong = $force->validate('maybe');
        self::assertTrue($wrong->isErr());
        self::assertSame(ViolationReason::NotYesOrNo, $wrong->error()->reason);
        self::assertSame('n', $force->default);
        self::assertFalse($force->isRequired());
    }

    public function testUsageLabelAndCondition(): void
    {
        $scope = Argument::text('scope')->atPosition(1)->onlyWhen('action', 'set', 'unset');

        self::assertSame('<scope>', $scope->usageLabel());
        self::assertSame('scope=', Argument::text('scope')->usageLabel());
        self::assertTrue($scope->appliesGiven((new StringMap())->with('action', 'unset')));
        self::assertFalse($scope->appliesGiven((new StringMap())->with('action', 'list')));
        self::assertTrue(Argument::text('x')->appliesGiven(new StringMap()));
    }

    public function testConditionOnAnUndeclaredArgumentFails(): void
    {
        $this->expectException(InvalidDefinition::class);
        $this->expectExceptionMessage("Argument 'scope' depends on 'action', which must be declared before it.");
        Argument::text('scope')->onlyWhen('action', 'set')->appliesGiven(new StringMap());
    }

    public function testInvalidDefaultFailsAtDeclaration(): void
    {
        $this->expectException(InvalidDefinition::class);
        Argument::choice('scope', Choice::list('user', 'machine'))->withDefault('system');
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
        Argument::choice('scope', new ChoiceList());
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
