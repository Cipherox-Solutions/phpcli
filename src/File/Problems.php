<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\File;

use Cipherox\PhpCli\InputProblem;
use Cipherox\PhpCli\InvalidInputException;

/** @internal Collects every problem in a file or a call, so all of them are reported at once. */
final class Problems
{
    /** @var list<InputProblem> */
    private array $problems = [];

    public function add(InputProblem ...$problems): void
    {
        foreach ($problems as $problem) {
            $this->problems[] = $problem;
        }
    }

    public function count(): int
    {
        return count($this->problems);
    }

    // One problem per path: a default that does not fit is reported once, not for every step it reaches.
    /** @throws InvalidInputException */
    public function throwIfAny(): void
    {
        $byPath = [];
        foreach ($this->problems as $problem) {
            $byPath[$problem->path] ??= $problem;
        }
        $unique = array_values($byPath);
        if ($unique !== []) {
            throw new InvalidInputException($unique);
        }
    }
}
