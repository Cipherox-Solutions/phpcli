<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

use Icphp\Core\StringList;

/** An argument applies only when an earlier argument holds one of these values. */
final readonly class Condition
{
    public function __construct(
        public string $argument,
        public StringList $values,
    ) {
        if ($values->isEmpty()) {
            throw new InvalidDefinition("A condition on '$argument' needs at least one value.");
        }
    }
}
