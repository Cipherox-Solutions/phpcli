<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Tests;

use Cipherox\PhpCli\CancelledException;
use Cipherox\PhpCli\CancelReason;
use Cipherox\PhpCli\Choice;
use Cipherox\PhpCli\ChoiceList;
use Cipherox\PhpCli\Console;
use Cipherox\PhpCli\InvalidDefinition;
use Cipherox\PhpCli\NotInteractiveException;
use Cipherox\PhpCli\Rule;
use Cipherox\PhpCli\Table;
use Cipherox\PhpCli\Terminal\Key;
use Cipherox\PhpCli\Terminal\KeyPress;
use Cipherox\PhpCli\Testing\ScriptedTerminal;
use PHPUnit\Framework\TestCase;

final class ConsoleTest extends TestCase
{
    public function testAskRepeatsUntilTheRulePasses(): void
    {
        $terminal = ScriptedTerminal::interactive('', 'eighty', '80');

        self::assertSame('80', (new Console($terminal))->ask('Port', null, Rule::integer(1, 65535)));
        self::assertSame("  An answer is needed.\n  must be a whole number\n", $terminal->errorOutput());
    }

    public function testAskTakesTheDefaultOnAnEmptyAnswer(): void
    {
        self::assertSame('eu', (new Console(ScriptedTerminal::interactive('')))->ask('Region', 'eu'));
    }

    public function testConfirm(): void
    {
        $terminal = ScriptedTerminal::interactive('maybe', 'yes', '');
        $console = new Console($terminal);

        self::assertTrue($console->confirm('Go?'));
        self::assertTrue($console->confirm('Again?', true));
        self::assertStringContainsString('Answer y or n.', $terminal->errorOutput());
        self::assertStringContainsString('[Y/n]', $terminal->output());
    }

    public function testChooseWithKeysReturnsTheValue(): void
    {
        $terminal = ScriptedTerminal::interactive()
            ->withKeys(new KeyPress(Key::Up), KeyPress::character('x'), new KeyPress(Key::Enter))
            ->withAnsi();

        self::assertSame('c', (new Console($terminal))->choose('Pick', Choice::list('a', 'b', 'c')));
    }

    public function testChooseByNumberValueOrDefault(): void
    {
        $console = new Console(ScriptedTerminal::interactive('2', 'c', ''));
        $choices = new ChoiceList(new Choice('a', 'first'), new Choice('b'), new Choice('c'));

        self::assertSame('b', $console->choose('Pick', $choices));
        self::assertSame('c', $console->choose('Pick', $choices));
        self::assertSame('b', $console->choose('Pick', $choices, 'b'));
    }

    public function testEscapeCancels(): void
    {
        $terminal = ScriptedTerminal::interactive()->withKeys(new KeyPress(Key::Escape))->withAnsi();

        try {
            (new Console($terminal))->choose('Pick', Choice::list('a'));
            self::fail('Esc should cancel.');
        } catch (CancelledException $cancelled) {
            self::assertSame(CancelReason::Escape, $cancelled->reason);
        }
    }

    public function testClosedInputCancels(): void
    {
        try {
            (new Console(ScriptedTerminal::interactive(null)))->ask('Name');
            self::fail('Closed input should cancel.');
        } catch (CancelledException $cancelled) {
            self::assertSame(CancelReason::InputClosed, $cancelled->reason);
        }
    }

    public function testPromptWhenNotInteractiveFails(): void
    {
        try {
            (new Console(ScriptedTerminal::nonInteractive()))->confirm('Go?');
            self::fail('A prompt without a person should fail.');
        } catch (NotInteractiveException $notInteractive) {
            self::assertSame('Go?', $notInteractive->question);
        }
    }

    public function testChooseWithADefaultThatIsNotAChoiceFails(): void
    {
        $this->expectException(InvalidDefinition::class);
        (new Console(ScriptedTerminal::interactive()))->choose('Pick', Choice::list('a'), 'b');
    }

    public function testChooseWithoutChoicesFails(): void
    {
        $this->expectException(InvalidDefinition::class);
        (new Console(ScriptedTerminal::interactive()))->choose('Pick', new ChoiceList());
    }

    public function testOutputGoesToTheRightStream(): void
    {
        $terminal = ScriptedTerminal::nonInteractive()->withAnsi();
        $console = new Console($terminal);

        $console->success('done');
        $console->error('broken');
        $console->table(Table::of('a')->row('x'));

        self::assertSame("\033[32mdone\033[0m\na\n-\nx\n", $terminal->output());
        self::assertSame("\033[31mbroken\033[0m\n", $terminal->errorOutput());
    }
}
