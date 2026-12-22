<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\File;

use Cipherox\PhpCli\Argument;
use Cipherox\PhpCli\ArgumentType;
use Cipherox\PhpCli\Command;
use Cipherox\PhpCli\Input;
use Cipherox\PhpCli\InputProblem;
use Cipherox\PhpCli\InputProblemKind;

/**
 * @internal Turns one step's values, from a file or Application::call(), into the Input the command line would give:
 * positioned arguments and words become words, the rest name=value. true/false become y/n, numbers text.
 */
final class StepInput
{
    /**
     * @param mixed $with declared arguments, name => value
     * @param mixed $options undeclared name=value options
     * @param mixed $words extra words after the declared positions
     * @param array<string, mixed> $defaults values for any declared argument the step leaves out
     */
    public static function build(string $path, Command $command, mixed $with, mixed $options, mixed $words, array $defaults, Problems $problems): Input
    {
        $declared = [];
        foreach ($command->arguments() as $argument) {
            $declared[$argument->name] = $argument;
        }

        $values = [];
        foreach (self::map($with, InputProblem::join($path, 'with'), $problems) as $name => $value) {
            $valuePath = InputProblem::join(InputProblem::join($path, 'with'), $name);
            $argument = $declared[$name] ?? null;
            if ($argument === null) {
                $problems->add(new InputProblem($valuePath, InputProblemKind::UnknownArgument, $command->name()));
                continue;
            }
            $text = self::text($value, $argument->type === ArgumentType::Confirm, $valuePath, $problems);
            if ($text !== null) {
                $values[$name] = $text;
            }
        }
        foreach ($declared as $name => $argument) {
            if (!array_key_exists($name, $values) && array_key_exists($name, $defaults)) {
                $text = self::text($defaults[$name], $argument->type === ArgumentType::Confirm, "defaults.$name", $problems);
                if ($text !== null) {
                    $values[$name] = $text;
                }
            }
        }

        $undeclared = [];
        foreach (self::map($options, InputProblem::join($path, 'options'), $problems) as $name => $value) {
            $optionPath = InputProblem::join(InputProblem::join($path, 'options'), $name);
            if (array_key_exists($name, $declared)) {
                $problems->add(new InputProblem($optionPath, InputProblemKind::DeclaredOption, $command->name()));
                continue;
            }
            $text = self::text($value, true, $optionPath, $problems);
            if ($text !== null) {
                $undeclared[$name] = $text;
            }
        }

        $extraWords = self::words($words, InputProblem::join($path, 'words'), $problems);
        $positionals = self::positionals($declared, $values, $extraWords, $path, $problems);
        return new Input(array_values([...array_values($positionals), ...$extraWords]), [...array_diff_key($values, $positionals), ...$undeclared]);
    }

    /**
     * A map of name => value; null is an empty map.
     *
     * @return array<string, mixed>
     */
    public static function map(mixed $value, string $path, Problems $problems): array
    {
        if ($value === null) {
            return [];
        }
        if (!is_array($value) || ($value !== [] && array_is_list($value))) {
            $problems->add(new InputProblem($path, InputProblemKind::NotAMap));
            return [];
        }
        $map = [];
        foreach ($value as $key => $item) {
            $map[(string) $key] = $item;
        }
        return $map;
    }

    /**
     * A value as the command line would give it: text, a whole number, or true/false (y/n) where $boolAllowed.
     *
     */
    public static function text(mixed $value, bool $boolAllowed, string $path, Problems $problems): ?string
    {
        if (is_string($value)) {
            return $value;
        }
        if (is_int($value)) {
            return (string) $value;
        }
        if (is_bool($value)) {
            if ($boolAllowed) {
                return $value ? 'y' : 'n';
            }
            $problems->add(new InputProblem($path, InputProblemKind::NotText));
            return null;
        }
        $problems->add(new InputProblem($path, InputProblemKind::NotAValue, get_debug_type($value)));
        return null;
    }

    /**
     * @return list<string>
     */
    private static function words(mixed $value, string $path, Problems $problems): array
    {
        if ($value === null) {
            return [];
        }
        if (!is_array($value) || !array_is_list($value)) {
            $problems->add(new InputProblem($path, InputProblemKind::NotAList));
            return [];
        }
        $words = [];
        foreach ($value as $index => $word) {
            $text = self::text($word, false, "{$path}[$index]", $problems);
            if ($text !== null) {
                $words[] = $text;
            }
        }
        return $words;
    }

    /**
     * The words for positioned arguments, up to the last one given; all of them when extra words follow.
     * Keyed by argument name, so their values can leave the name=value options.
     *
     * @param array<string, Argument> $declared
     * @param array<string, string> $values
     * @param list<string> $extraWords
     * @return array<string, string>
     */
    private static function positionals(array $declared, array $values, array $extraWords, string $path, Problems $problems): array
    {
        $byPosition = [];
        foreach ($declared as $argument) {
            if ($argument->position !== null) {
                $byPosition[$argument->position] = $argument;
            }
        }
        if ($byPosition === []) {
            return [];
        }
        $lastFilled = $extraWords === [] ? -1 : max(array_keys($byPosition));
        foreach ($byPosition as $position => $argument) {
            if (array_key_exists($argument->name, $values)) {
                $lastFilled = max($lastFilled, $position);
            }
        }
        $positionals = [];
        for ($position = 0; $position <= $lastFilled; $position++) {
            $argument = $byPosition[$position] ?? null;
            if ($argument === null) {
                $problems->add(new InputProblem(InputProblem::join($path, 'words'), InputProblemKind::NoArgumentAtPosition, (string) $position));
                return [];
            }
            $value = $values[$argument->name] ?? $argument->default;
            if ($value === null) {
                $problems->add(new InputProblem(InputProblem::join(InputProblem::join($path, 'with'), $argument->name), InputProblemKind::NeededBeforeWords, argument: $argument));
                return [];
            }
            $positionals[$argument->name] = $value;
        }
        return $positionals;
    }
}
