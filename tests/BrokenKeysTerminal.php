<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Tests;

use Cipherox\PhpCli\Terminal\KeyPress;
use Cipherox\PhpCli\Terminal\Terminal;
use Cipherox\PhpCli\TerminalException;

/** Claims key support, but every key read fails, like a terminal whose mode cannot be set. */
final class BrokenKeysTerminal implements Terminal
{
    private string $errorOutput = '';

    public function errorOutput(): string
    {
        return $this->errorOutput;
    }

    public function isInteractive(): bool
    {
        return true;
    }

    public function supportsKeys(): bool
    {
        return true;
    }

    public function supportsColor(): bool
    {
        return true;
    }

    public function write(string $text): void
    {
    }

    public function writeError(string $text): void
    {
        $this->errorOutput .= $text;
    }

    public function readLine(): ?string
    {
        return null;
    }

    /** @throws TerminalException */
    public function readKey(): KeyPress
    {
        throw new TerminalException('Could not read the terminal mode with stty.');
    }
}
