<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Tests;

use Cipherox\PhpCli\Table;
use PHPUnit\Framework\TestCase;

final class TableTest extends TestCase
{
    public function testPadsColumnsToTheWidestCell(): void
    {
        $table = Table::render([
            ['name' => 'page_file', 'enabled' => true, 'size' => 4096],
            ['name' => 'telemetry_off', 'enabled' => false, 'size' => null],
        ]);

        self::assertSame(
            "name           enabled  size\n"
            . "-------------  -------  ----\n"
            . "page_file      yes      4096\n"
            . "telemetry_off  no\n",
            $table,
        );
    }

    public function testCountsWideCharactersByDisplayWidth(): void
    {
        self::assertSame("名前  x\nab    y\n", Table::render([['a' => '名前', 'b' => 'x'], ['a' => 'ab', 'b' => 'y']], false));
    }

    public function testNoRowsIsEmpty(): void
    {
        self::assertSame('', Table::render([]));
    }
}
