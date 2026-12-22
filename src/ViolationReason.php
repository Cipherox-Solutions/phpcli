<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

enum ViolationReason
{
    case Empty;
    case NotAChoice;
    case NotYesOrNo;
    case BrokenRule;
}
