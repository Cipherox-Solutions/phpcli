<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

use Icphp\Core\StringList;
use Icphp\Core\StringMap;

/**
 * A named value a command needs. It comes from `name=value` on the command line;
 * when it is missing and the terminal is interactive, the user is asked for it.
 */
final readonly class Argument
{
    private function __construct(
        public string $name,
        public string $description,
        public ArgumentType $type,
        public ChoiceList $choices,
        public ?string $default,
        public RuleList $rules,
        public ?int $position = null,
        public ?Condition $condition = null,
    ) {
        if ($position !== null && $position < 0) {
            throw new InvalidDefinition("Argument '$name' cannot sit at position $position.");
        }
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_.-]*$/', $name) !== 1) {
            throw new InvalidDefinition("Argument name '$name' must start with a letter or _ and hold only letters, digits, _ . -");
        }
        if ($type === ArgumentType::Choice && $choices->isEmpty()) {
            throw new InvalidDefinition("Choice argument '$name' needs at least one choice.");
        }
        if ($condition !== null && $condition->argument === $name) {
            throw new InvalidDefinition("Argument '$name' cannot depend on itself.");
        }
        if ($default !== null && $this->validate($default)->isErr()) {
            throw new InvalidDefinition("Default '$default' of argument '$name' is not valid.");
        }
    }

    public static function text(string $name, string $description = ''): self
    {
        return new self($name, $description, ArgumentType::Text, new ChoiceList(), null, new RuleList());
    }

    /** One of a fixed set of values: Argument::choice('scope', Choice::list('user', 'machine')). */
    public static function choice(string $name, ChoiceList $choices, string $description = ''): self
    {
        return new self($name, $description, ArgumentType::Choice, $choices, null, new RuleList());
    }

    /** A yes/no answer; read it with Input::flag(). */
    public static function confirm(string $name, string $description = ''): self
    {
        return new self($name, $description, ArgumentType::Confirm, new ChoiceList(), null, new RuleList());
    }

    public function withDefault(string|bool $default): self
    {
        $defaultText = is_bool($default) ? ($default ? 'y' : 'n') : $default;
        return new self($this->name, $this->description, $this->type, $this->choices, $defaultText, $this->rules, $this->position, $this->condition);
    }

    public function withRule(Rule $rule): self
    {
        return new self($this->name, $this->description, $this->type, $this->choices, $this->default, $this->rules->with($rule), $this->position, $this->condition);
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
        $condition = new Condition($argumentName, new StringList(...array_values($values)));
        return new self($this->name, $this->description, $this->type, $this->choices, $this->default, $this->rules, $this->position, $condition);
    }

    /** Whether the argument applies, given the values of the arguments declared before it. */
    public function appliesGiven(StringMap $earlierValues): bool
    {
        if ($this->condition === null) {
            return true;
        }
        if (!$earlierValues->has($this->condition->argument)) {
            throw new InvalidDefinition("Argument '$this->name' depends on '{$this->condition->argument}', which must be declared before it.");
        }
        return $this->condition->values->contains($earlierValues->get($this->condition->argument));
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

    public function choiceValues(): StringList
    {
        return new StringList(...array_map(static fn (Choice $choice): string => $choice->value, $this->choices->toArray()));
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
        if ($this->type === ArgumentType::Choice && !$this->choiceValues()->contains($value)) {
            return ValueResult::err(new Violation($this->name, ViolationReason::NotAChoice));
        }
        if ($this->type === ArgumentType::Confirm && $value !== 'y' && $value !== 'n') {
            return ValueResult::err(new Violation($this->name, ViolationReason::NotYesOrNo));
        }
        foreach ($this->rules as $rule) {
            $result = $rule->check($value);
            if ($result->isErr()) {
                return ValueResult::err(new Violation($this->name, ViolationReason::BrokenRule, $result->error()));
            }
        }
        return ValueResult::ok($value);
    }
}
