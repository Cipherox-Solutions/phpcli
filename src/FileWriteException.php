<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/** --save could not write its file. */
final class FileWriteException extends PhpCliException
{
    public function __construct(public readonly string $path)
    {
        parent::__construct("Cannot write $path.");
    }
}
