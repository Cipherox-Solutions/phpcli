<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Rules;

use Cipherox\PhpCli\InvalidDefinition;
use Cipherox\PhpCli\Rule;
use Cipherox\PhpCli\RuleResult;
use Cipherox\PhpCli\RuleViolation;
use Cipherox\PhpCli\RuleViolationKind;

final class PatternRule extends Rule
{
    public function __construct(
        private readonly string $regularExpression,
        private readonly string $message,
    ) {
        set_error_handler(static fn (): bool => true);
        try {
            $valid = preg_match($regularExpression, "") !== false;
        } finally {
            restore_error_handler();
        }
        if (!$valid) {
            throw new InvalidDefinition("'$regularExpression' is not a valid regular expression.");
        }
    }

    #[\Override]
    public function check(string $value): RuleResult
    {
        return preg_match($this->regularExpression, $value) === 1
            ? RuleResult::ok($value)
            : RuleResult::err(new RuleViolation(RuleViolationKind::NoMatch, $value, message: $this->message));
    }
}
