<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Tests;

use Cipherox\PhpCli\InvalidDefinition;
use Cipherox\PhpCli\Table;
use PHPUnit\Framework\TestCase;

final class TableTest extends TestCase
{
    public function testPadsColumnsToTheWidestCell(): void
    {
        $table = Table::of('name', 'enabled', 'size')
            ->row('page_file', true, 4096)
            ->row('telemetry_off', false, null);

        self::assertSame(
            "name           enabled  size\n"
            . "-------------  -------  ----\n"
            . "page_file      yes      4096\n"
            . "telemetry_off  no\n",
            $table->render(),
        );
    }

    public function testCountsWideCharactersByDisplayWidth(): void
    {
        self::assertSame("名前  x\nab    y\n", Table::of('a', 'b')->withoutHeader()->row('名前', 'x')->row('ab', 'y')->render());
    }

    public function testNoRowsIsEmpty(): void
    {
        $table = Table::of('a');

        self::assertTrue($table->isEmpty());
        self::assertSame('', $table->render());
    }

    public function testIsImmutable(): void
    {
        $empty = Table::of('a');
        self::assertFalse($empty->row('x')->isEmpty());

        self::assertTrue($empty->isEmpty());
    }

    public function testRowWithTheWrongNumberOfCellsFails(): void
    {
        $this->expectException(InvalidDefinition::class);
        Table::of('a', 'b')->row('only one');
    }

    public function testTableWithoutColumnsFails(): void
    {
        $this->expectException(InvalidDefinition::class);
        Table::of();
    }

    public function testDuplicateColumnsFail(): void
    {
        $this->expectException(InvalidDefinition::class);
        Table::of('name', 'name');
    }

    public function testJsonHasOneObjectPerRow(): void
    {
        $table = Table::of('name', 'size')
            ->row('a.txt', 3)
            ->row('b.txt', null);

        self::assertSame(
            '[{"name":"a.txt","size":3},{"name":"b.txt","size":null}]',
            json_encode($table, JSON_THROW_ON_ERROR),
        );
    }
}
