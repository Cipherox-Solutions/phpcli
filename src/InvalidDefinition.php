<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/** A command, argument or choice is declared wrongly. It is a bug in the tool, so it is not checked. */
final class InvalidDefinition extends \LogicException
{
}
