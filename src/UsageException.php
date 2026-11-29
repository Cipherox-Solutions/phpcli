<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

use RuntimeException;

/** The command was called wrongly. The application prints the message and the command's usage, and exits with 2. */
final class UsageException extends RuntimeException
{
}
