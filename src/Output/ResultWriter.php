<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Output;

use BackedEnum;
use Cipherox\PhpCli\InvalidDefinition;
use Cipherox\PhpCli\OutputFormat;
use Cipherox\PhpCli\Result;
use Cipherox\PhpCli\Table;
use DateTimeInterface;
use JsonSerializable;
use Stringable;
use UnitEnum;

/** @internal Writes a command's Result as text, JSON or kv lines. */
final class ResultWriter
{
    public static function render(Result $result, OutputFormat $format): string
    {
        return match ($format) {
            OutputFormat::Json => json_encode(self::data($result), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n",
            OutputFormat::Kv => self::kv(self::data($result)),
            OutputFormat::Text => self::text($result),
        };
    }

    private static function text(Result $result): string
    {
        if ($result instanceof Stringable) {
            $text = (string) $result;
            return $text === '' || str_ends_with($text, "\n") ? $text : "$text\n";
        }
        $table = Table::of('key', 'value')->withoutHeader();
        foreach (self::flatten(self::data($result), '') as $key => $value) {
            $table = $table->row($key, is_bool($value) ? ($value ? 'yes' : 'no') : $value);
        }
        return $table->render();
    }

    private static function kv(mixed $data): string
    {
        $output = '';
        foreach (self::flatten($data, '') as $key => $value) {
            $text = match (true) {
                $value === null => '',
                is_bool($value) => $value ? 'true' : 'false',
                default => (string) $value,
            };
            $output .= "$key=" . (str_contains($text, "\n") ? json_encode($text, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) : $text) . "\n";
        }
        return $output;
    }

    /** @return array<string, string|int|float|bool|null> */
    private static function flatten(mixed $data, string $prefix): array
    {
        if (!is_array($data)) {
            return [$prefix === '' ? 'value' : $prefix => self::scalar($data)];
        }
        $flat = [];
        foreach ($data as $key => $value) {
            $name = $prefix === '' ? (string) $key : "$prefix.$key";
            $flat = [...$flat, ...self::flatten($value, $name)];
        }
        return $flat;
    }

    private static function scalar(mixed $value): string|int|float|bool|null
    {
        if ($value === null || is_scalar($value)) {
            return $value;
        }
        throw new InvalidDefinition('A result value must be a scalar, null, an array or an object, got ' . get_debug_type($value) . '.');
    }

    /** Turns the result into plain values: arrays, scalars and null. */
    private static function data(mixed $value): mixed
    {
        return match (true) {
            $value === null, is_scalar($value) => $value,
            is_array($value) => array_map(self::data(...), $value),
            $value instanceof JsonSerializable => self::data($value->jsonSerialize()),
            $value instanceof BackedEnum => $value->value,
            $value instanceof UnitEnum => $value->name,
            $value instanceof DateTimeInterface => $value->format(DateTimeInterface::ATOM),
            $value instanceof Stringable && !$value instanceof Result => (string) $value,
            is_object($value) => array_map(self::data(...), get_object_vars($value)),
            default => throw new InvalidDefinition('A result cannot hold a ' . get_debug_type($value) . '.'),
        };
    }
}
