<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/** @internal The text the application and the console show for phpcli's typed failures. */
final class Messages
{
    public static function violation(Violation $violation, Argument $argument): string
    {
        return match ($violation->reason) {
            ViolationReason::Empty => "$argument->name must not be empty",
            ViolationReason::NotAChoice => "$argument->name must be one of: " . implode(', ', $argument->choiceValues()),
            ViolationReason::NotYesOrNo => "$argument->name must be y or n",
            ViolationReason::BrokenRule => "$argument->name: " . self::ruleViolation(self::brokenRule($violation)),
        };
    }

    public static function ruleViolation(RuleViolation $violation): string
    {
        return match ($violation->kind) {
            RuleViolationKind::NotAWholeNumber => 'must be a whole number',
            RuleViolationKind::BelowMinimum => "must be at least $violation->limit",
            RuleViolationKind::AboveMaximum => "must be at most $violation->limit",
            RuleViolationKind::NotAnEmail => 'must be an email address',
            RuleViolationKind::NotAUrl => 'must be a URL',
            RuleViolationKind::NoDirectory => "no directory at $violation->value",
            RuleViolationKind::NoFile => "no file at $violation->value",
            RuleViolationKind::NoMatch, RuleViolationKind::Custom => $violation->message,
        };
    }

    public static function usage(UsageException $failure): string
    {
        return match (true) {
            $failure instanceof MissingArgumentException => 'Missing ' . implode(', ', array_map(
                static fn (Argument $argument): string => $argument->position === null ? "$argument->name=<value>" : "<$argument->name>",
                $failure->arguments,
            )) . '.',
            $failure instanceof InvalidValueException => self::violation($failure->violation, $failure->argument),
            $failure instanceof NotInteractiveException => "'$failure->question' needs an answer, and the input is not interactive.",
            default => $failure->getMessage(),
        };
    }

    public static function cancelled(CancelledException $cancelled): string
    {
        return match ($cancelled->reason) {
            CancelReason::Escape => 'Cancelled.',
            CancelReason::InputClosed => 'Input closed.',
        };
    }

    public static function unknownCommand(string $name, ?string $suggestion, string $toolName): string
    {
        $hint = $suggestion === null ? "Run: $toolName help" : "Did you mean '$suggestion'?";
        return "Unknown command '$name'. $hint";
    }

    private static function brokenRule(Violation $violation): RuleViolation
    {
        return $violation->rule ?? throw new \LogicException('A BrokenRule violation always carries its rule violation.');
    }
}
