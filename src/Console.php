<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

use Cipherox\PhpCli\Terminal\Key;
use Cipherox\PhpCli\Terminal\Terminal;
use Icphp\Core\Attribute\Throws;

/** What a command uses to talk to the user: output, tables and prompts. */
final readonly class Console
{
    public function __construct(private Terminal $terminal)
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

    public function table(Table $table): void
    {
        $this->write($table->render());
    }

    /** Asks until the answer is not empty and passes the rule. */
    #[Throws(CancelledException::class, NotInteractiveException::class)]
    public function ask(string $question, ?string $default = null, ?Rule $rule = null): string
    {
        $this->requireInteractive($question);
        while (true) {
            $this->write($this->style('36', '?') . " $question" . ($default !== null ? $this->style('2', " ($default)") : '') . ' ');
            $answer = trim($this->readLineOrCancel());
            if ($answer === '' && $default !== null) {
                $answer = $default;
            }
            if ($answer === '') {
                $this->error('  An answer is needed.');
                continue;
            }
            $result = $rule?->check($answer) ?? RuleResult::ok($answer);
            if ($result->isOk()) {
                return $result->value();
            }
            $this->error('  ' . Messages::ruleViolation($result->error()));
        }
    }

    #[Throws(CancelledException::class, NotInteractiveException::class)]
    public function confirm(string $question, bool $default = false): bool
    {
        $this->requireInteractive($question);
        while (true) {
            $this->write($this->style('36', '?') . " $question " . $this->style('2', $default ? '[Y/n]' : '[y/N]') . ' ');
            $answer = strtolower(trim($this->readLineOrCancel()));
            if ($answer === '') {
                return $default;
            }
            if ($answer === 'y' || $answer === 'yes') {
                return true;
            }
            if ($answer === 'n' || $answer === 'no') {
                return false;
            }
            $this->error('  Answer y or n.');
        }
    }

    /** Arrow keys and Enter where the terminal allows it, a numbered list otherwise. Esc cancels. Returns the value. */
    #[Throws(CancelledException::class, NotInteractiveException::class, TerminalException::class)]
    public function choose(string $question, ChoiceList $choices, ?string $default = null): string
    {
        if ($choices->isEmpty()) {
            throw new InvalidDefinition("'$question' has no choices.");
        }
        $values = array_map(static fn (Choice $choice): string => $choice->value, $choices->toArray());
        $defaultIndex = $default === null ? 0 : array_search($default, $values, true);
        if ($defaultIndex === false) {
            throw new InvalidDefinition("Default '$default' of '$question' is not one of its choices.");
        }
        $this->requireInteractive($question);
        $this->line($this->style('36', '?') . " $question");

        if ($this->terminal->supportsKeys() && $this->terminal->supportsColor()) {
            return $choices->get($this->chooseWithKeys($choices, $defaultIndex))->value;
        }
        return $this->chooseByNumber($choices, $defaultIndex);
    }

    /** Asks for a declared argument until the answer is valid for it. */
    #[Throws(CancelledException::class, NotInteractiveException::class, TerminalException::class)]
    public function askFor(Argument $argument): string
    {
        $question = $argument->description === '' ? $argument->name : "$argument->name: $argument->description";
        while (true) {
            $answer = match ($argument->type) {
                ArgumentType::Choice => $this->choose($question, $argument->choices, $argument->default),
                ArgumentType::Confirm => $this->confirm($question, $argument->default === 'y') ? 'y' : 'n',
                ArgumentType::Text => $this->ask($question, $argument->default),
            };
            $result = $argument->validate($argument->normalize($answer));
            if ($result->isOk()) {
                return $result->value();
            }
            $this->error('  ' . Messages::violation($result->error(), $argument));
        }
    }

    #[Throws(CancelledException::class, TerminalException::class)]
    private function chooseWithKeys(ChoiceList $choices, int $selectedIndex): int
    {
        $count = $choices->count();
        $this->write("\033[?25l");
        try {
            $this->write($this->renderChoices($choices, $selectedIndex));
            while (true) {
                $press = $this->terminal->readKey();
                $next = match ($press->key) {
                    Key::Enter => null,
                    Key::Escape => throw new CancelledException(CancelReason::Escape),
                    Key::Up => ($selectedIndex - 1 + $count) % $count,
                    Key::Down => ($selectedIndex + 1) % $count,
                    Key::Character, Key::Other => $selectedIndex,
                };
                if ($next === null) {
                    return $selectedIndex;
                }
                $selectedIndex = $next;
                $this->write("\033[{$count}A" . $this->renderChoices($choices, $selectedIndex));
            }
        } finally {
            $this->write("\033[?25h");
        }
    }

    #[Throws(CancelledException::class)]
    private function chooseByNumber(ChoiceList $choices, int $defaultIndex): string
    {
        $this->write($this->renderChoices($choices, null));
        while (true) {
            $this->write('  number or value' . $this->style('2', ' (' . ($defaultIndex + 1) . ')') . ' ');
            $answer = trim($this->readLineOrCancel());
            if ($answer === '') {
                return $choices->get($defaultIndex)->value;
            }
            if (ctype_digit($answer) && $choices->has((int) $answer - 1)) {
                return $choices->get((int) $answer - 1)->value;
            }
            foreach ($choices as $choice) {
                if ($choice->value === $answer) {
                    return $answer;
                }
            }
            $this->error("  '$answer' is not one of the choices.");
        }
    }

    private function renderChoices(ChoiceList $choices, ?int $selectedIndex): string
    {
        $width = 0;
        foreach ($choices as $choice) {
            $width = max($width, mb_strwidth($choice->value));
        }
        $output = '';
        foreach ($choices as $index => $choice) {
            $value = $choice->value;
            $label = str_pad($value, $width + 2 + strlen($value) - mb_strwidth($value)) . $this->style('2', $choice->description);
            $marker = match (true) {
                $selectedIndex === null => str_pad((string) ($index + 1), 3, ' ', STR_PAD_LEFT) . ')',
                $selectedIndex === $index => $this->style('36', '  ❯'),
                default => '   ',
            };
            $line = $selectedIndex === $index ? $this->style('36', $value) . substr($label, strlen($value)) : $label;
            $output .= "\r\033[2K$marker $line\n";
        }
        return $selectedIndex === null ? str_replace("\r\033[2K", '', $output) : $output;
    }

    #[Throws(CancelledException::class)]
    private function readLineOrCancel(): string
    {
        return $this->terminal->readLine() ?? throw new CancelledException(CancelReason::InputClosed);
    }

    #[Throws(NotInteractiveException::class)]
    private function requireInteractive(string $question): void
    {
        if (!$this->terminal->isInteractive()) {
            throw new NotInteractiveException($question);
        }
    }

    private function style(string $code, string $text): string
    {
        return $this->terminal->supportsColor() && $text !== '' ? "\033[{$code}m$text\033[0m" : $text;
    }
}
