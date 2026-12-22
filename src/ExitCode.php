<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/** The exit codes the application itself returns. A command may return any other code from run(). */
enum ExitCode: int
{
    case Success = 0;
    case Failure = 1;
    case Usage = 2;
    case Cancelled = 130;
}
