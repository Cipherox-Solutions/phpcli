<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/** An argument applies only when an earlier argument holds one of these values. */
final readonly class Condition
{
    /** @param list<string> $values */
    public function __construct(
        public string $argument,
        public array $values,
    ) {
        if ($values === []) {
            throw new InvalidDefinition("A condition on '$argument' needs at least one value.");
        }
    }
}
