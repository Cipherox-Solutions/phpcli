<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Terminal;

final readonly class KeyPress
{
    public function __construct(
        public Key $key,
        public string $character = '',
    ) {
    }

    public static function character(string $character): self
    {
        return new self(Key::Character, $character);
    }
}
