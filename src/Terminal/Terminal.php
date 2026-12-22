<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Terminal;

use Cipherox\PhpCli\TerminalException;
use Icphp\Core\Attribute\Throws;

/**
 * Everything the framework reads from or writes to the user goes through this,
 * so commands can be tested with a scripted terminal instead of a real one.
 */
interface Terminal
{
    /** True when a person is at the keyboard: prompts may be shown. */
    public function isInteractive(): bool;

    /** True when single key presses (arrow keys) can be read. */
    public function supportsKeys(): bool;

    public function supportsColor(): bool;

    public function write(string $text): void;

    public function writeError(string $text): void;

    /** One line without its line ending, or null when input is closed. */
    public function readLine(): ?string;

    #[Throws(TerminalException::class)]
    public function readKey(): KeyPress;
}
