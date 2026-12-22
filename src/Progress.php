<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

use Cipherox\PhpCli\Output\ProgressView;

/**
 * Work done in steps, from Console::progress(). The console draws it for the mode:
 * a bar redrawn in place on a terminal, a line now and then in plain mode, nothing when silent.
 */
final class Progress
{
    private int $done = 0;

    /** @internal Created by Console::progress(). */
    public function __construct(
        public readonly int $total,
        private readonly ProgressView $view,
    ) {
        if ($total < 0) {
            throw new InvalidDefinition("Progress cannot have a negative total ($total).");
        }
    }

    /** Marks $steps more as done; $label names what is being worked on. */
    public function advance(int $steps = 1, string $label = ''): void
    {
        if ($steps < 0) {
            throw new InvalidDefinition("Progress cannot go back ($steps steps).");
        }
        $this->done = min($this->total, $this->done + $steps);
        $this->view->show($this->done, $this->total, $label);
    }

    public function done(): int
    {
        return $this->done;
    }
}
