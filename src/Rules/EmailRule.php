<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Rules;

use Cipherox\PhpCli\Rule;
use Cipherox\PhpCli\RuleResult;
use Cipherox\PhpCli\RuleViolation;
use Cipherox\PhpCli\RuleViolationKind;

final class EmailRule extends Rule
{
    #[\Override]
    public function check(string $value): RuleResult
    {
        return filter_var($value, FILTER_VALIDATE_EMAIL) !== false
            ? RuleResult::ok($value)
            : RuleResult::err(new RuleViolation(RuleViolationKind::NotAnEmail, $value));
    }
}
