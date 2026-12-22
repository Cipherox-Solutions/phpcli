<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/** Application::call() was given a command name the tool does not have. */
final class UnknownCommandException extends UsageException
{
    public function __construct(
        public readonly string $commandName,
        public readonly ?string $suggestion,
    ) {
        parent::__construct("Unknown command '$commandName'.");
    }
}
