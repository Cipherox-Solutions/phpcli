<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

use Icphp\Core\Attribute\Open;

/**
 * The command was called wrongly. The application prints the message and a hint to the command's help,
 * and exits with 2. Throw it from run() with a message for the user; the subclasses carry typed details.
 */
#[Open]
class UsageException extends PhpCliException
{
}
