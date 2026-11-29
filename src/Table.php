<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/** Plain-text columns, padded to the widest cell. Headers come from the keys of the first row. */
final class Table
{
    /** @param list<array<string, scalar|null>> $rows */
    public static function render(array $rows, bool $withHeader = true): string
    {
        if ($rows === []) {
            return '';
        }
        $columns = array_keys($rows[0]);
        $cells = [];
        if ($withHeader) {
            $cells[] = array_map('strval', $columns);
        }
        foreach ($rows as $row) {
            $cells[] = array_map(static fn (string $column): string => self::cellText($row[$column] ?? null), $columns);
        }

        $widths = [];
        foreach ($cells as $line) {
            foreach ($line as $index => $text) {
                $widths[$index] = max($widths[$index] ?? 0, mb_strwidth($text));
            }
        }

        $output = '';
        foreach ($cells as $lineNumber => $line) {
            $padded = [];
            foreach ($line as $index => $text) {
                $padded[] = $text . str_repeat(' ', $widths[$index] - mb_strwidth($text));
            }
            $output .= rtrim(implode('  ', $padded)) . "\n";
            if ($withHeader && $lineNumber === 0) {
                $output .= implode('  ', array_map(static fn (int $width): string => str_repeat('-', $width), $widths)) . "\n";
            }
        }
        return $output;
    }

    private static function cellText(string|int|float|bool|null $value): string
    {
        return match (true) {
            $value === null => '',
            is_bool($value) => $value ? 'yes' : 'no',
            default => (string) $value,
        };
    }
}
