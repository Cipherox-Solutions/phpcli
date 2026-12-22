<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\File;

use Cipherox\PhpCli\Result;

/** @internal What one step of a file run gave: its exit code and its result, if it returned one. */
final readonly class StepOutcome
{
    public function __construct(
        public int $step,
        public string $command,
        public int $exit,
        public ?Result $result,
    ) {
    }
}
