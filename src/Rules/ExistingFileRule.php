<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Rules;

use Cipherox\PhpCli\Rule;
use Cipherox\PhpCli\RuleResult;
use Cipherox\PhpCli\RuleViolation;
use Cipherox\PhpCli\RuleViolationKind;

final class ExistingFileRule extends Rule
{
    #[\Override]
    public function check(string $value): RuleResult
    {
        return is_file($value)
            ? RuleResult::ok($value)
            : RuleResult::err(new RuleViolation(RuleViolationKind::NoFile, $value));
    }
}
