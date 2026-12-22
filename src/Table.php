<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

use JsonSerializable;
use Stringable;

/**
 * Plain-text columns, padded to the widest cell. Return it from run() to have it written
 * for the mode (text, --json, --output=kv), or pass it to Console::table().
 *
 *   Table::of('name', 'size')
 *       ->row('a.txt', 12)
 *       ->row('b.txt', 3);
 */
final readonly class Table implements Result, Stringable, JsonSerializable
{
    /**
     * @param list<string> $columns
     * @param list<list<string|int|float|bool|null>> $rows
     */
    private function __construct(
        private array $columns,
        private array $rows,
        private bool $withHeader,
    ) {
    }

    public static function of(string ...$columns): self
    {
        if ($columns === []) {
            throw new InvalidDefinition('A table needs at least one column.');
        }
        if (count(array_unique($columns)) !== count($columns)) {
            throw new InvalidDefinition('Table columns must have different names: ' . implode(', ', $columns));
        }
        return new self(array_values($columns), [], true);
    }

    /** One cell per column; null is empty, a bool is yes or no. */
    public function row(string|int|float|bool|null ...$cells): self
    {
        if (count($cells) !== count($this->columns)) {
            throw new InvalidDefinition('A row needs ' . count($this->columns) . ' cells, got ' . count($cells) . '.');
        }
        return new self($this->columns, [...$this->rows, array_values($cells)], $this->withHeader);
    }

    /** Leaves out the header line and the dashes under it. */
    public function withoutHeader(): self
    {
        return new self($this->columns, $this->rows, false);
    }

    public function isEmpty(): bool
    {
        return $this->rows === [];
    }

    /** The table as text, one line per row; empty when it has no rows. */
    public function render(): string
    {
        if ($this->rows === []) {
            return '';
        }
        $lines = array_map(static fn (array $row): array => array_map(self::cellText(...), $row), $this->rows);
        if ($this->withHeader) {
            array_unshift($lines, $this->columns);
        }

        $widths = array_fill(0, count($this->columns), 0);
        foreach ($lines as $line) {
            foreach ($line as $index => $text) {
                $widths[$index] = max($widths[$index] ?? 0, mb_strwidth($text));
            }
        }

        $output = '';
        foreach ($lines as $lineNumber => $line) {
            $padded = [];
            foreach ($line as $index => $text) {
                $padded[] = $text . str_repeat(' ', ($widths[$index] ?? 0) - mb_strwidth($text));
            }
            $output .= rtrim(implode('  ', $padded)) . "\n";
            if ($this->withHeader && $lineNumber === 0) {
                $output .= implode('  ', array_map(static fn (int $width): string => str_repeat('-', $width), $widths)) . "\n";
            }
        }
        return $output;
    }

    public function __toString(): string
    {
        return $this->render();
    }

    /** @return list<array<string, string|int|float|bool|null>> one object per row, keyed by column */
    public function jsonSerialize(): array
    {
        return array_map(fn (array $row): array => array_combine($this->columns, $row), $this->rows);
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
