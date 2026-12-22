<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/** Required arguments were not given, and nobody can be asked for them. Names every one that is missing. */
final class MissingArgumentException extends UsageException
{
    /** @param non-empty-list<Argument> $arguments */
    public function __construct(public readonly array $arguments)
    {
        $names = implode(', ', array_map(static fn (Argument $argument): string => $argument->name, $arguments));
        parent::__construct("Missing arguments: $names.");
    }
}
