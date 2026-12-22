<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/**
 * Why a value breaks a rule. $limit is the bound for BelowMinimum and AboveMaximum; $message is the text the
 * rule's author wrote for NoMatch and Custom, shown to the user as it is.
 */
final readonly class RuleViolation
{
    public function __construct(
        public RuleViolationKind $kind,
        public string $value,
        public int $limit = 0,
        public string $message = '',
    ) {
    }

    /** For a rule of your own: the message is shown to the user after the argument's name. */
    public static function custom(string $value, string $message): self
    {
        return new self(RuleViolationKind::Custom, $value, message: $message);
    }
}
