<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Output;

/** @internal How progress is drawn for one mode. A live region or a TUI widget is one more view. */
interface ProgressView
{
    public function show(int $done, int $total, string $label): void;

    public function finish(): void;
}
