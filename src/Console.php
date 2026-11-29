<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

use Cipherox\PhpCli\Terminal\Key;
use Cipherox\PhpCli\Terminal\Terminal;
use Closure;
use LogicException;

/** What a command uses to talk to the user: output, tables and prompts. */
final class Console
{
    public function __construct(private readonly Terminal $terminal)
    {
    }

    public function isInteractive(): bool
    {
        return $this->terminal->isInteractive();
    }

    public function write(string $text): void
    {
        $this->terminal->write($text);
    }

    public function line(string $text = ''): void
    {
        $this->terminal->write($text . "\n");
    }

    public function success(string $text): void
    {
        $this->line($this->style('32', $text));
    }

    public function warning(string $text): void
    {
        $this->line($this->style('33', $text));
    }

    public function muted(string $text): void
    {
        $this->line($this->style('2', $text));
    }

    /** Goes to STDERR, so it stays visible when the output is piped. */
    public function error(string $text): void
    {
        $this->terminal->writeError($this->style('31', $text) . "\n");
    }

    /** @param list<array<string, scalar|null>> $rows */
    public function table(array $rows): void
    {
        $this->write(Table::render($rows));
    }

    /** @param Closure(string): ?string|null $check returns an error message, or null when the answer is fine */
    public function ask(string $question, ?string $default = null, ?Closure $check = null): string
    {
        $this->requireInteractive($question);
        while (true) {
            $this->write($this->style('36', '?') . " $question" . ($default !== null ? $this->style('2', " ($default)") : '') . ' ');
            $answer = trim($this->readLineOrCancel());
            if ($answer === '' && $default !== null) {
                $answer = $default;
            }
            $error = $answer === '' ? 'An answer is needed.' : ($check === null ? null : $check($answer));
            if ($error === null) {
                return $answer;
            }
            $this->error("  $error");
        }
    }

    public function confirm(string $question, bool $default = false): bool
    {
        $this->requireInteractive($question);
        while (true) {
            $this->write($this->style('36', '?') . " $question " . $this->style('2', $default ? '[Y/n]' : '[y/N]') . ' ');
            $answer = strtolower(trim($this->readLineOrCancel()));
            if ($answer === '') {
                return $default;
            }
            if (in_array($answer, ['y', 'yes'], true)) {
                return true;
            }
            if (in_array($answer, ['n', 'no'], true)) {
                return false;
            }
            $this->error('  Answer y or n.');
        }
    }

    /**
     * Arrow keys and Enter where the terminal allows it, a numbered list otherwise. Esc cancels.
     *
     * @param array<string, string> $choices value => description
     */
    public function choose(string $question, array $choices, ?string $default = null): string
    {
        if ($choices === []) {
            throw new LogicException("'$question' has no choices.");
        }
        if ($default !== null && !array_key_exists($default, $choices)) {
            throw new LogicException("Default '$default' of '$question' is not one of its choices.");
        }
        $this->requireInteractive($question);
        $this->line($this->style('36', '?') . " $question");

        $values = array_map('strval', array_keys($choices));
        $selectedIndex = $default === null ? 0 : (int) array_search($default, $values, true);

        if ($this->terminal->supportsKeys() && $this->terminal->supportsColor()) {
            return $values[$this->chooseWithKeys($choices, $selectedIndex)];
        }
        return $this->chooseByNumber($choices, $values, $selectedIndex);
    }

    /** Asks for a declared argument until the answer passes its checks. */
    public function askFor(Argument $argument): string
    {
        $question = $argument->description === '' ? $argument->name : "$argument->name: $argument->description";
        while (true) {
            $answer = match ($argument->type) {
                ArgumentType::Choice => $this->choose($question, $argument->choices, $argument->default),
                ArgumentType::Confirm => $this->confirm($question, $argument->default === 'y') ? 'y' : 'n',
                ArgumentType::Text => $this->ask($question, $argument->default),
            };
            $value = $argument->normalize($answer);
            $error = $argument->check($value);
            if ($error === null) {
                return $value;
            }
            $this->error("  $error");
        }
    }

    /** @param non-empty-array<string, string> $choices */
    private function chooseWithKeys(array $choices, int $selectedIndex): int
    {
        $count = count($choices);
        $this->write("\033[?25l");
        try {
            $this->write($this->renderChoices($choices, $selectedIndex));
            while (true) {
                $press = $this->terminal->readKey();
                if ($press->key === Key::Enter) {
                    return $selectedIndex;
                }
                if ($press->key === Key::Escape) {
                    throw new CancelledException('Cancelled.');
                }
                $selectedIndex = match ($press->key) {
                    Key::Up => ($selectedIndex - 1 + $count) % $count,
                    Key::Down => ($selectedIndex + 1) % $count,
                    default => $selectedIndex,
                };
                $this->write("\033[{$count}A" . $this->renderChoices($choices, $selectedIndex));
            }
        } finally {
            $this->write("\033[?25h");
        }
    }

    /**
     * @param non-empty-array<string, string> $choices
     * @param list<string> $values
     */
    private function chooseByNumber(array $choices, array $values, int $defaultIndex): string
    {
        $this->write($this->renderChoices($choices, null));
        while (true) {
            $this->write('  number or value' . $this->style('2', ' (' . ($defaultIndex + 1) . ')') . ' ');
            $answer = trim($this->readLineOrCancel());
            if ($answer === '') {
                return $values[$defaultIndex];
            }
            if (ctype_digit($answer) && isset($values[(int) $answer - 1])) {
                return $values[(int) $answer - 1];
            }
            if (array_key_exists($answer, $choices)) {
                return $answer;
            }
            $this->error("  '$answer' is not one of the choices.");
        }
    }

    /** @param non-empty-array<string, string> $choices */
    private function renderChoices(array $choices, ?int $selectedIndex): string
    {
        $width = max(array_map(static fn (string|int $value): int => mb_strwidth((string) $value), array_keys($choices)));
        $output = '';
        $index = 0;
        foreach ($choices as $value => $description) {
            $label = str_pad((string) $value, $width + 2 + strlen((string) $value) - mb_strwidth((string) $value)) . $this->style('2', $description);
            $marker = match (true) {
                $selectedIndex === null => str_pad((string) ($index + 1), 3, ' ', STR_PAD_LEFT) . ')',
                $selectedIndex === $index => $this->style('36', '  ❯'),
                default => '   ',
            };
            $line = $selectedIndex === $index ? $this->style('36', (string) $value) . substr($label, strlen((string) $value)) : $label;
            $output .= "\r\033[2K$marker $line\n";
            $index++;
        }
        return $selectedIndex === null ? str_replace("\r\033[2K", '', $output) : $output;
    }

    private function readLineOrCancel(): string
    {
        $line = $this->terminal->readLine();
        if ($line === null) {
            throw new CancelledException('Input closed.');
        }
        return $line;
    }

    private function requireInteractive(string $question): void
    {
        if (!$this->terminal->isInteractive()) {
            throw new UsageException("'$question' needs an answer, and the input is not interactive.");
        }
    }

    private function style(string $code, string $text): string
    {
        return $this->terminal->supportsColor() && $text !== '' ? "\033[{$code}m$text\033[0m" : $text;
    }
}
