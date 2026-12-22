<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Output;

/** @internal Silent mode: progress draws nothing. */
final class HiddenProgress implements ProgressView
{
    public function show(int $done, int $total, string $label): void
    {
    }

    public function finish(): void
    {
    }
}
