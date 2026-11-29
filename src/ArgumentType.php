<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

enum ArgumentType
{
    case Text;
    case Choice;
    case Confirm;
}
