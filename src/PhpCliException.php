<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/** Base of the checked exceptions phpcli throws: callers declare them with @throws or catch them. */
abstract class PhpCliException extends \RuntimeException
{
}
