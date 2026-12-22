<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/** A file of steps, or the values given to Application::call(), cannot run. Lists every problem found. */
final class InvalidInputException extends UsageException
{
    /** @param non-empty-list<InputProblem> $problems */
    public function __construct(public readonly array $problems, ?\Throwable $previous = null)
    {
        $paths = implode(', ', array_map(static fn (InputProblem $problem): string => "$problem->path ({$problem->kind->name})", $problems));
        parent::__construct("Invalid input: $paths.", 0, $previous);
    }
}
