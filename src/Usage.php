<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/** An example call for a command's help page, without the tool name: new Usage('add <domain> <port>', 'map a domain'). */
final readonly class Usage
{
    public function __construct(
        public string $call,
        public string $meaning,
    ) {
    }
}
