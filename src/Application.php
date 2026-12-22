<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

use Cipherox\PhpCli\Terminal\SystemTerminal;
use Cipherox\PhpCli\Terminal\Terminal;
use Icphp\Core\Attribute\Throws;
use Icphp\Core\StringList;
use Icphp\Core\StringMap;
use ReflectionClass;
use Throwable;

/**
 * The tool: a set of commands and the rules for calling them. It is the adapter that turns phpcli's typed
 * failures into text and exit codes.
 *
 *   tool                      interactive menu (help when not interactive)
 *   tool help [command]       command list, or one command's help
 *   tool <command> [words] [name=value] [--flag]
 */
final class Application
{
    private CommandMap $commands;
    private readonly Console $console;

    public function __construct(
        private readonly string $name,
        private readonly string $version = '',
        Terminal $terminal = new SystemTerminal(),
    ) {
        $this->commands = new CommandMap();
        $this->console = new Console($terminal);
    }

    public function add(Command ...$commands): self
    {
        $byName = $this->commands->toArray();
        foreach ($commands as $command) {
            $commandName = $command->name();
            if ($commandName === 'help') {
                throw new InvalidDefinition("'help' is built in; " . $command::class . ' cannot use that name.');
            }
            if (array_key_exists($commandName, $byName)) {
                throw new InvalidDefinition("Two commands are named '$commandName': " . $byName[$commandName]::class . ' and ' . $command::class);
            }
            $byName[$commandName] = $command;
        }
        ksort($byName);
        $this->commands = CommandMap::fromIterable($byName);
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

    /** The commands by name, sorted. */
    public function commands(): CommandMap
    {
        return $this->commands;
    }

    /** Runs the tool and returns the exit code: exit($app->run(...array_slice($argv, 1))). */
    public function run(string ...$arguments): int
    {
        try {
            return $this->dispatch(new StringList(...array_values($arguments)));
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

    #[Throws(CancelledException::class, TerminalException::class)]
    private function dispatch(StringList $arguments): int
    {
        $commandName = $arguments->first();
        if ($commandName === null) {
            return $this->console->isInteractive() ? $this->runMenu() : $this->printCommandList();
        }
        $rest = $arguments->without(0);
        if (in_array($commandName, ['help', '--help', '-h'], true)) {
            $helpFor = $rest->first();
            return $helpFor === null ? $this->printCommandList() : $this->printHelpFor($helpFor);
        }
        if (in_array($commandName, ['--version', '-V'], true)) {
            $this->console->line(trim("$this->name $this->version"));
            return ExitCode::Success->value;
        }
        if ($rest->contains('--help') || $rest->contains('-h')) {
            return $this->printHelpFor($commandName);
        }
        $result = $this->findCommand($commandName);
        if ($result->isErr()) {
            return $this->reportUnknownCommand($result->error());
        }
        return $this->runCommand($result->value(), Input::fromTokens(...$rest->toArray()), false);
    }

    private function printHelpFor(string $commandName): int
    {
        $result = $this->findCommand($commandName);
        return $result->isOk() ? $this->printCommandHelp($result->value()) : $this->reportUnknownCommand($result->error());
    }

    private function reportUnknownCommand(UnknownCommand $unknown): int
    {
        $this->console->error(Messages::unknownCommand($unknown, $this->name));
        return ExitCode::Usage->value;
    }

    #[Throws(CancelledException::class, TerminalException::class)]
    private function runCommand(Command $command, Input $input, bool $askEveryArgument): int
    {
        try {
            $values = new StringMap();
            foreach ($command->arguments() as $argument) {
                $value = $argument->appliesGiven($values)
                    ? $this->resolveArgument($argument, $input, $askEveryArgument)
                    : $this->resolveInapplicableArgument($argument, $input);
                $values = $values->with($argument->name, $value);
            }
            return $command->run($input->withArgumentValues($values), $this->console);
        } catch (UsageException $usageError) {
            $this->console->error(Messages::usage($usageError));
            $this->console->error("Run: $this->name help {$command->name()}");
            return ExitCode::Usage->value;
        }
    }

    // A given value must be valid; a missing one takes its default, or is asked, or is an error when nobody can answer.
    #[Throws(UsageException::class, CancelledException::class, TerminalException::class)]
    private function resolveArgument(Argument $argument, Input $input, bool $askEveryArgument): string
    {
        $given = $this->givenValue($argument, $input);
        if ($given !== null) {
            $result = $argument->validate($argument->normalize($given));
            if ($result->isOk()) {
                return $result->value();
            }
            if (!$this->console->isInteractive()) {
                throw new InvalidValueException($argument, $result->error());
            }
            $this->console->error(Messages::violation($result->error(), $argument));
            return $this->console->askFor($argument);
        }
        if ($this->console->isInteractive() && ($askEveryArgument || $argument->isRequired())) {
            return $this->console->askFor($argument);
        }
        return $argument->default ?? throw new MissingArgumentException($argument);
    }

    // An argument that does not apply is never asked, but a value given for it must still be valid.
    #[Throws(UsageException::class, CancelledException::class, TerminalException::class)]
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

    #[Throws(TerminalException::class)]
    private function runMenu(): int
    {
        if ($this->commands->isEmpty()) {
            return $this->printCommandList();
        }
        $choices = new ChoiceList();
        foreach ($this->commands as $commandName => $command) {
            $choices = $choices->with(new Choice($commandName, $command->summary()));
        }
        while (true) {
            $this->console->line();
            try {
                $commandName = $this->console->choose(trim("$this->name $this->version") . ' (Esc to quit)', $choices);
            } catch (CancelledException | NotInteractiveException) {
                return ExitCode::Success->value;
            }
            try {
                $exitCode = $this->runCommand($this->commands->get($commandName), new Input(), true);
            } catch (CancelledException) {
                $exitCode = ExitCode::Cancelled->value;
            }
            $this->console->muted("exit $exitCode");
        }
    }

    private function findCommand(string $commandName): CommandResult
    {
        if ($this->commands->has($commandName)) {
            return CommandResult::ok($this->commands->get($commandName));
        }
        $closest = null;
        $closestDistance = PHP_INT_MAX;
        foreach ($this->commands->keys() as $candidate) {
            $distance = levenshtein($commandName, $candidate);
            if ($distance <= 2 && $distance < $closestDistance) {
                $closest = $candidate;
                $closestDistance = $distance;
            }
        }
        return CommandResult::err(new UnknownCommand($commandName, $closest));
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
        if (!$usage->isEmpty()) {
            $this->console->line();
            $this->console->line('Usage:');
            $table = Table::of('call', 'meaning')->withoutHeader();
            foreach ($usage as $example) {
                $table = $table->row("  $this->name {$command->name()} $example->call", $example->meaning);
            }
            $this->console->table($table);
        }
        $arguments = $command->arguments();
        if (!$arguments->isEmpty()) {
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
            $parts[] = 'one of: ' . implode(', ', $argument->choiceValues()->toArray());
        }
        if ($argument->type === ArgumentType::Confirm) {
            $parts[] = 'y or n';
        }
        if ($argument->condition !== null) {
            $parts[] = "only for {$argument->condition->argument} " . implode(', ', $argument->condition->values->toArray());
        }
        $parts[] = $argument->default === null ? 'required' : "default: $argument->default";
        return implode('; ', $parts);
    }
}
