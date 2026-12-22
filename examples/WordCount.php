<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Examples;

use Cipherox\PhpCli\Result;

/** The result of count-words: written as text, JSON or kv lines by the application. */
final readonly class WordCount implements Result
{
    public function __construct(
        public string $folder,
        public int $files,
        public int $words,
    ) {
    }
}
