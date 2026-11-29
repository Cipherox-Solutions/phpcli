<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

use RuntimeException;

/** The user pressed Esc at a prompt or closed the input. The application exits with 130. */
final class CancelledException extends RuntimeException
{
}
