<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

use Cipherox\PhpCli\Terminal\SystemTerminal;
use Cipherox\PhpCli\Terminal\Terminal;
use ReflectionClass;
use Throwable;

/**
 * The tool: a set of commands and the rules for calling them. It is the adapter that turns phpcli's typed
 * failures into text and exit codes.
 *
 *   tool                      interactive menu (help when not interactive)
 *   tool help [command]       command list, or one command's help
 *   tool <command> [words] [name=value] [--flag]
 *
 * Global flags, before or after the command: -s/--silent, --json or --output=text|json|kv, -n/--no-interaction.
 */
final class Application
{
    /** @deprecated Use ExitCode::Success->value. */
    public const int EXIT_SUCCESS = 0;
    /** @deprecated Use ExitCode::Failure->value. */
    public const int EXIT_FAILURE = 1;
    /** @deprecated Use ExitCode::Usage->value. */
    public const int EXIT_USAGE = 2;
    /** @deprecated Use ExitCode::Cancelled->value. */
    public const int EXIT_CANCELLED = 130;

    /** @var array<string, Command> */
    private array $commands = [];
    private Console $console;

    public function __construct(
        private readonly string $name,
        private readonly string $version = '',
        private readonly Terminal $terminal = new SystemTerminal(),
    ) {
        $this->console = new Console($terminal);
    }

    /** Registers commands, checking their names and declared arguments. */
    public function add(Command ...$commands): self
    {
        foreach ($commands as $command) {
            $commandName = $command->name();
            if ($commandName === 'help') {
                throw new InvalidDefinition("'help' is built in; " . $command::class . ' cannot use that name.');
            }
            if (array_key_exists($commandName, $this->commands)) {
                throw new InvalidDefinition("Two commands are named '$commandName': " . $this->commands[$commandName]::class . ' and ' . $command::class);
            }
            self::checkArguments($command, $command->arguments());
            self::checkUsage($command, $command->usage());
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
            throw new InvalidDefinition("Command folder '$directory' does not exist.");
        }
        foreach ($files as $file) {
            $className = rtrim($namespace, '\\') . '\\' . basename($file, '.php');
            if (!class_exists($className)) {
                require_once $file;
            }
            if (!class_exists($className)) {
                throw new InvalidDefinition("$file does not define $className.");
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

    /**
     * The commands by name, sorted.
     *
     * @return array<string, Command>
     */
    public function commands(): array
    {
        return $this->commands;
    }

    /**
     * Runs the tool and returns the exit code: exit($app->run(array_slice($argv, 1))).
     *
     * @param list<string> $arguments the words after the tool's name
     */
    public function run(array $arguments): int
    {
        $this->console = new Console($this->terminal);
        try {
            $flags = GlobalFlags::parse($arguments);
        } catch (UsageException $usageError) {
            $this->console->error(Messages::usage($usageError));
            return ExitCode::Usage->value;
        }
        $this->console = new Console($this->terminal, $flags->mode);
        try {
            return $this->dispatch($flags->rest);
        } catch (CancelledException $cancelled) {
            $this->console->error(Messages::cancelled($cancelled));
            return ExitCode::Cancelled->value;
        } catch (Throwable $failure) {
            $this->console->error('Error: ' . $failure->getMessage());
            $this->console->error('  ' . $failure::class . ' at ' . $failure->getFile() . ':' . $failure->getLine());
            if (getenv('PHPCLI_DEBUG') !== false) {
                $this->console->error($failure->getTraceAsString());
            }
            return ExitCode::Failure->value;
        }
    }

    /**
     * @param list<string> $arguments
     * @throws CancelledException|TerminalException
     */
    private function dispatch(array $arguments): int
    {
        $commandName = array_shift($arguments);
        if ($commandName === null) {
            return $this->console->isInteractive() ? $this->runMenu() : $this->printCommandList();
        }
        $rest = $arguments;
        if (in_array($commandName, ['help', '--help', '-h'], true)) {
            $helpFor = $rest[0] ?? null;
            return $helpFor === null ? $this->printCommandList() : $this->printHelpFor($helpFor);
        }
        if (in_array($commandName, ['--version', '-V'], true)) {
            $this->console->line(trim("$this->name $this->version"));
            return ExitCode::Success->value;
        }
        $separator = array_search('--', $rest, true);
        $beforeSeparator = $separator === false ? $rest : array_slice($rest, 0, $separator);
        if (in_array('--help', $beforeSeparator, true) || in_array('-h', $beforeSeparator, true)) {
            return $this->printHelpFor($commandName);
        }
        $command = $this->commands[$commandName] ?? null;
        if ($command === null) {
            return $this->reportUnknownCommand($commandName);
        }
        return $this->runCommand($command, Input::fromTokens($rest), false);
    }

    private function printHelpFor(string $commandName): int
    {
        $command = $this->commands[$commandName] ?? null;
        return $command === null ? $this->reportUnknownCommand($commandName) : $this->printCommandHelp($command);
    }

    private function reportUnknownCommand(string $commandName): int
    {
        $this->console->error(Messages::unknownCommand($commandName, $this->closestCommand($commandName), $this->name));
        return ExitCode::Usage->value;
    }

    /** @throws CancelledException|TerminalException */
    private function runCommand(Command $command, Input $input, bool $askEveryArgument): int
    {
        try {
            $values = [];
            $missing = [];
            foreach ($command->arguments() as $argument) {
                $value = $argument->appliesGiven($values)
                    ? $this->resolveArgument($argument, $input, $askEveryArgument)
                    : $this->resolveInapplicableArgument($argument, $input);
                if ($value === null) {
                    $missing[] = $argument;
                }
                $values[$argument->name] = $value ?? '';
            }
            if ($missing !== []) {
                throw new MissingArgumentException($missing);
            }
            $outcome = $command->run($input->withArgumentValues($values), $this->console);
            if ($outcome instanceof Result) {
                $this->console->result($outcome);
                return ExitCode::Success->value;
            }
            return $outcome;
        } catch (UsageException $usageError) {
            $this->console->error(Messages::usage($usageError));
            $this->console->error("Run: $this->name help {$command->name()}");
            return ExitCode::Usage->value;
        }
    }

    // A given value must be valid; a missing one takes its default, or is asked, or is null when nobody can answer.
    /** @throws UsageException|CancelledException|TerminalException */
    private function resolveArgument(Argument $argument, Input $input, bool $askEveryArgument): ?string
    {
        $given = $this->givenValue($argument, $input);
        if ($given !== null) {
            $result = $argument->validate($argument->normalize($given));
            if ($result->value !== null) {
                return $result->value;
            }
            $violation = $result->violation ?? throw new \LogicException('A failed ValueResult always holds a violation.');
            if (!$this->console->isInteractive()) {
                throw new InvalidValueException($argument, $violation);
            }
            $this->console->error(Messages::violation($violation, $argument));
            return $this->console->askFor($argument);
        }
        if ($this->console->isInteractive() && ($askEveryArgument || $argument->isRequired())) {
            return $this->console->askFor($argument);
        }
        return $argument->default;
    }

    // An argument that does not apply is never asked, but a value given for it must still be valid.
    /** @throws UsageException|CancelledException|TerminalException */
    private function resolveInapplicableArgument(Argument $argument, Input $input): string
    {
        return $this->givenValue($argument, $input) === null
            ? $argument->default ?? ''
            : $this->resolveArgument($argument, $input, false) ?? '';
    }

    private function givenValue(Argument $argument, Input $input): ?string
    {
        return ($argument->position === null ? null : $input->positional($argument->position)) ?? $input->option($argument->name);
    }

    /** @throws TerminalException */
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
            } catch (CancelledException | NotInteractiveException) {
                return ExitCode::Success->value;
            }
            try {
                $exitCode = $this->runCommand($this->commands[$commandName] ?? throw new \LogicException("The menu offered '$commandName', which is not a command."), new Input(), true);
            } catch (CancelledException) {
                $exitCode = ExitCode::Cancelled->value;
            }
            $this->console->muted("exit $exitCode");
        }
    }

    private function closestCommand(string $commandName): ?string
    {
        $closest = null;
        $closestDistance = PHP_INT_MAX;
        foreach (array_keys($this->commands) as $candidate) {
            $distance = levenshtein($commandName, $candidate);
            if ($distance <= 2 && $distance < $closestDistance) {
                $closest = $candidate;
                $closestDistance = $distance;
            }
        }
        return $closest;
    }

    private function printCommandList(): int
    {
        $this->console->line(trim("$this->name $this->version"));
        $this->console->line();
        $this->console->line("Usage: $this->name <command> [words] [name=value] [--flag]");
        $this->console->line();
        $table = Table::of('command', 'summary')->withoutHeader();
        foreach ($this->commands as $commandName => $command) {
            $table = $table->row($commandName, $command->summary());
        }
        $this->console->table($table->row('help', 'this list, or help <command> for one command'));
        $this->console->line();
        $this->console->line('Flags, before or after the command:');
        $this->console->table(
            Table::of('flag', 'meaning')
                ->withoutHeader()
                ->row('  -s, --silent', 'print only the result')
                ->row('  --json, --output=kv', 'print the result as JSON or key=value lines')
                ->row('  -n, --no-interaction', 'never ask; name every missing value and exit 2'),
        );
        return ExitCode::Success->value;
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
            $table = Table::of('call', 'meaning')->withoutHeader();
            foreach ($usage as $call => $meaning) {
                $table = $table->row("  $this->name {$command->name()} $call", $meaning);
            }
            $this->console->table($table);
        }
        $arguments = $command->arguments();
        if ($arguments !== []) {
            $this->console->line();
            $this->console->line('Arguments:');
            $table = Table::of('name', 'about')->withoutHeader();
            foreach ($arguments as $argument) {
                $table = $table->row('  ' . $argument->usageLabel(), $this->describeArgument($argument));
            }
            $this->console->table($table);
        }
        return ExitCode::Success->value;
    }

    private function describeArgument(Argument $argument): string
    {
        $parts = $argument->description === '' ? [] : [$argument->description];
        if ($argument->type === ArgumentType::Choice) {
            $parts[] = 'one of: ' . implode(', ', $argument->choiceValues());
        }
        if ($argument->type === ArgumentType::Confirm) {
            $parts[] = 'y or n';
        }
        if ($argument->condition !== null) {
            $parts[] = "only for {$argument->condition->argument} " . implode(', ', $argument->condition->values);
        }
        $parts[] = $argument->default === null ? 'required' : "default: $argument->default";
        return implode('; ', $parts);
    }

    /** @param array<mixed> $arguments */
    private static function checkArguments(Command $command, array $arguments): void
    {
        if (!array_is_list($arguments)) {
            throw new InvalidDefinition($command::class . '::arguments() must return a list, not an array with keys.');
        }
        $names = [];
        foreach ($arguments as $argument) {
            if (!$argument instanceof Argument) {
                throw new InvalidDefinition($command::class . '::arguments() must return Argument objects, got ' . get_debug_type($argument) . '.');
            }
            if (in_array($argument->name, GlobalFlags::RESERVED_NAMES, true)) {
                throw new InvalidDefinition($command::class . " cannot declare an argument named '$argument->name': it is a global flag.");
            }
            if (in_array($argument->name, $names, true)) {
                throw new InvalidDefinition($command::class . " declares argument '$argument->name' twice.");
            }
            $names[] = $argument->name;
        }
    }

    /** @param array<mixed> $usage */
    private static function checkUsage(Command $command, array $usage): void
    {
        foreach ($usage as $call => $meaning) {
            if (!is_string($call) || !is_string($meaning)) {
                throw new InvalidDefinition($command::class . '::usage() must return call => meaning, both strings.');
            }
        }
    }
}
