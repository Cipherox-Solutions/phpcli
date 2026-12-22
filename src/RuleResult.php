<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/** The outcome of Rule::check(): the value, or what is wrong with it. */
final readonly class RuleResult
{
    private function __construct(
        public ?string $value,
        public ?RuleViolation $violation,
    ) {
    }

    public static function ok(string $value): self
    {
        return new self($value, null);
    }

    public static function err(RuleViolation $violation): self
    {
        return new self(null, $violation);
    }

    public function isOk(): bool
    {
        return $this->violation === null;
    }
}
