<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/** A required argument was not given, and nobody can be asked for it. */
final class MissingArgumentException extends UsageException
{
    public function __construct(public readonly Argument $argument)
    {
        parent::__construct("Missing argument '$argument->name'.");
    }
}
