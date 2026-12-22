<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

use Icphp\Core\StringList;

/**
 * Plain-text columns, padded to the widest cell:
 * Table::of('name', 'size')->row('a.txt', 12)->row('b.txt', 3)->render().
 */
final readonly class Table
{
    private function __construct(
        private StringList $columns,
        private TableRowList $rows,
        private bool $withHeader,
    ) {
    }

    public static function of(string ...$columns): self
    {
        if ($columns === []) {
            throw new InvalidDefinition('A table needs at least one column.');
        }
        return new self(new StringList(...array_values($columns)), new TableRowList(), true);
    }

    /** One cell per column; null is empty, a bool is yes or no. */
    public function row(string|int|float|bool|null ...$cells): self
    {
        if (count($cells) !== $this->columns->count()) {
            throw new InvalidDefinition('A row needs ' . $this->columns->count() . ' cells, got ' . count($cells) . '.');
        }
        $texts = new StringList(...array_map(self::cellText(...), array_values($cells)));
        return new self($this->columns, $this->rows->with(new TableRow($texts)), $this->withHeader);
    }

    /** Leaves out the header line and the dashes under it. */
    public function withoutHeader(): self
    {
        return new self($this->columns, $this->rows, false);
    }

    public function isEmpty(): bool
    {
        return $this->rows->isEmpty();
    }

    /** The table as text, one line per row; empty when it has no rows. */
    public function render(): string
    {
        if ($this->rows->isEmpty()) {
            return '';
        }
        $lines = array_map(static fn (TableRow $row): array => $row->cells->toArray(), $this->rows->toArray());
        if ($this->withHeader) {
            array_unshift($lines, $this->columns->toArray());
        }

        $widths = array_fill(0, $this->columns->count(), 0);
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

    private static function cellText(string|int|float|bool|null $value): string
    {
        return match (true) {
            $value === null => '',
            is_bool($value) => $value ? 'yes' : 'no',
            default => (string) $value,
        };
    }
}
