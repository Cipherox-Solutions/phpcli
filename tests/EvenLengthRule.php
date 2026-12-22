<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Tests;

use Cipherox\PhpCli\Rule;
use Cipherox\PhpCli\RuleResult;
use Cipherox\PhpCli\RuleViolation;

final class EvenLengthRule extends Rule
{
    #[\Override]
    public function check(string $value): RuleResult
    {
        return strlen($value) % 2 === 0
            ? RuleResult::ok($value)
            : RuleResult::err(RuleViolation::custom($value, 'needs an even length'));
    }
}
