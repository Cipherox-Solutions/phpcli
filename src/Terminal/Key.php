<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Terminal;

enum Key
{
    case Up;
    case Down;
    case Enter;
    case Escape;
    case Character;
    case Other;
}
