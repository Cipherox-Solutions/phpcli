<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Testing;

/** One line a ScriptedTerminal returns; null text means the input was closed. */
final readonly class ScriptedLine
{
    public function __construct(public ?string $text)
    {
    }
}
