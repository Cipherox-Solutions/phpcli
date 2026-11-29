<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

use Cipherox\PhpCli\Terminal\SystemTerminal;
use Cipherox\PhpCli\Terminal\Terminal;
use LogicException;
use ReflectionClass;
use Throwable;

/**
 * The tool: a set of commands and the rules for calling them.
 *
 *   tool                      interactive menu (help when not interactive)
 *   tool help [command]       command list, or one command's help
 *   tool <command> [words] [name=value] [--flag]
 */
final class Application
{
    public const EXIT_SUCCESS = 0;
    public const EXIT_FAILURE = 1;
    public const EXIT_USAGE = 2;
    public const EXIT_CANCELLED = 130;

    /** @var array<string, Command> */
    private array $commands = [];
    private readonly Console $console;

    public function __construct(
        private readonly string $name,
        private readonly string $version = '',
        private readonly Terminal $terminal = new SystemTerminal(),
    ) {
        $this->console = new Console($terminal);
    }

    public function add(Command ...$commands): self
    {
        foreach ($commands as $command) {
            $commandName = $command->name();
            if ($commandName === 'help') {
                throw new LogicException("'help' is built in; " . $command::class . ' cannot use that name.');
            }
            if (isset($this->commands[$commandName])) {
                throw new LogicException("Two commands are named '$commandName': " . $this->commands[$commandName]::class . ' and ' . $command::class);
            }
            $this->commands[$commandName] = $command;
        }
        ksort($this->commands);
        return $this;
    }

    /**
     * Adds every concrete Command class in a folder (not its subfolders). Each file holds one class named
     * like the file, in the given namespace, with a constructor that takes no arguments.
     */
    public function discover(string $directory, string $namespace): self
    {
        $files = glob(rtrim($directory, '/\\') . DIRECTORY_SEPARATOR . '*.php');
        if ($files === false || !is_dir($directory)) {
            throw new LogicException("Command folder '$directory' does not exist.");
        }
        foreach ($files as $file) {
            $className = rtrim($namespace, '\\') . '\\' . basename($file, '.php');
            if (!class_exists($className)) {
                require_once $file;
            }
            if (!class_exists($className)) {
                throw new LogicException("$file does not define $className.");
            }
            $class = new ReflectionClass($className);
            if ($class->isAbstract() || !$class->isSubclassOf(Command::class)) {
                continue;
            }
            $command = $class->newInstance();
            assert($command instanceof Command);
            $this->add($command);
        }
        return $this;
    }

    /** @return array<string, Command> by name */
    public function commands(): array
    {
        return $this->commands;
    }

    /**
     * Runs the tool and returns the exit code; pass it to exit().
     *
     * @param list<string> $arguments the command line without the script name: array_slice($argv, 1)
     */
    public function run(array $arguments): int
    {
        try {
            return $this->dispatch($arguments);
        } catch (UnknownCommandException $unknownCommand) {
            $this->console->error($unknownCommand->getMessage());
            return self::EXIT_USAGE;
        } catch (CancelledException $cancelled) {
            $this->console->error($cancelled->getMessage());
            return self::EXIT_CANCELLED;
        } catch (Throwable $failure) {
            $this->console->error('Error: ' . $failure->getMessage());
            $this->console->error('  ' . $failure::class . ' at ' . $failure->getFile() . ':' . $failure->getLine());
            if (getenv('PHPCLI_DEBUG') !== false) {
                $this->console->error($failure->getTraceAsString());
            }
            return self::EXIT_FAILURE;
        }
    }

    /** @param list<string> $arguments */
    private function dispatch(array $arguments): int
    {
        $commandName = $arguments[0] ?? null;
        $rest = array_slice($arguments, 1);

        if ($commandName === null) {
            return $this->console->isInteractive() ? $this->runMenu() : $this->printCommandList();
        }
        if (in_array($commandName, ['help', '--help', '-h'], true)) {
            return isset($rest[0]) ? $this->printCommandHelp($this->findCommand($rest[0])) : $this->printCommandList();
        }
        if (in_array($commandName, ['--version', '-V'], true)) {
            $this->console->line(trim("$this->name $this->version"));
            return self::EXIT_SUCCESS;
        }
        $command = $this->findCommand($commandName);
        if (in_array('--help', $rest, true) || in_array('-h', $rest, true)) {
            return $this->printCommandHelp($command);
        }
        return $this->runCommand($command, Input::fromTokens($rest), false);
    }

    private function runCommand(Command $command, Input $input, bool $askEveryArgument): int
    {
        try {
            $values = [];
            foreach ($command->arguments() as $argument) {
                $values[$argument->name] = $argument->appliesGiven($values)
                    ? $this->resolveArgument($argument, $input, $askEveryArgument)
                    : $this->resolveInapplicableArgument($argument, $input);
            }
            return $command->run($input->withArgumentValues($values), $this->console);
        } catch (UsageException $usageError) {
            $this->console->error($usageError->getMessage());
            $this->console->error("Run: $this->name help {$command->name()}");
            return self::EXIT_USAGE;
        }
    }

    // A given value must be valid; a missing one takes its default, or is asked, or is an error when nobody can answer.
    private function resolveArgument(Argument $argument, Input $input, bool $askEveryArgument): string
    {
        $given = $this->givenValue($argument, $input);
        if ($given !== null) {
            $value = $argument->normalize($given);
            $error = $argument->check($value);
            if ($error === null) {
                return $value;
            }
            if (!$this->console->isInteractive()) {
                throw new UsageException($error);
            }
            $this->console->error($error);
            return $this->console->askFor($argument);
        }
        if ($this->console->isInteractive() && ($askEveryArgument || $argument->isRequired())) {
            return $this->console->askFor($argument);
        }
        if ($argument->default !== null) {
            return $argument->default;
        }
        throw new UsageException('Missing ' . ($argument->position === null ? "$argument->name=<value>" : "<$argument->name>") . '.');
    }

    // An argument that does not apply is never asked, but a value given for it must still be valid.
    private function resolveInapplicableArgument(Argument $argument, Input $input): string
    {
        return $this->givenValue($argument, $input) === null
            ? $argument->default ?? ''
            : $this->resolveArgument($argument, $input, false);
    }

    private function givenValue(Argument $argument, Input $input): ?string
    {
        return ($argument->position === null ? null : $input->positional($argument->position)) ?? $input->option($argument->name);
    }

    private function runMenu(): int
    {
        if ($this->commands === []) {
            return $this->printCommandList();
        }
        $choices = array_map(static fn (Command $command): string => $command->summary(), $this->commands);
        while (true) {
            $this->console->line();
            try {
                $commandName = $this->console->choose(trim("$this->name $this->version") . ' (Esc to quit)', $choices);
            } catch (CancelledException) {
                return self::EXIT_SUCCESS;
            }
            try {
                $exitCode = $this->runCommand($this->commands[$commandName], new Input(), true);
            } catch (CancelledException) {
                $exitCode = self::EXIT_CANCELLED;
            }
            $this->console->muted("exit $exitCode");
        }
    }

    private function findCommand(string $commandName): Command
    {
        if (isset($this->commands[$commandName])) {
            return $this->commands[$commandName];
        }
        $closest = null;
        foreach (array_keys($this->commands) as $candidate) {
            $distance = levenshtein($commandName, $candidate);
            if ($distance <= 2 && ($closest === null || $distance < $closest[1])) {
                $closest = [$candidate, $distance];
            }
        }
        $hint = $closest === null ? "Run: $this->name help" : "Did you mean '$closest[0]'?";
        throw new UnknownCommandException("Unknown command '$commandName'. $hint");
    }

    private function printCommandList(): int
    {
        $this->console->line(trim("$this->name $this->version"));
        $this->console->line();
        $this->console->line("Usage: $this->name <command> [words] [name=value] [--flag]");
        $this->console->line();
        $rows = array_values(array_map(
            static fn (Command $command): array => ['command' => $command->name(), 'summary' => $command->summary()],
            $this->commands,
        ));
        $rows[] = ['command' => 'help', 'summary' => 'this list, or help <command> for one command'];
        $this->console->write(Table::render($rows, false));
        return self::EXIT_SUCCESS;
    }

    private function printCommandHelp(Command $command): int
    {
        $this->console->line("$this->name {$command->name()}: {$command->summary()}");
        if ($command->description() !== '') {
            $this->console->line();
            $this->console->line($command->description());
        }
        $usage = $command->usage();
        if ($usage !== []) {
            $this->console->line();
            $this->console->line('Usage:');
            $rows = [];
            foreach ($usage as $call => $meaning) {
                $rows[] = ['call' => "  $this->name {$command->name()} $call", 'meaning' => $meaning];
            }
            $this->console->write(Table::render($rows, false));
        }
        $arguments = $command->arguments();
        if ($arguments !== []) {
            $this->console->line();
            $this->console->line('Arguments:');
            $rows = [];
            foreach ($arguments as $argument) {
                $rows[] = ['name' => '  ' . $argument->usageLabel(), 'about' => $this->describeArgument($argument)];
            }
            $this->console->write(Table::render($rows, false));
        }
        return self::EXIT_SUCCESS;
    }

    private function describeArgument(Argument $argument): string
    {
        $parts = $argument->description === '' ? [] : [$argument->description];
        if ($argument->type === ArgumentType::Choice) {
            $parts[] = 'one of: ' . implode(', ', array_keys($argument->choices));
        }
        if ($argument->type === ArgumentType::Confirm) {
            $parts[] = 'y or n';
        }
        if ($argument->onlyWhenArgument !== null) {
            $parts[] = "only for $argument->onlyWhenArgument " . implode(', ', $argument->onlyWhenValues);
        }
        $parts[] = $argument->default === null ? 'required' : "default: $argument->default";
        return implode('; ', $parts);
    }
}
