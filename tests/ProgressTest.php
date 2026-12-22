<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Tests;

use Cipherox\PhpCli\Console;
use Cipherox\PhpCli\InvalidDefinition;
use Cipherox\PhpCli\Mode;
use Cipherox\PhpCli\Progress;
use Cipherox\PhpCli\Testing\ScriptedTerminal;
use PHPUnit\Framework\TestCase;

final class ProgressTest extends TestCase
{
    public function testATerminalRedrawsOneLine(): void
    {
        $terminal = ScriptedTerminal::interactive()->withAnsi();

        $this->countTo(2, new Console($terminal));

        self::assertSame(
            "\r\033[2K[##########..........] 1/2 50% one"
            . "\r\033[2K[####################] 2/2 100% two\n",
            $terminal->errorOutput(),
        );
        self::assertSame('', $terminal->output());
    }

    public function testPlainModeWritesALineEachTenth(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();

        $this->countTo(20, new Console($terminal));

        self::assertSame(11, substr_count($terminal->errorOutput(), "\n"));
        self::assertStringEndsWith("20/20 100% step 20\n", $terminal->errorOutput());
    }

    public function testSilentShowsNothingAndReturnsTheWork(): void
    {
        $terminal = ScriptedTerminal::interactive()->withAnsi();

        self::assertSame(3, $this->countTo(3, new Console($terminal, new Mode(silent: true))));
        self::assertSame('', $terminal->errorOutput());
    }

    public function testStopsAtTheTotal(): void
    {
        $done = (new Console(ScriptedTerminal::nonInteractive()))->progress(2, function (Progress $progress): int {
            $progress->advance(5);

            return $progress->done();
        });

        self::assertSame(2, $done);
    }

    public function testGoingBackFails(): void
    {
        $this->expectException(InvalidDefinition::class);

        (new Console(ScriptedTerminal::nonInteractive()))->progress(2, function (Progress $progress): void {
            $progress->advance(-1);
        });
    }

    public function testANegativeTotalFails(): void
    {
        $this->expectException(InvalidDefinition::class);

        (new Console(ScriptedTerminal::nonInteractive()))->progress(-1, static fn (): null => null);
    }

    private function countTo(int $total, Console $console): int
    {
        return $console->progress($total, function (Progress $progress) use ($total): int {
            $labels = ['one', 'two'];
            for ($step = 1; $step <= $total; $step++) {
                $progress->advance(label: $labels[$step - 1] ?? "step $step");
            }

            return $progress->done();
        });
    }
}
