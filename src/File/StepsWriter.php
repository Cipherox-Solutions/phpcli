<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\File;

use Cipherox\PhpCli\Command;
use Cipherox\PhpCli\FileWriteException;
use Cipherox\PhpCli\Input;
use Cipherox\PhpCli\Schema\JsonSchema;
use Cipherox\PhpCli\UsageException;

/**
 * @internal Writes one resolved run as a file of steps that `tool run` reads back to the same values (--save).
 * Every argument that applies is written, defaults included; .json writes JSON, anything else YAML.
 */
final class StepsWriter
{
    /**
     * @param array<string, string> $values the resolved argument values
     * @throws UsageException|FileWriteException
     */
    public static function write(string $path, Command $command, Input $input, array $values): void
    {
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        if (!in_array($extension, ['yaml', 'yml', 'json'], true)) {
            throw new UsageException("--save needs a .yaml, .yml or .json file, not '$path'.");
        }
        $step = self::step($command, $input, $values);
        $text = $extension === 'json'
            ? json_encode(['steps' => [$step]], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n"
            : self::yaml($step);
        if (file_put_contents($path, $text) === false) {
            throw new FileWriteException($path);
        }
    }

    /**
     * @param array<string, string> $values
     * @return array<string, mixed>
     */
    public static function step(Command $command, Input $input, array $values): array
    {
        $with = [];
        $lastPosition = -1;
        $applied = [];
        foreach ($command->arguments() as $argument) {
            if ($argument->position !== null) {
                $lastPosition = max($lastPosition, $argument->position);
            }
            if ($argument->appliesGiven($applied)) {
                $with[$argument->name] = JsonSchema::typed($argument, $values[$argument->name] ?? '');
            }
            $applied[$argument->name] = $values[$argument->name] ?? '';
        }
        $step = ['command' => $command->name()];
        $options = $input->withArgumentValues($values)->undeclaredOptions();
        $words = array_slice($input->positionals(), $lastPosition + 1);
        return [
            ...$step,
            ...($with === [] ? [] : ['with' => $with]),
            ...($options === [] ? [] : ['options' => $options]),
            ...($words === [] ? [] : ['words' => $words]),
        ];
    }

    /** @param array<string, mixed> $step */
    private static function yaml(array $step): string
    {
        $yaml = "steps:\n  - command: " . self::scalar($step['command'] ?? null) . "\n";
        foreach (['with', 'options'] as $section) {
            $map = $step[$section] ?? [];
            if (!is_array($map) || $map === []) {
                continue;
            }
            $yaml .= "    $section:\n";
            foreach ($map as $name => $value) {
                $yaml .= '      ' . self::scalar((string) $name) . ': ' . self::scalar($value) . "\n";
            }
        }
        $words = $step['words'] ?? [];
        if (is_array($words) && $words !== []) {
            $yaml .= "    words:\n";
            foreach ($words as $word) {
                $yaml .= '      - ' . self::scalar($word) . "\n";
            }
        }
        return $yaml;
    }

    // Plain only when YAML cannot read it as anything else; otherwise a JSON string, which is valid double-quoted YAML.
    private static function scalar(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if (is_int($value)) {
            return (string) $value;
        }
        $text = is_string($value) ? $value : throw new \LogicException('A saved value is text, a number or true/false.');
        $plain = preg_match('/^[A-Za-z0-9_.\/\\\\][A-Za-z0-9_.\/\\\\:@+=,-]*$/', $text) === 1
            && !str_ends_with($text, ':')
            && !in_array(strtolower($text), ['true', 'false', 'null', '~'], true);
        return $plain ? $text : json_encode($text, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
