<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\File;

use Cipherox\PhpCli\InputProblem;
use Cipherox\PhpCli\InputProblemKind;
use Cipherox\PhpCli\InvalidInputException;

/**
 * @internal Reads the YAML that files of steps use: block maps and lists, plain, 'single' and "double" quoted
 * scalars, and comments. Anything else (anchors, tags, flow collections, multi-line scalars, tabs) fails with
 * its line, so a file is never misread. Plain scalars stay text, except true, false, null and ~.
 */
final class YamlReader
{
    private const string UNSUPPORTED_START = '[]{}&*!|>%@`?';

    /** @var list<array{line: int, indent: int, text: string}> */
    private array $lines = [];
    private int $at = 0;

    /**
     * @return array<array-key, mixed>|null
     * @throws InvalidInputException
     */
    public static function read(string $yaml): ?array
    {
        $reader = new self();
        $rawLines = preg_split('/\R/', $yaml);
        foreach ($rawLines === false ? [] : $rawLines as $index => $raw) {
            $reader->addLine($index + 1, $raw);
        }
        $first = $reader->lines[0] ?? null;
        if ($first === null) {
            return null;
        }
        $value = $reader->block($first['indent']);
        if ($reader->at < count($reader->lines)) {
            throw $reader->problem('unexpected indentation');
        }
        return $value;
    }

    /** @throws InvalidInputException */
    private function addLine(int $lineNumber, string $raw): void
    {
        if ($this->lines === [] && rtrim($raw) === '---') {
            return;
        }
        $text = rtrim(self::withoutComment($raw));
        if (trim($text) === '') {
            return;
        }
        $content = ltrim($text, ' ');
        if (str_starts_with($content, "\t")) {
            throw self::problemAt($lineNumber, 'indent with spaces, not tabs');
        }
        if (str_starts_with($content, '%') || $content === '---' || $content === '...') {
            throw self::problemAt($lineNumber, 'one document per file, without directives');
        }
        $this->lines[] = ['line' => $lineNumber, 'indent' => strlen($text) - strlen($content), 'text' => $content];
    }

    /**
     * @return array<array-key, mixed>
     * @throws InvalidInputException
     */
    private function block(int $indent): array
    {
        $first = $this->lines[$this->at] ?? throw new \LogicException('A block starts at a line.');
        return self::isItem($first['text']) ? $this->sequence($indent) : $this->mapping($indent);
    }

    /**
     * @return list<mixed>
     * @throws InvalidInputException
     */
    private function sequence(int $indent): array
    {
        $items = [];
        while (($line = $this->lines[$this->at] ?? null) !== null && $line['indent'] >= $indent) {
            if ($line['indent'] > $indent) {
                throw $this->problem('unexpected indentation');
            }
            if (!self::isItem($line['text'])) {
                break;
            }
            $rest = ltrim(substr($line['text'], 1), ' ');
            if ($rest === '') {
                $this->at++;
                $items[] = $this->nested($indent);
                continue;
            }
            if (self::isItem($rest)) {
                throw $this->problem('write a nested list under a key');
            }
            if (self::splitKey($rest, $line['line']) !== null) {
                $itemIndent = $indent + strlen($line['text']) - strlen($rest);
                $this->lines[$this->at] = ['line' => $line['line'], 'indent' => $itemIndent, 'text' => $rest];
                $items[] = $this->mapping($itemIndent);
                continue;
            }
            $this->at++;
            $items[] = self::scalar($rest, $line['line']);
        }
        return $items;
    }

    /**
     * @return array<string, mixed>
     * @throws InvalidInputException
     */
    private function mapping(int $indent): array
    {
        $map = [];
        while (($line = $this->lines[$this->at] ?? null) !== null && $line['indent'] >= $indent) {
            if ($line['indent'] > $indent) {
                throw $this->problem('unexpected indentation');
            }
            if (self::isItem($line['text'])) {
                throw $this->problem('a list item where a key was expected');
            }
            [$key, $value] = self::splitKey($line['text'], $line['line']) ?? throw $this->problem('expected key: value');
            if (array_key_exists($key, $map)) {
                throw $this->problem("'$key' appears twice");
            }
            $this->at++;
            if ($value !== '') {
                $map[$key] = self::scalar($value, $line['line']);
                continue;
            }
            $next = $this->lines[$this->at] ?? null;
            $map[$key] = $next !== null && $next['indent'] === $indent && self::isItem($next['text'])
                ? $this->sequence($indent)
                : $this->nested($indent);
        }
        return $map;
    }

    /**
     * The block indented under a key or list item, or null when there is none.
     *
     * @return array<array-key, mixed>|null
     * @throws InvalidInputException
     */
    private function nested(int $parentIndent): ?array
    {
        $next = $this->lines[$this->at] ?? null;
        return $next !== null && $next['indent'] > $parentIndent ? $this->block($next['indent']) : null;
    }

    private static function isItem(string $text): bool
    {
        return $text === '-' || str_starts_with($text, '- ');
    }

    /**
     * Splits "key: value" (value may be empty), or returns null when the text is not a key.
     *
     * @return array{string, string}|null
     * @throws InvalidInputException
     */
    private static function splitKey(string $text, int $lineNumber): ?array
    {
        if ($text[0] === '"' || $text[0] === "'") {
            $end = self::quotedEnd($text);
            if ($end === null || preg_match('/^\s*:(?:\s+(.*))?$/', substr($text, $end), $match) !== 1) {
                return null;
            }
            $key = self::scalar(substr($text, 0, $end), $lineNumber);
            return [is_string($key) ? $key : '', $match[1] ?? ''];
        }
        if (preg_match('/^([^\s:\'"#' . preg_quote(self::UNSUPPORTED_START, '/') . '][^:]*?)\s*:(?:\s+(.*))?$/', $text, $match) !== 1) {
            return null;
        }
        return [$match[1], $match[2] ?? ''];
    }

    /** @throws InvalidInputException */
    private static function scalar(string $text, int $lineNumber): string|bool|null
    {
        $text = trim($text);
        if ($text[0] === '"') {
            $value = self::quotedEnd($text) === strlen($text) ? json_decode($text) : null;
            return is_string($value) ? $value : throw self::problemAt($lineNumber, 'a "double quoted" value must close on its line and use only JSON escapes');
        }
        if ($text[0] === "'") {
            if (self::quotedEnd($text) !== strlen($text)) {
                throw self::problemAt($lineNumber, "a 'single quoted' value must close on its line");
            }
            return str_replace("''", "'", substr($text, 1, -1));
        }
        if (str_contains(self::UNSUPPORTED_START, $text[0])) {
            throw self::problemAt($lineNumber, "'{$text[0]}' starts YAML that phpcli does not read (flow lists, anchors, tags, multi-line text): quote the value or write it as a block");
        }
        if (str_contains($text, ': ')) {
            throw self::problemAt($lineNumber, 'quote a value that holds ": "');
        }
        return match ($text) {
            'true', 'True', 'TRUE' => true,
            'false', 'False', 'FALSE' => false,
            'null', 'Null', 'NULL', '~' => null,
            default => $text,
        };
    }

    /** Where a quoted scalar at the start of the text ends (after its closing quote), or null when it does not close. */
    private static function quotedEnd(string $text): ?int
    {
        $quote = $text[0];
        $length = strlen($text);
        for ($index = 1; $index < $length; $index++) {
            if ($quote === '"' && $text[$index] === '\\') {
                $index++;
            } elseif ($text[$index] === $quote) {
                if ($quote === "'" && ($text[$index + 1] ?? '') === "'") {
                    $index++;
                    continue;
                }
                return $index + 1;
            }
        }
        return null;
    }

    // A # starts a comment at the start of a line or after a space, outside a quoted value.
    private static function withoutComment(string $line): string
    {
        $quote = null;
        $length = strlen($line);
        for ($index = 0; $index < $length; $index++) {
            $character = $line[$index];
            if (($quote === '"' && $character === '\\') || ($quote === "'" && $character === "'" && ($line[$index + 1] ?? '') === "'")) {
                $index++;
            } elseif ($quote !== null) {
                $quote = $character === $quote ? null : $quote;
            } elseif ($character === '"' || $character === "'") {
                $before = rtrim(substr($line, 0, $index));
                $quote = $before === '' || str_ends_with($before, ':') || str_ends_with($before, '-') ? $character : null;
            } elseif ($character === '#' && ($index === 0 || ctype_space($line[$index - 1]))) {
                return substr($line, 0, $index);
            }
        }
        return $line;
    }

    private function problem(string $detail): InvalidInputException
    {
        return self::problemAt(($this->lines[$this->at] ?? ['line' => 0])['line'], $detail);
    }

    private static function problemAt(int $lineNumber, string $detail): InvalidInputException
    {
        return new InvalidInputException([new InputProblem("line $lineNumber", InputProblemKind::Syntax, $detail)]);
    }
}
