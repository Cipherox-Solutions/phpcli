<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/** How a command's result is written to STDOUT: --output=text|json|kv, or --json. */
enum OutputFormat: string
{
    case Text = 'text';
    case Json = 'json';
    case Kv = 'kv';
}
