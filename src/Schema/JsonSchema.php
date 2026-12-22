<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Schema;

use Cipherox\PhpCli\Argument;
use Cipherox\PhpCli\ArgumentType;
use Cipherox\PhpCli\Command;

/**
 * @internal JSON Schemas built from the commands' declared arguments, for editors to complete and check files.
 * phpcli does not validate files against them: it checks a file with the same code that checks flags.
 */
final class JsonSchema
{
    public const string DRAFT = 'https://json-schema.org/draft/2020-12/schema';

    /**
     * The values one command takes: what Application::call() and a step's with: accept.
     *
     * @return array<string, mixed>
     */
    public static function forCommand(Command $command, bool $markRequired = true): array
    {
        $properties = [];
        $required = [];
        foreach ($command->arguments() as $argument) {
            $properties[$argument->name] = self::forArgument($argument);
            if ($argument->isRequired() && $argument->condition === null) {
                $required[] = $argument->name;
            }
        }
        $schema = [
            'type' => 'object',
            'description' => $command->summary(),
            'properties' => (object) $properties,
            'additionalProperties' => false,
        ];
        return $markRequired && $required !== [] ? [...$schema, 'required' => $required] : $schema;
    }

    /**
     * A file of steps for these commands. Required arguments are not marked, since defaults: may give them.
     *
     * @param array<string, Command> $commands
     * @return array<string, mixed>
     */
    public static function forFile(string $title, array $commands): array
    {
        $cases = [];
        foreach ($commands as $name => $command) {
            $cases[] = [
                'if' => ['properties' => ['command' => ['const' => $name]]],
                'then' => ['properties' => ['with' => self::forCommand($command, false)]],
            ];
        }
        $value = ['type' => ['string', 'integer', 'boolean']];
        $step = [
            'type' => 'object',
            'required' => ['command'],
            'properties' => [
                'command' => ['enum' => array_keys($commands)],
                'with' => ['type' => 'object', 'additionalProperties' => $value],
                'options' => ['type' => 'object', 'description' => 'name=value options the command does not declare', 'additionalProperties' => $value],
                'words' => ['type' => 'array', 'description' => 'words after the declared positions', 'items' => ['type' => ['string', 'integer']]],
            ],
            'additionalProperties' => false,
        ];
        return [
            '$schema' => self::DRAFT,
            'title' => "$title steps",
            'type' => 'object',
            'required' => ['steps'],
            'properties' => [
                '$schema' => ['type' => 'string'],
                'defaults' => ['type' => 'object', 'description' => 'values for every step whose command declares the argument', 'additionalProperties' => $value],
                'steps' => ['type' => 'array', 'minItems' => 1, 'items' => $cases === [] ? $step : [...$step, 'allOf' => $cases]],
            ],
            'additionalProperties' => false,
        ];
    }

    /** @return array<string, mixed> */
    public static function forArgument(Argument $argument): array
    {
        $schema = match ($argument->type) {
            ArgumentType::Text => ['type' => ['string', 'integer']],
            ArgumentType::Choice => ['enum' => $argument->choiceValues()],
            ArgumentType::Confirm => ['type' => 'boolean'],
        };
        foreach ($argument->rules as $rule) {
            $schema = [...$schema, ...$rule->schema()];
        }
        if ($argument->description !== '') {
            $schema['description'] = $argument->description;
        }
        if ($argument->default !== null) {
            $schema['default'] = self::typed($argument, $argument->default);
        }
        return $schema;
    }

    /** A value as the schema types it: confirm as true/false, an integer argument's whole number as a number. */
    public static function typed(Argument $argument, string $value): string|int|bool
    {
        if ($argument->type === ArgumentType::Confirm) {
            return $value === 'y';
        }
        $type = self::forArgumentType($argument);
        $number = filter_var($value, FILTER_VALIDATE_INT);
        return $type === 'integer' && is_int($number) && (string) $number === $value ? $number : $value;
    }

    private static function forArgumentType(Argument $argument): mixed
    {
        $type = null;
        foreach ($argument->rules as $rule) {
            $type = $rule->schema()['type'] ?? $type;
        }
        return $type;
    }
}
