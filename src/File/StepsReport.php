<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\File;

use Cipherox\PhpCli\Result;

/** @internal A file run as one --json or kv document: {"steps": [{"step", "command", "exit", "result"}]}. */
final readonly class StepsReport implements Result
{
    /** @param list<StepOutcome> $steps */
    public function __construct(public array $steps)
    {
    }
}
