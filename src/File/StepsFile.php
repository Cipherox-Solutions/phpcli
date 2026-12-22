<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\File;

use Cipherox\PhpCli\Command;
use Cipherox\PhpCli\InputProblem;
use Cipherox\PhpCli\InputProblemKind;
use Cipherox\PhpCli\InvalidInputException;
use Cipherox\PhpCli\Resolver;
use JsonException;

/**
 * @internal Reads a file of steps (YAML or JSON) and checks all of it before anything runs:
 *
 *   defaults:            # optional, values for any step whose command declares the argument
 *     region: eu
 *   steps:
 *     - command: deploy
 *       with: { declared arguments }
 *       options: { undeclared name=value }
 *       words: [ extra words ]
 */
final class StepsFile
{
    private const array ROOT_KEYS = ['$schema', 'defaults', 'steps'];
    private const array STEP_KEYS = ['command', 'with', 'options', 'words'];

    /**
     * @param array<string, Command> $commands
     * @return non-empty-list<Step>
     * @throws InvalidInputException
     */
    public static function read(string $path, array $commands, bool $missingIsAProblem): array
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($extension, ['yaml', 'yml', 'json'], true)) {
            throw new InvalidInputException([new InputProblem($path, InputProblemKind::UnsupportedFormat)]);
        }
        $text = is_file($path) ? file_get_contents($path) : false;
        if ($text === false) {
            throw new InvalidInputException([new InputProblem($path, InputProblemKind::Unreadable)]);
        }
        return self::steps($extension === 'json' ? self::json($text, $path) : YamlReader::read($text), $commands, $missingIsAProblem);
    }

    /**
     * @param array<string, Command> $commands
     * @return non-empty-list<Step>
     * @throws InvalidInputException
     */
    public static function steps(mixed $data, array $commands, bool $missingIsAProblem): array
    {
        $problems = new Problems();
        $root = StepInput::map($data ?? 'nothing', '(file)', $problems);
        foreach (array_diff(array_keys($root), self::ROOT_KEYS) as $key) {
            $problems->add(new InputProblem($key, InputProblemKind::UnknownKey, implode(', ', self::ROOT_KEYS)));
        }
        $defaults = StepInput::map($root['defaults'] ?? null, 'defaults', $problems);
        $stepList = $root['steps'] ?? null;
        if ($problems->count() === 0 && !array_key_exists('steps', $root)) {
            $problems->add(new InputProblem('steps', InputProblemKind::MissingKey));
        } elseif ($stepList === [] || $stepList === null) {
            $problems->add(new InputProblem('steps', InputProblemKind::NoSteps));
        } elseif (!is_array($stepList) || !array_is_list($stepList)) {
            $problems->add(new InputProblem('steps', InputProblemKind::NotAList));
            $stepList = [];
        }

        $steps = [];
        $usedDefaults = [];
        foreach (is_array($stepList) ? array_values($stepList) : [] as $index => $stepData) {
            $step = self::step($index, $stepData, $commands, $defaults, $missingIsAProblem, $problems);
            if ($step !== null) {
                $steps[] = $step;
                foreach ($step->command->arguments() as $argument) {
                    $usedDefaults[$argument->name] = true;
                }
            }
        }
        if ($problems->count() === 0) {
            foreach (array_keys(array_diff_key($defaults, $usedDefaults)) as $name) {
                $problems->add(new InputProblem("defaults.$name", InputProblemKind::UnusedDefault));
            }
        }
        $problems->throwIfAny();
        return $steps === [] ? throw new \LogicException('A file without problems has steps.') : $steps;
    }

    /**
     * @param array<string, Command> $commands
     * @param array<string, mixed> $defaults
     */
    private static function step(int $index, mixed $data, array $commands, array $defaults, bool $missingIsAProblem, Problems $problems): ?Step
    {
        $path = "steps[$index]";
        $before = $problems->count();
        $step = StepInput::map($data ?? 'nothing', $path, $problems);
        foreach (array_diff(array_keys($step), self::STEP_KEYS) as $key) {
            $problems->add(new InputProblem("$path.$key", InputProblemKind::UnknownKey, implode(', ', self::STEP_KEYS)));
        }
        if ($problems->count() > $before) {
            return null;
        }
        $commandName = $step['command'] ?? null;
        if (!is_string($commandName)) {
            $problems->add($commandName === null
                ? new InputProblem("$path.command", InputProblemKind::MissingKey)
                : new InputProblem("$path.command", InputProblemKind::NotAValue, get_debug_type($commandName)));
            return null;
        }
        $command = $commands[$commandName] ?? null;
        if ($command === null) {
            $problems->add(new InputProblem("$path.command", InputProblemKind::UnknownCommand, $commandName, suggestion: self::closest($commandName, array_keys($commands))));
            return null;
        }
        $input = StepInput::build($path, $command, $step['with'] ?? null, $step['options'] ?? null, $step['words'] ?? null, $defaults, $problems);
        $problems->add(...Resolver::problems($command, $input, $path, $missingIsAProblem));
        return $problems->count() > $before ? null : new Step($index, $command, $input);
    }

    /**
     * The closest name within two edits, or null.
     *
     * @param list<string> $names
     */
    public static function closest(string $name, array $names): ?string
    {
        $closest = null;
        $closestDistance = 3;
        foreach ($names as $candidate) {
            $distance = levenshtein($name, $candidate);
            if ($distance < $closestDistance) {
                $closest = $candidate;
                $closestDistance = $distance;
            }
        }
        return $closest;
    }

    /** @throws InvalidInputException */
    private static function json(string $text, string $path): mixed
    {
        try {
            return json_decode($text, true, 64, JSON_THROW_ON_ERROR);
        } catch (JsonException $syntax) {
            throw new InvalidInputException([new InputProblem($path, InputProblemKind::Syntax, $syntax->getMessage())], $syntax);
        }
    }
}
