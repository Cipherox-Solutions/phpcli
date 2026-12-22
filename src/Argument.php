<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/**
 * A named value a command needs. It comes from `name=value` on the command line;
 * when it is missing and the terminal is interactive, the user is asked for it.
 */
final readonly class Argument
{
    /**
     * @param list<Choice> $choices
     * @param list<Rule> $rules
     */
    private function __construct(
        public string $name,
        public string $description,
        public ArgumentType $type,
        public array $choices,
        public ?string $default,
        public array $rules,
        public ?int $position = null,
        public ?Condition $condition = null,
    ) {
        if ($position !== null && $position < 0) {
            throw new InvalidDefinition("Argument '$name' cannot sit at position $position.");
        }
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_.-]*$/', $name) !== 1) {
            throw new InvalidDefinition("Argument name '$name' must start with a letter or _ and hold only letters, digits, _ . -");
        }
        if ($type === ArgumentType::Choice && $choices === []) {
            throw new InvalidDefinition("Choice argument '$name' needs at least one choice.");
        }
        if ($condition !== null && $condition->argument === $name) {
            throw new InvalidDefinition("Argument '$name' cannot depend on itself.");
        }
        if ($default !== null && !$this->validate($default)->isOk()) {
            throw new InvalidDefinition("Default '$default' of argument '$name' is not valid.");
        }
    }

    public static function text(string $name, string $description = ''): self
    {
        return new self($name, $description, ArgumentType::Text, [], null, []);
    }

    /**
     * One of a fixed set of values: a list, ['user', 'machine'], or value => description.
     *
     * @param array<int|string, string> $choices
     */
    public static function choice(string $name, array $choices, string $description = ''): self
    {
        return new self($name, $description, ArgumentType::Choice, Choice::listFrom($choices), null, []);
    }

    /** A yes/no answer; read it with Input::flag(). */
    public static function confirm(string $name, string $description = ''): self
    {
        return new self($name, $description, ArgumentType::Confirm, [], null, []);
    }

    public function withDefault(string|bool $default): self
    {
        $defaultText = is_bool($default) ? ($default ? 'y' : 'n') : $default;
        return new self($this->name, $this->description, $this->type, $this->choices, $defaultText, $this->rules, $this->position, $this->condition);
    }

    public function withRule(Rule $rule): self
    {
        return new self($this->name, $this->description, $this->type, $this->choices, $this->default, [...$this->rules, $rule], $this->position, $this->condition);
    }

    /** Reads the value from a word instead: atPosition(0) takes `plan` from `tool win plan`. name=value still works. */
    public function atPosition(int $position): self
    {
        return new self($this->name, $this->description, $this->type, $this->choices, $this->default, $this->rules, $position, $this->condition);
    }

    /**
     * Applies only when an earlier argument holds one of the values: onlyWhen('action', 'set', 'unset').
     * Otherwise it is never asked, and a missing value is its default, or '' without one.
     */
    public function onlyWhen(string $argumentName, string ...$values): self
    {
        $condition = new Condition($argumentName, array_values($values));
        return new self($this->name, $this->description, $this->type, $this->choices, $this->default, $this->rules, $this->position, $condition);
    }

    /**
     * Whether the argument applies, given the values of the arguments declared before it.
     *
     * @param array<string, string> $earlierValues
     */
    public function appliesGiven(array $earlierValues): bool
    {
        if ($this->condition === null) {
            return true;
        }
        if (!array_key_exists($this->condition->argument, $earlierValues)) {
            throw new InvalidDefinition("Argument '$this->name' depends on '{$this->condition->argument}', which must be declared before it.");
        }
        return in_array($earlierValues[$this->condition->argument], $this->condition->values, true);
    }

    /** How the help page writes it: <name> for a word, name= otherwise. */
    public function usageLabel(): string
    {
        return $this->position === null ? "$this->name=" : "<$this->name>";
    }

    public function isRequired(): bool
    {
        return $this->default === null;
    }

    /** @return list<string> */
    public function choiceValues(): array
    {
        return array_map(static fn (Choice $choice): string => $choice->value, $this->choices);
    }

    /** Turns what the user typed into the stored value: confirm answers become "y" or "n". */
    public function normalize(string $value): string
    {
        $trimmed = trim($value);
        if ($this->type !== ArgumentType::Confirm) {
            return $trimmed;
        }
        return match (strtolower($trimmed)) {
            'y', 'yes', 'true', '1' => 'y',
            'n', 'no', 'false', '0' => 'n',
            default => $trimmed,
        };
    }

    /** Checks a normalized value: ok with the value, or err with the first violation found. */
    public function validate(string $value): ValueResult
    {
        if ($value === '') {
            return ValueResult::err(new Violation($this->name, ViolationReason::Empty));
        }
        if ($this->type === ArgumentType::Choice && !in_array($value, $this->choiceValues(), true)) {
            return ValueResult::err(new Violation($this->name, ViolationReason::NotAChoice));
        }
        if ($this->type === ArgumentType::Confirm && $value !== 'y' && $value !== 'n') {
            return ValueResult::err(new Violation($this->name, ViolationReason::NotYesOrNo));
        }
        foreach ($this->rules as $rule) {
            $result = $rule->check($value);
            if ($result->violation !== null) {
                return ValueResult::err(new Violation($this->name, ViolationReason::BrokenRule, $result->violation));
            }
        }
        return ValueResult::ok($value);
    }
}
