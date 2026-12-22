<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Tests;

use Cipherox\PhpCli\Examples\WordCount;
use Cipherox\PhpCli\InvalidDefinition;
use Cipherox\PhpCli\Output\ResultWriter;
use Cipherox\PhpCli\OutputFormat;
use Cipherox\PhpCli\Result;
use Cipherox\PhpCli\Table;
use Cipherox\PhpCli\Tests\Fixtures\Deployment;
use PHPUnit\Framework\TestCase;

final class ResultWriterTest extends TestCase
{
    public function testTextIsAnAlignedKeyValueList(): void
    {
        self::assertSame(
            "folder  src\nfiles   3\nwords   120\n",
            ResultWriter::render(new WordCount('src', 3, 120), OutputFormat::Text),
        );
    }

    public function testJsonHoldsNestedValuesEnumsAndDates(): void
    {
        $json = ResultWriter::render(new Deployment(), OutputFormat::Json);

        self::assertSame(
            [
                'name' => 'api',
                'live' => true,
                'owner' => null,
                'hosts' => ['a.example', 'b.example'],
                'format' => 'kv',
                'at' => '2026-01-02T03:04:05+00:00',
                'note' => "line one\nline two",
            ],
            json_decode($json, true, flags: JSON_THROW_ON_ERROR),
        );
    }

    public function testKvFlattensWithDottedKeys(): void
    {
        self::assertSame(
            "name=api\nlive=true\nowner=\nhosts.0=a.example\nhosts.1=b.example\nformat=kv\n"
            . "at=2026-01-02T03:04:05+00:00\nnote=\"line one\\nline two\"\n",
            ResultWriter::render(new Deployment(), OutputFormat::Kv),
        );
    }

    public function testATableIsTextOrRows(): void
    {
        $table = Table::of('name', 'size')->row('a.txt', 3);

        self::assertSame("name   size\n-----  ----\na.txt  3\n", ResultWriter::render($table, OutputFormat::Text));
        self::assertSame("0.name=a.txt\n0.size=3\n", ResultWriter::render($table, OutputFormat::Kv));
    }

    public function testAStringableResultIsWrittenAsItsText(): void
    {
        $result = new readonly class () implements Result, \Stringable {
            public function __construct(
                public string $hidden = 'not shown in text',
            ) {
            }

            public function __toString(): string
            {
                return 'Deployed.';
            }
        };

        self::assertSame("Deployed.\n", ResultWriter::render($result, OutputFormat::Text));
        self::assertSame("hidden=not shown in text\n", ResultWriter::render($result, OutputFormat::Kv));
    }

    public function testAnUnsupportedValueFails(): void
    {
        $handle = fopen('php://memory', 'r');
        self::assertIsResource($handle);
        $result = new readonly class ($handle) implements Result {
            /** @param resource $handle */
            public function __construct(
                public mixed $handle,
            ) {
            }
        };

        $this->expectException(InvalidDefinition::class);
        ResultWriter::render($result, OutputFormat::Json);
    }
}
