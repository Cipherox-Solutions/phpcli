<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Tests;

use Cipherox\PhpCli\Terminal\KeyPress;
use Cipherox\PhpCli\Terminal\Terminal;
use Cipherox\PhpCli\TerminalException;
use Icphp\Core\Attribute\Throws;

/** Claims key support, but every key read fails, like a terminal whose mode cannot be set. */
final class BrokenKeysTerminal implements Terminal
{
    private string $errorOutput = '';

    public function errorOutput(): string
    {
        return $this->errorOutput;
    }

    #[\Override]
    public function isInteractive(): bool
    {
        return true;
    }

    #[\Override]
    public function supportsKeys(): bool
    {
        return true;
    }

    #[\Override]
    public function supportsColor(): bool
    {
        return true;
    }

    #[\Override]
    public function write(string $text): void
    {
    }

    #[\Override]
    public function writeError(string $text): void
    {
        $this->errorOutput .= $text;
    }

    #[\Override]
    public function readLine(): ?string
    {
        return null;
    }

    #[\Override]
    #[Throws(TerminalException::class)]
    public function readKey(): KeyPress
    {
        throw new TerminalException('Could not read the terminal mode with stty.');
    }
}
