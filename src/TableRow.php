<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

use Icphp\Core\StringList;

final readonly class TableRow
{
    public function __construct(public StringList $cells)
    {
    }
}
