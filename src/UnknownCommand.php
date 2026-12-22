<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/** A command name the application does not know, with the closest known name when one is near. */
final readonly class UnknownCommand
{
    public function __construct(
        public string $name,
        public ?string $suggestion,
    ) {
    }
}
