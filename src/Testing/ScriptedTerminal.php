<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Testing;

use Cipherox\PhpCli\Terminal\KeyPress;
use Cipherox\PhpCli\Terminal\KeyPressList;
use Cipherox\PhpCli\Terminal\Terminal;
use LogicException;

/**
 * A terminal for tests: input is given up front, output is collected.
 * Reading past the scripted input fails, so a test never hangs on a prompt it did not expect.
 *
 *   ScriptedTerminal::interactive('alice', null)            lines, null closes the input
 *   ScriptedTerminal::interactive()->withKeys(...$presses)  keys turn arrow-key menus on
 *   ScriptedTerminal::nonInteractive()                      every prompt fails
 */
final class ScriptedTerminal implements Terminal
{
    private string $output = '';
    private string $errorOutput = '';
    private int $linesRead = 0;
    private int $keysRead = 0;

    private function __construct(
        private readonly ScriptedLineList $lines,
        private readonly KeyPressList $keys,
        private readonly bool $interactive,
        private readonly bool $ansi,
    ) {
    }

    /** Lines returned by readLine, in order; null means the input was closed. */
    public static function interactive(?string ...$lines): self
    {
        $scripted = array_map(static fn (?string $line): ScriptedLine => new ScriptedLine($line), array_values($lines));
        return new self(new ScriptedLineList(...$scripted), new KeyPressList(), true, false);
    }

    public static function nonInteractive(): self
    {
        return new self(new ScriptedLineList(), new KeyPressList(), false, false);
    }

    /** Keys returned by readKey, in order; scripted keys turn key support on. */
    public function withKeys(KeyPress ...$keys): self
    {
        return new self($this->lines, new KeyPressList(...array_values($keys)), $this->interactive, $this->ansi);
    }

    /** Escape codes (colors, redrawing a choice list) are supported. */
    public function withAnsi(): self
    {
        return new self($this->lines, $this->keys, $this->interactive, true);
    }

    #[\Override]
    public function isInteractive(): bool
    {
        return $this->interactive;
    }

    #[\Override]
    public function supportsKeys(): bool
    {
        return $this->interactive && !$this->keys->isEmpty();
    }

    #[\Override]
    public function supportsColor(): bool
    {
        return $this->ansi;
    }

    #[\Override]
    public function write(string $text): void
    {
        $this->output .= $text;
    }

    #[\Override]
    public function writeError(string $text): void
    {
        $this->errorOutput .= $text;
    }

    #[\Override]
    public function readLine(): ?string
    {
        if (!$this->lines->has($this->linesRead)) {
            throw new LogicException("A line was read but none is scripted. Output so far:\n" . $this->output);
        }
        return $this->lines->get($this->linesRead++)->text;
    }

    #[\Override]
    public function readKey(): KeyPress
    {
        if (!$this->keys->has($this->keysRead)) {
            throw new LogicException("A key was read but none is scripted. Output so far:\n" . $this->output);
        }
        return $this->keys->get($this->keysRead++);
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
        return $this->lines->has($this->linesRead) || $this->keys->has($this->keysRead);
    }
}
