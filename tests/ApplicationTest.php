<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Tests;

use Cipherox\PhpCli\Application;
use Cipherox\PhpCli\Argument;
use Cipherox\PhpCli\ArgumentList;
use Cipherox\PhpCli\Choice;
use Cipherox\PhpCli\Command;
use Cipherox\PhpCli\Console;
use Cipherox\PhpCli\Examples\GreetCommand;
use Cipherox\PhpCli\ExitCode;
use Cipherox\PhpCli\Input;
use Cipherox\PhpCli\Terminal\Key;
use Cipherox\PhpCli\Terminal\KeyPress;
use Cipherox\PhpCli\Testing\ScriptedTerminal;
use LogicException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ApplicationTest extends TestCase
{
    public function testRunsACommandWithEveryArgumentGiven(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();

        $exitCode = $this->demo($terminal)->run('greet', 'name=Ada', 'language=es', '--shout');

        self::assertSame(0, $exitCode);
        self::assertSame("HOLA, ADA!\n", $terminal->output());
    }

    public function testMissingRequiredArgumentIsAUsageErrorWhenNotInteractive(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();

        self::assertSame(ExitCode::Usage->value, $this->demo($terminal)->run('greet'));
        self::assertStringContainsString('Missing name=<value>.', $terminal->errorOutput());
        self::assertStringContainsString('Run: demo help greet', $terminal->errorOutput());
    }

    public function testInvalidGivenValueIsAUsageErrorWhenNotInteractive(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();

        self::assertSame(ExitCode::Usage->value, $this->demo($terminal)->run('greet', 'name=Ada', 'language=fr'));
        self::assertStringContainsString('language must be one of: en, es, ur', $terminal->errorOutput());
    }

    public function testAsksOnlyForMissingRequiredArgumentsWhenInteractive(): void
    {
        $terminal = ScriptedTerminal::interactive('Grace');

        self::assertSame(0, $this->demo($terminal)->run('greet'));
        self::assertStringContainsString('Hello, Grace!', $terminal->output());
        self::assertFalse($terminal->hasUnreadInput());
    }

    public function testAsksAgainAfterAnInvalidGivenValueWhenInteractive(): void
    {
        $terminal = ScriptedTerminal::interactive('Linus');

        self::assertSame(0, $this->demo($terminal)->run('greet', 'name=123'));
        self::assertStringContainsString('name: letters only', $terminal->errorOutput());
        self::assertStringContainsString('Hello, Linus!', $terminal->output());
    }

    public function testMenuRunsTheChosenCommandAndAsksEveryArgument(): void
    {
        $terminal = ScriptedTerminal::interactive('Ada', 'y')
            ->withKeys(new KeyPress(Key::Enter), new KeyPress(Key::Down), new KeyPress(Key::Enter), new KeyPress(Key::Escape))
            ->withAnsi();
        $application = (new Application('demo', '1.0', $terminal))->add(new GreetCommand());

        self::assertSame(0, $application->run());
        self::assertStringContainsString('HOLA, ADA!', $terminal->output());
        self::assertStringContainsString('exit 0', $terminal->output());
        self::assertFalse($terminal->hasUnreadInput());
    }

    public function testClosedInputAtAPromptCancels(): void
    {
        $terminal = ScriptedTerminal::interactive(null);

        self::assertSame(ExitCode::Cancelled->value, $this->demo($terminal)->run('greet'));
        self::assertStringContainsString('Input closed.', $terminal->errorOutput());
    }

    public function testNumberedChoiceWithoutKeySupport(): void
    {
        $terminal = ScriptedTerminal::interactive('1', 'Ada', '9', '3', '', null);
        $application = (new Application('demo', '', $terminal))->add(new GreetCommand());

        self::assertSame(0, $application->run());
        self::assertStringContainsString('  3) ur  Urdu', $terminal->output());
        self::assertStringContainsString("'9' is not one of the choices.", $terminal->errorOutput());
        self::assertStringContainsString('Assalam o Alaikum, Ada!', $terminal->output());
        self::assertFalse($terminal->hasUnreadInput());
    }

    public function testCommandListAndCommandHelp(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();
        $application = $this->demo($terminal);

        self::assertSame(0, $application->run());
        self::assertSame(0, $application->run('help', 'greet'));
        self::assertSame(0, $application->run('greet', '--help'));

        $output = $terminal->output();
        self::assertStringContainsString('greet       Say hello to someone', $output);
        self::assertStringContainsString('list-files  List the files in a folder as a table', $output);
        self::assertStringContainsString('demo greet name=Ada language=es --shout  greet Ada in Spanish, in capitals', $output);
        self::assertStringContainsString('language=  greeting language; one of: en, es, ur; default: en', $output);
        self::assertStringContainsString('name=      who to greet; required', $output);
    }

    public function testUnknownCommandSuggestsTheClosestOne(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();

        self::assertSame(ExitCode::Usage->value, $this->demo($terminal)->run('gret'));
        self::assertStringContainsString("Unknown command 'gret'. Did you mean 'greet'?", $terminal->errorOutput());
    }

    public function testFailureInACommandIsReportedWithExitOne(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();
        $application = new Application('demo', '', $terminal);
        $application->add(new class extends Command {
            public function name(): string
            {
                return 'explode';
            }

            public function summary(): string
            {
                return 'fails';
            }

            public function run(Input $input, Console $console): int
            {
                throw new RuntimeException('disk is full');
            }
        });

        self::assertSame(1, $application->run('explode'));
        self::assertStringContainsString('Error: disk is full', $terminal->errorOutput());
    }

    public function testUsageExceptionFromACommandExitsWithTwo(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();

        self::assertSame(2, $this->demo($terminal)->run('list-files'));
        self::assertStringContainsString('Give a folder: list-files <folder>', $terminal->errorOutput());
    }

    public function testListFilesPrintsATable(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();

        self::assertSame(0, $this->demo($terminal)->run('list-files', dirname(__DIR__) . '/examples', 'ext=php'));
        self::assertStringContainsString('GreetCommand.php', $terminal->output());
        self::assertStringNotContainsString('demo ', $terminal->output());
    }

    public function testArgumentAtAPositionReadsAWordOrAnOption(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();
        $application = (new Application('tool', '', $terminal))->add(new class extends Command {
            public function name(): string
            {
                return 'win';
            }

            public function summary(): string
            {
                return 'Windows settings';
            }

            public function arguments(): ArgumentList
            {
                return new ArgumentList(Argument::choice('action', Choice::list('list', 'plan'))->withDefault('list')->atPosition(0));
            }

            public function run(Input $input, Console $console): int
            {
                $console->line($input->value('action') . ' ' . ($input->positional(1) ?? '-'));
                return 0;
            }
        });

        self::assertSame(0, $application->run('win', 'plan', 'page_file'));
        self::assertSame(0, $application->run('win', 'action=plan'));
        self::assertSame(0, $application->run('win'));
        self::assertSame(ExitCode::Usage->value, $application->run('win', 'apply'));
        self::assertSame(0, $application->run('help', 'win'));
        self::assertStringStartsWith("plan page_file\nplan -\nlist -\ntool win", $terminal->output());
        self::assertStringContainsString('action must be one of: list, plan', $terminal->errorOutput());
        self::assertStringContainsString('<action>  one of: list, plan; default: list', $terminal->output());
    }

    public function testArgumentThatAppliesOnlyToSomeActionsIsNotAskedForTheOthers(): void
    {
        $command = new class extends Command {
            public function name(): string
            {
                return 'env';
            }

            public function summary(): string
            {
                return 'Environment variables';
            }

            public function arguments(): ArgumentList
            {
                return new ArgumentList(
                    Argument::choice('action', Choice::list('list', 'set'))->withDefault('list')->atPosition(0),
                    Argument::choice('scope', Choice::list('user', 'machine'))->withDefault('user')->onlyWhen('action', 'set'),
                    Argument::text('name')->onlyWhen('action', 'set'),
                );
            }

            public function run(Input $input, Console $console): int
            {
                $console->line($input->value('action') . ' ' . $input->value('scope') . ' [' . $input->value('name') . ']');
                return 0;
            }
        };
        $menuTerminal = ScriptedTerminal::interactive('1', '1', '1', '2', '2', 'CACHE', null);
        self::assertSame(0, (new Application('tool', '', $menuTerminal))->add($command)->run());
        self::assertSame(1, substr_count($menuTerminal->output(), "list user []\n"));
        self::assertStringContainsString("set machine [CACHE]\n", $menuTerminal->output());

        $terminal = ScriptedTerminal::nonInteractive();
        $application = (new Application('tool', '', $terminal))->add($command);
        self::assertSame(0, $application->run('env'));
        self::assertSame(ExitCode::Usage->value, $application->run('env', 'set'));
        self::assertSame(ExitCode::Usage->value, $application->run('env', 'list', 'scope=nowhere'));
        self::assertSame(0, $application->run('help', 'env'));
        self::assertStringStartsWith("list user []\n", $terminal->output());
        self::assertStringContainsString('Missing name=<value>.', $terminal->errorOutput());
        self::assertStringContainsString('one of: user, machine; only for action set; default: user', $terminal->output());
    }

    public function testArgumentThatDependsOnALaterOneFails(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();
        $application = (new Application('tool', '', $terminal))->add(new class extends Command {
            public function name(): string
            {
                return 'broken';
            }

            public function summary(): string
            {
                return 'Broken';
            }

            public function arguments(): ArgumentList
            {
                return new ArgumentList(Argument::text('scope')->withDefault('user')->onlyWhen('action', 'set'), Argument::text('action'));
            }

            public function run(Input $input, Console $console): int
            {
                return 0;
            }
        });

        self::assertSame(ExitCode::Failure->value, $application->run('broken', 'action=set'));
        self::assertStringContainsString("Argument 'scope' depends on 'action', which must be declared before it.", $terminal->errorOutput());
    }

    public function testVersion(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();

        self::assertSame(0, $this->demo($terminal)->run('--version'));
        self::assertSame("demo 1.0\n", $terminal->output());
    }

    public function testDuplicateAndReservedNamesFail(): void
    {
        $application = new Application('demo', '', ScriptedTerminal::nonInteractive());
        $application->add(new GreetCommand());

        $this->expectException(LogicException::class);
        $application->add(new GreetCommand());
    }

    public function testDiscoverFailsForAMissingFolder(): void
    {
        $this->expectException(LogicException::class);
        (new Application('demo', '', ScriptedTerminal::nonInteractive()))->discover(__DIR__ . '/nowhere', 'X');
    }

    public function testNameIsDerivedFromTheClassName(): void
    {
        self::assertSame('greet', (new GreetCommand())->name());
        self::assertSame('list-files', (new \Cipherox\PhpCli\Examples\ListFilesCommand())->name());
    }

    public function testPromptInANonInteractiveRunIsAUsageError(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();
        $application = (new Application('tool', '', $terminal))->add(new class extends Command {
            #[\Override]
            public function name(): string
            {
                return 'ask';
            }

            #[\Override]
            public function summary(): string
            {
                return 'Asks';
            }

            #[\Override]
            public function run(Input $input, Console $console): int
            {
                $console->line($console->ask('Name'));
                return 0;
            }
        });

        self::assertSame(ExitCode::Usage->value, $application->run('ask'));
        self::assertStringContainsString("'Name' needs an answer, and the input is not interactive.", $terminal->errorOutput());
    }

    public function testCustomRuleMessageIsShown(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();
        $application = (new Application('tool', '', $terminal))->add(new class extends Command {
            #[\Override]
            public function name(): string
            {
                return 'tag';
            }

            #[\Override]
            public function summary(): string
            {
                return 'Tags';
            }

            #[\Override]
            public function arguments(): ArgumentList
            {
                return new ArgumentList(Argument::text('tag')->withRule(new EvenLengthRule()));
            }

            #[\Override]
            public function run(Input $input, Console $console): int
            {
                return 0;
            }
        });

        self::assertSame(0, $application->run('tag', 'tag=ab'));
        self::assertSame(ExitCode::Usage->value, $application->run('tag', 'tag=abc'));
        self::assertStringContainsString('tag: needs an even length', $terminal->errorOutput());
    }

    public function testUnknownCommandInHelp(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();

        self::assertSame(ExitCode::Usage->value, $this->demo($terminal)->run('help', 'nothing'));
        self::assertStringContainsString("Unknown command 'nothing'. Run: demo help", $terminal->errorOutput());
    }

    public function testCommandsAreSortedByName(): void
    {
        self::assertSame(['greet', 'list-files'], $this->demo(ScriptedTerminal::nonInteractive())->commands()->keys());
    }

    public function testNoCommandsShowsTheListInTheMenu(): void
    {
        $terminal = ScriptedTerminal::interactive();

        self::assertSame(0, (new Application('tool', '', $terminal))->run());
        self::assertStringContainsString('help  this list', $terminal->output());
    }

    public function testTerminalFailureExitsWithOne(): void
    {
        $terminal = new BrokenKeysTerminal();
        $application = (new Application('demo', '', $terminal))->add(new GreetCommand());

        self::assertSame(ExitCode::Failure->value, $application->run());
        self::assertStringContainsString('Could not read the terminal mode with stty.', $terminal->errorOutput());
    }

    private function demo(ScriptedTerminal $terminal): Application
    {
        return (new Application('demo', '1.0', $terminal))->discover(dirname(__DIR__) . '/examples', 'Cipherox\\PhpCli\\Examples');
    }
}
