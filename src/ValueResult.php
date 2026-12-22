<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/** The outcome of Argument::validate(): the value, or the violation that stops it. */
final readonly class ValueResult
{
    private function __construct(
        public ?string $value,
        public ?Violation $violation,
    ) {
    }

    public static function ok(string $value): self
    {
        return new self($value, null);
    }

    public static function err(Violation $violation): self
    {
        return new self(null, $violation);
    }

    public function isOk(): bool
    {
        return $this->violation === null;
    }
}
