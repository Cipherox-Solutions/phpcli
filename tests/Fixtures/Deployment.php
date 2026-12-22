<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Tests\Fixtures;

use Cipherox\PhpCli\OutputFormat;
use Cipherox\PhpCli\Result;
use DateTimeImmutable;

/** A result with nested values, an enum, a date and a multi-line note. */
final readonly class Deployment implements Result
{
    /** @param list<string> $hosts */
    public function __construct(
        public string $name = 'api',
        public bool $live = true,
        public ?string $owner = null,
        public array $hosts = ['a.example', 'b.example'],
        public OutputFormat $format = OutputFormat::Kv,
        public DateTimeImmutable $at = new DateTimeImmutable('2026-01-02T03:04:05+00:00'),
        public string $note = "line one\nline two",
    ) {
    }
}
