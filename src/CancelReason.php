<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

enum CancelReason
{
    case Escape;
    case InputClosed;
}
