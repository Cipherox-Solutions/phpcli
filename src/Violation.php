<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/** Why a value does not fit an argument. $rule is set when the reason is BrokenRule. */
final readonly class Violation
{
    public function __construct(
        public string $argument,
        public ViolationReason $reason,
        public ?RuleViolation $rule = null,
    ) {
        if (($reason === ViolationReason::BrokenRule) !== ($rule !== null)) {
            throw new \LogicException('A violation carries a rule violation exactly when its reason is BrokenRule.');
        }
    }
}
