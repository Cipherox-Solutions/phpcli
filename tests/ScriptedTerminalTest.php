<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Tests;

use Cipherox\PhpCli\Terminal\Key;
use Cipherox\PhpCli\Terminal\KeyPress;
use Cipherox\PhpCli\Testing\ScriptedTerminal;
use LogicException;
use PHPUnit\Framework\TestCase;

final class ScriptedTerminalTest extends TestCase
{
    public function testReturnsScriptedLinesAndKeysInOrder(): void
    {
        $terminal = ScriptedTerminal::interactive('a', null)->withKeys(new KeyPress(Key::Down));

        self::assertTrue($terminal->supportsKeys());
        self::assertFalse($terminal->supportsColor());
        self::assertSame('a', $terminal->readLine());
        self::assertTrue($terminal->hasUnreadInput());
        self::assertNull($terminal->readLine());
        self::assertSame(Key::Down, $terminal->readKey()->key);
        self::assertFalse($terminal->hasUnreadInput());
    }

    public function testNonInteractiveHasNoKeys(): void
    {
        $terminal = ScriptedTerminal::nonInteractive()->withKeys(new KeyPress(Key::Enter));

        self::assertFalse($terminal->isInteractive());
        self::assertFalse($terminal->supportsKeys());
    }

    public function testReadingPastTheScriptFails(): void
    {
        $terminal = ScriptedTerminal::interactive();
        $terminal->write('Name? ');

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage("A line was read but none is scripted. Output so far:\nName? ");
        $terminal->readLine();
    }

    public function testReadingAnUnscriptedKeyFails(): void
    {
        $this->expectException(LogicException::class);
        ScriptedTerminal::interactive()->readKey();
    }

    public function testConstructorTakesTheWholeScript(): void
    {
        $terminal = new ScriptedTerminal(['yes'], [new KeyPress(Key::Enter)], interactive: true, ansi: true);

        self::assertTrue($terminal->isInteractive());
        self::assertTrue($terminal->supportsKeys());
        self::assertTrue($terminal->supportsColor());
        self::assertSame('yes', $terminal->readLine());
        self::assertSame(Key::Enter, $terminal->readKey()->key);
        self::assertFalse($terminal->hasUnreadInput());
    }
}
