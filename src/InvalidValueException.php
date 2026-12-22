<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/** A value given for an argument is not valid, and nobody can be asked for a better one. */
final class InvalidValueException extends UsageException
{
    public function __construct(
        public readonly Argument $argument,
        public readonly Violation $violation,
    ) {
        parent::__construct("Invalid value for argument '$argument->name': {$violation->reason->name}.");
    }
}
