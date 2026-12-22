<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Rules;

use Cipherox\PhpCli\InvalidDefinition;
use Cipherox\PhpCli\Rule;
use Cipherox\PhpCli\RuleResult;
use Cipherox\PhpCli\RuleViolation;
use Cipherox\PhpCli\RuleViolationKind;

final class IntegerRule extends Rule
{
    public function __construct(
        private readonly ?int $minimum = null,
        private readonly ?int $maximum = null,
    ) {
        if ($minimum !== null && $maximum !== null && $minimum > $maximum) {
            throw new InvalidDefinition("An integer rule cannot have a minimum ($minimum) above its maximum ($maximum).");
        }
    }

    public function schema(): array
    {
        return array_filter(['type' => 'integer', 'minimum' => $this->minimum, 'maximum' => $this->maximum], static fn (mixed $value): bool => $value !== null);
    }

    public function check(string $value): RuleResult
    {
        $number = filter_var($value, FILTER_VALIDATE_INT);
        if (!is_int($number)) {
            return RuleResult::err(new RuleViolation(RuleViolationKind::NotAWholeNumber, $value));
        }
        if ($this->minimum !== null && $number < $this->minimum) {
            return RuleResult::err(new RuleViolation(RuleViolationKind::BelowMinimum, $value, $this->minimum));
        }
        if ($this->maximum !== null && $number > $this->maximum) {
            return RuleResult::err(new RuleViolation(RuleViolationKind::AboveMaximum, $value, $this->maximum));
        }
        return RuleResult::ok($value);
    }
}
