<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Output;

use Cipherox\PhpCli\Terminal\Terminal;

/** @internal Plain mode: a line on STDERR at each tenth of the work, so logs stay short. */
final class LineProgress implements ProgressView
{
    private int $shownTenth = -1;

    public function __construct(private readonly Terminal $terminal)
    {
    }

    public function show(int $done, int $total, string $label): void
    {
        $tenth = $total === 0 ? 10 : intdiv($done * 10, $total);
        if ($tenth === $this->shownTenth) {
            return;
        }
        $this->shownTenth = $tenth;
        $this->terminal->writeError(ProgressText::of($done, $total, $label) . "\n");
    }

    public function finish(): void
    {
    }
}
