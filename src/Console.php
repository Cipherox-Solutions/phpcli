<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

use Cipherox\PhpCli\Output\HiddenProgress;
use Cipherox\PhpCli\Output\LineProgress;
use Cipherox\PhpCli\Output\LiveProgress;
use Cipherox\PhpCli\Output\ResultWriter;
use Cipherox\PhpCli\Terminal\Key;
use Cipherox\PhpCli\Terminal\Terminal;
use Closure;

/**
 * What a command uses to talk to the user. STDOUT carries only the result: write(), line(), table() and the
 * Result a command returns. Everything else (messages, prompts, progress, errors) goes to STDERR.
 * The mode decides what is shown: --json and --output=kv move write(), line() and table() to STDERR so STDOUT
 * parses; --silent hides messages and progress; error() is always shown.
 */
final readonly class Console
{
    public function __construct(
        private Terminal $terminal,
        private Mode $mode = new Mode(),
    ) {
    }

    public function mode(): Mode
    {
        return $this->mode;
    }

    /** Whether prompts can be answered: a terminal, without --no-interaction or --silent. */
    public function isInteractive(): bool
    {
        return $this->terminal->isInteractive() && !$this->mode->noInteraction && !$this->mode->silent;
    }

    public function write(string $text): void
    {
        if (!$this->mode->isMachine()) {
            $this->terminal->write($text);
        } elseif (!$this->mode->silent) {
            $this->terminal->writeError($text);
        }
    }

    public function line(string $text = ''): void
    {
        $this->write($text . "\n");
    }

    public function success(string $text): void
    {
        $this->message($this->style('32', $text));
    }

    public function warning(string $text): void
    {
        $this->message($this->style('33', $text));
    }

    public function muted(string $text): void
    {
        $this->message($this->style('2', $text));
    }

    /** Always shown, on STDERR, so it stays visible when the output is piped. */
    public function error(string $text): void
    {
        $this->terminal->writeError($this->style('31', $text) . "\n");
    }

    public function table(Table $table): void
    {
        $this->write($table->render());
    }

    /** Writes a result to STDOUT for the mode: text, JSON or kv lines. Returning it from run() does the same. */
    public function result(Result $result): void
    {
        $this->terminal->write(ResultWriter::render($result, $this->mode->format));
    }

    /**
     * Runs work done in steps and shows how far it is, as the mode allows:
     *
     *   $console->progress(count($files), function (Progress $progress) use ($files): void {
     *       foreach ($files as $file) {
     *           copy($file, $target);
     *           $progress->advance(label: $file);
     *       }
     *   });
     *
     * @template T
     * @param Closure(Progress): T $work
     * @return T what the work returns
     */
    public function progress(int $total, Closure $work): mixed
    {
        $view = match (true) {
            $this->mode->silent => new HiddenProgress(),
            $this->terminal->isInteractive() && $this->terminal->supportsColor() => new LiveProgress($this->terminal),
            default => new LineProgress($this->terminal),
        };
        try {
            return $work(new Progress($total, $view));
        } finally {
            $view->finish();
        }
    }

    /**
     * Asks until the answer is not empty and passes the rule.
     *
     * @throws CancelledException|NotInteractiveException
     */
    public function ask(string $question, ?string $default = null, ?Rule $rule = null): string
    {
        $this->requireInteractive($question);
        while (true) {
            $this->prompt($this->style('36', '?') . " $question" . ($default !== null ? $this->style('2', " ($default)") : '') . ' ');
            $answer = trim($this->readLineOrCancel());
            if ($answer === '' && $default !== null) {
                $answer = $default;
            }
            if ($answer === '') {
                $this->error('  An answer is needed.');
                continue;
            }
            $result = $rule?->check($answer) ?? RuleResult::ok($answer);
            if ($result->violation === null) {
                return $answer;
            }
            $this->error('  ' . Messages::ruleViolation($result->violation));
        }
    }

    /** @throws CancelledException|NotInteractiveException */
    public function confirm(string $question, bool $default = false): bool
    {
        $this->requireInteractive($question);
        while (true) {
            $this->prompt($this->style('36', '?') . " $question " . $this->style('2', $default ? '[Y/n]' : '[y/N]') . ' ');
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

    /**
     * Arrow keys and Enter where the terminal allows it, a numbered list otherwise. Esc cancels. Returns the value.
     *
     * @param array<int|string, string> $choices a list of values, or value => description
     * @throws CancelledException|NotInteractiveException|TerminalException
     */
    public function choose(string $question, array $choices, ?string $default = null): string
    {
        return $this->chooseFrom($question, Choice::listFrom($choices), $default);
    }

    /**
     * Asks for a declared argument until the answer is valid for it.
     *
     * @throws CancelledException|NotInteractiveException|TerminalException
     */
    public function askFor(Argument $argument): string
    {
        $question = $argument->description === '' ? $argument->name : "$argument->name: $argument->description";
        while (true) {
            $answer = match ($argument->type) {
                ArgumentType::Choice => $this->chooseFrom($question, $argument->choices, $argument->default),
                ArgumentType::Confirm => $this->confirm($question, $argument->default === 'y') ? 'y' : 'n',
                ArgumentType::Text => $this->ask($question, $argument->default),
            };
            $result = $argument->validate($argument->normalize($answer));
            if ($result->violation === null) {
                return $argument->normalize($answer);
            }
            $this->error('  ' . Messages::violation($result->violation, $argument));
        }
    }

    /**
     * @param list<Choice> $choices
     * @throws CancelledException|NotInteractiveException|TerminalException
     */
    private function chooseFrom(string $question, array $choices, ?string $default): string
    {
        if ($choices === []) {
            throw new InvalidDefinition("'$question' has no choices.");
        }
        $values = array_map(static fn (Choice $choice): string => $choice->value, $choices);
        $defaultIndex = $default === null ? 0 : array_search($default, $values, true);
        if ($defaultIndex === false) {
            throw new InvalidDefinition("Default '$default' of '$question' is not one of its choices.");
        }
        $this->requireInteractive($question);
        $this->prompt($this->style('36', '?') . " $question\n");

        if ($this->terminal->supportsKeys() && $this->terminal->supportsColor()) {
            return $values[$this->chooseWithKeys($choices, $defaultIndex)] ?? throw new \LogicException('The selected choice is out of range.');
        }
        return $this->chooseByNumber($choices, $defaultIndex);
    }

    /**
     * @param list<Choice> $choices
     * @throws CancelledException|TerminalException
     */
    private function chooseWithKeys(array $choices, int $selectedIndex): int
    {
        $count = count($choices);
        $this->prompt("\033[?25l");
        try {
            $this->prompt($this->renderChoices($choices, $selectedIndex));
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
                $this->prompt("\033[{$count}A" . $this->renderChoices($choices, $selectedIndex));
            }
        } finally {
            $this->prompt("\033[?25h");
        }
    }

    /**
     * @param list<Choice> $choices
     * @throws CancelledException
     */
    private function chooseByNumber(array $choices, int $defaultIndex): string
    {
        $this->prompt($this->renderChoices($choices, null));
        while (true) {
            $this->prompt('  number or value' . $this->style('2', ' (' . ($defaultIndex + 1) . ')') . ' ');
            $answer = trim($this->readLineOrCancel());
            if ($answer === '') {
                return ($choices[$defaultIndex] ?? throw new \LogicException('The default choice is out of range.'))->value;
            }
            if (ctype_digit($answer) && array_key_exists((int) $answer - 1, $choices)) {
                return $choices[(int) $answer - 1]->value;
            }
            foreach ($choices as $choice) {
                if ($choice->value === $answer) {
                    return $answer;
                }
            }
            $this->error("  '$answer' is not one of the choices.");
        }
    }

    /** @param list<Choice> $choices */
    private function renderChoices(array $choices, ?int $selectedIndex): string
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

    /** @throws CancelledException */
    private function readLineOrCancel(): string
    {
        return $this->terminal->readLine() ?? throw new CancelledException(CancelReason::InputClosed);
    }

    /** @throws NotInteractiveException */
    private function requireInteractive(string $question): void
    {
        if (!$this->isInteractive()) {
            throw new NotInteractiveException($question);
        }
    }

    private function message(string $text): void
    {
        if (!$this->mode->silent) {
            $this->terminal->writeError($text . "\n");
        }
    }

    private function prompt(string $text): void
    {
        $this->terminal->writeError($text);
    }

    private function style(string $code, string $text): string
    {
        return $this->terminal->supportsColor() && $text !== '' ? "\033[{$code}m$text\033[0m" : $text;
    }
}
