<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/** The user pressed Esc at a prompt or closed the input. The application exits with 130. */
final class CancelledException extends PhpCliException
{
    public function __construct(public readonly CancelReason $reason)
    {
        parent::__construct('Cancelled: ' . $reason->name);
    }
}
