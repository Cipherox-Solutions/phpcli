<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\File;

use Cipherox\PhpCli\Command;
use Cipherox\PhpCli\Input;

/** @internal One checked step of a file: the command and the Input the command line would have given it. */
final readonly class Step
{
    public function __construct(
        public int $index,
        public Command $command,
        public Input $input,
    ) {
    }
}
