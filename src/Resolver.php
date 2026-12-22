<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/**
 * @internal Fills a command's declared arguments from its Input, the same way for flags, files and
 * Application::call(): a given value must be valid, a missing one takes its default, or is asked, or is reported.
 */
final readonly class Resolver
{
    public function __construct(private Console $console)
    {
    }

    /**
     * @return array<string, string> every declared argument's value; '' for one that does not apply and has no default
     * @throws UsageException|CancelledException|TerminalException
     */
    public function resolve(Command $command, Input $input, bool $askEveryArgument): array
    {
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
        return $values;
    }

    /**
     * Every invalid value, and every missing one when $missingIsAProblem, without asking: how a file is checked
     * before its first step runs.
     *
     * @return list<InputProblem>
     */
    public static function problems(Command $command, Input $input, string $path, bool $missingIsAProblem): array
    {
        $values = [];
        $problems = [];
        foreach ($command->arguments() as $argument) {
            $argumentPath = InputProblem::join(InputProblem::join($path, 'with'), $argument->name);
            $applies = $argument->appliesGiven($values);
            $given = self::givenValue($argument, $input);
            if ($given === null) {
                if ($applies && $missingIsAProblem && $argument->isRequired()) {
                    $problems[] = new InputProblem($argumentPath, InputProblemKind::Missing, argument: $argument);
                }
                $values[$argument->name] = $argument->default ?? '';
                continue;
            }
            $result = $argument->validate($argument->normalize($given));
            if ($result->violation !== null) {
                $problems[] = new InputProblem($argumentPath, InputProblemKind::Invalid, argument: $argument, violation: $result->violation);
            }
            $values[$argument->name] = $result->value ?? '';
        }
        return $problems;
    }

    public static function givenValue(Argument $argument, Input $input): ?string
    {
        return ($argument->position === null ? null : $input->positional($argument->position)) ?? $input->option($argument->name);
    }

    /** @throws UsageException|CancelledException|TerminalException */
    private function resolveArgument(Argument $argument, Input $input, bool $askEveryArgument): ?string
    {
        $given = self::givenValue($argument, $input);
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
        return self::givenValue($argument, $input) === null
            ? $argument->default ?? ''
            : $this->resolveArgument($argument, $input, false) ?? '';
    }
}
