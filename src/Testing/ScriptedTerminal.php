<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Testing;

use Cipherox\PhpCli\Terminal\KeyPress;
use Cipherox\PhpCli\Terminal\Terminal;
use LogicException;

/**
 * A terminal for tests: input is given up front, output is collected.
 * Reading past the scripted input fails, so a test never hangs on a prompt it did not expect.
 */
final class ScriptedTerminal implements Terminal
{
    private string $output = '';
    private string $errorOutput = '';
    private readonly bool $keysScripted;

    /**
     * @param list<string|null> $lines lines returned by readLine, in order; null means the input was closed
     * @param list<KeyPress> $keys keys returned by readKey, in order; a non-empty list turns key support on
     * @param bool $ansi whether escape codes (colors, redrawing a choice list) are supported
     */
    public function __construct(
        private array $lines = [],
        private array $keys = [],
        private readonly bool $interactive = true,
        private readonly bool $ansi = false,
    ) {
        $this->keysScripted = $keys !== [];
    }

    public static function nonInteractive(): self
    {
        return new self([], [], false);
    }

    public function isInteractive(): bool
    {
        return $this->interactive;
    }

    public function supportsKeys(): bool
    {
        return $this->interactive && $this->keysScripted;
    }

    public function supportsColor(): bool
    {
        return $this->ansi;
    }

    public function write(string $text): void
    {
        $this->output .= $text;
    }

    public function writeError(string $text): void
    {
        $this->errorOutput .= $text;
    }

    public function readLine(): ?string
    {
        if ($this->lines === []) {
            throw new LogicException("A line was read but none is scripted. Output so far:\n" . $this->output);
        }
        return array_shift($this->lines);
    }

    public function readKey(): KeyPress
    {
        if ($this->keys === []) {
            throw new LogicException("A key was read but none is scripted. Output so far:\n" . $this->output);
        }
        return array_shift($this->keys);
    }

    public function output(): string
    {
        return $this->output;
    }

    public function errorOutput(): string
    {
        return $this->errorOutput;
    }

    public function hasUnreadInput(): bool
    {
        return $this->lines !== [] || $this->keys !== [];
    }
}
