<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Tests\Fixtures;

use Cipherox\PhpCli\Result;

final readonly class Release implements Result
{
    public function __construct(
        public string $target,
        public int $replicas,
    ) {
    }
}
