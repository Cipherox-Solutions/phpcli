<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/** A prompt was shown in a run where nobody can answer it. */
final class NotInteractiveException extends UsageException
{
    public function __construct(public readonly string $question)
    {
        parent::__construct("Prompt '$question' in a non-interactive run.");
    }
}
