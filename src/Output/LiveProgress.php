<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Output;

use Cipherox\PhpCli\Terminal\Terminal;

/** @internal Interactive terminal: one line on STDERR, redrawn in place. */
final class LiveProgress implements ProgressView
{
    private bool $drawn = false;

    public function __construct(private readonly Terminal $terminal)
    {
    }

    public function show(int $done, int $total, string $label): void
    {
        $this->drawn = true;
        $this->terminal->writeError("\r\033[2K" . ProgressText::bar($done, $total) . ' ' . ProgressText::of($done, $total, $label));
    }

    public function finish(): void
    {
        if ($this->drawn) {
            $this->terminal->writeError("\n");
        }
    }
}
