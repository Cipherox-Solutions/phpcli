<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Tests;

use Cipherox\PhpCli\Application;
use Cipherox\PhpCli\Argument;
use Cipherox\PhpCli\Command;
use Cipherox\PhpCli\Console;
use Cipherox\PhpCli\Examples\GreetCommand;
use Cipherox\PhpCli\Examples\WordCount;
use Cipherox\PhpCli\ExitCode;
use Cipherox\PhpCli\Input;
use Cipherox\PhpCli\Mode;
use Cipherox\PhpCli\OutputFormat;
use Cipherox\PhpCli\Result;
use Cipherox\PhpCli\Testing\ScriptedTerminal;
use PHPUnit\Framework\TestCase;

/** The global flags and how each mode routes output. */
final class ModeTest extends TestCase
{
    public function testFlagsWorkBeforeAndAfterTheCommand(): void
    {
        foreach ([['--json', 'count'], ['count', '--json'], ['count', '--output=json']] as $words) {
            $terminal = ScriptedTerminal::nonInteractive();

            self::assertSame(0, $this->application($terminal)->run($words));
            self::assertSame(['folder' => 'src', 'files' => 3, 'words' => 120], json_decode($terminal->output(), true));
        }
    }

    public function testWordsAfterADoubleDashAreNotFlags(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();
        $application = (new Application('demo', '', $terminal))->add($this->echoCommand());

        self::assertSame(0, $application->run(['echo', '--', '--json']));
        self::assertSame("--json\n", $terminal->output());
    }

    public function testConflictingOrUnknownFormatsAreUsageErrors(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();
        $application = $this->application($terminal);

        self::assertSame(ExitCode::Usage->value, $application->run(['count', '--json', '--output=kv']));
        self::assertSame(ExitCode::Usage->value, $application->run(['count', '--output=yaml']));
        self::assertStringContainsString('Choose one output format, not both json and kv.', $terminal->errorOutput());
        self::assertStringContainsString("Unknown output format 'yaml'. Use text, json or kv.", $terminal->errorOutput());
        self::assertSame('', $terminal->output());
    }

    public function testKvOutput(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();

        self::assertSame(0, $this->application($terminal)->run(['count', '--output=kv']));
        self::assertSame("folder=src\nfiles=3\nwords=120\n", $terminal->output());
    }

    public function testNoInteractionNamesEveryMissingArgumentAtOnce(): void
    {
        $terminal = ScriptedTerminal::interactive();
        $application = (new Application('demo', '', $terminal))->add($this->twoRequiredCommand());

        self::assertSame(ExitCode::Usage->value, $application->run(['pair', '-n']));
        self::assertStringContainsString('Missing from=<value>, to=<value>.', $terminal->errorOutput());
    }

    public function testSilentHidesMessagesButKeepsTheResult(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();

        self::assertSame(0, $this->application($terminal)->run(['count', '-s']));
        self::assertSame("folder  src\nfiles   3\nwords   120\n", $terminal->output());
        self::assertSame('', $terminal->errorOutput());
    }

    public function testSilentIsNeverInteractive(): void
    {
        self::assertTrue((new Console(ScriptedTerminal::interactive()))->isInteractive());
        self::assertFalse((new Console(ScriptedTerminal::interactive(), new Mode(silent: true)))->isInteractive());
        self::assertFalse((new Console(ScriptedTerminal::interactive(), new Mode(noInteraction: true)))->isInteractive());
    }

    public function testMachineFormatsMoveTextToStderrSoStdoutParses(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();
        $console = new Console($terminal, new Mode(OutputFormat::Json));

        $console->line('Counting...');
        $console->result(new WordCount('src', 3, 120));

        self::assertSame("Counting...\n", $terminal->errorOutput());
        self::assertSame(['folder' => 'src', 'files' => 3, 'words' => 120], json_decode($terminal->output(), true));
    }

    public function testMachineFormatsWhenSilentDropTheText(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();
        $console = new Console($terminal, new Mode(OutputFormat::Kv, silent: true));

        $console->line('Counting...');
        $console->success('Done.');
        $console->error('Still shown.');

        self::assertSame('', $terminal->output());
        self::assertSame("Still shown.\n", $terminal->errorOutput());
    }

    public function testAPlainCommandIsUnchangedByTheFlags(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();
        $application = (new Application('demo', '', $terminal))->add(new GreetCommand());

        self::assertSame(0, $application->run(['greet', 'name=Ada', '--json']));
        self::assertSame('', $terminal->output());
        self::assertSame("Hello, Ada!\n", $terminal->errorOutput());
    }

    private function application(ScriptedTerminal $terminal): Application
    {
        $count = new class () extends Command {
            public function name(): string
            {
                return 'count';
            }

            public function summary(): string
            {
                return 'Returns a fixed count';
            }

            public function run(Input $input, Console $console): Result
            {
                $console->success('Counted.');

                return new WordCount('src', 3, 120);
            }
        };

        return (new Application('demo', '', $terminal))->add($count);
    }

    private function echoCommand(): Command
    {
        return new class () extends Command {
            public function name(): string
            {
                return 'echo';
            }

            public function summary(): string
            {
                return 'Prints its words';
            }

            public function run(Input $input, Console $console): int
            {
                $console->line(implode(' ', $input->positionals()));

                return 0;
            }
        };
    }

    private function twoRequiredCommand(): Command
    {
        return new class () extends Command {
            public function name(): string
            {
                return 'pair';
            }

            public function summary(): string
            {
                return 'Needs two values';
            }

            public function arguments(): array
            {
                return [
                    Argument::text('from'),
                    Argument::text('to'),
                ];
            }

            public function run(Input $input, Console $console): int
            {
                return 0;
            }
        };
    }
}
