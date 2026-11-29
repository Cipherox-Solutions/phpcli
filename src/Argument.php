<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

use Closure;
use LogicException;

/**
 * A named value a command needs. It comes from `name=value` on the command line;
 * when it is missing and the terminal is interactive, the user is asked for it.
 */
final readonly class Argument
{
    /**
     * @param array<string, string> $choices value => description, for ArgumentType::Choice
     * @param list<Closure(string): ?string> $rules each returns an error message, or null when the value is fine
     * @param int|null $position the word on the command line that holds the value, counted from 0 after the command
     * @param string|null $onlyWhenArgument an earlier argument that decides whether this one applies
     * @param list<string> $onlyWhenValues the values of that argument for which this one applies
     */
    private function __construct(
        public string $name,
        public string $description,
        public ArgumentType $type,
        public array $choices,
        public ?string $default,
        public array $rules,
        public ?int $position = null,
        public ?string $onlyWhenArgument = null,
        public array $onlyWhenValues = [],
    ) {
        if ($position !== null && $position < 0) {
            throw new LogicException("Argument '$name' cannot sit at position $position.");
        }
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_.-]*$/', $name) !== 1) {
            throw new LogicException("Argument name '$name' must start with a letter or _ and hold only letters, digits, _ . -");
        }
        if ($type === ArgumentType::Choice && $choices === []) {
            throw new LogicException("Choice argument '$name' needs at least one choice.");
        }
        if ($onlyWhenArgument === $name) {
            throw new LogicException("Argument '$name' cannot depend on itself.");
        }
        if ($onlyWhenArgument !== null && $onlyWhenValues === []) {
            throw new LogicException("Argument '$name' needs at least one value of '$onlyWhenArgument' to apply to.");
        }
        if ($default !== null && $this->check($default) !== null) {
            throw new LogicException("Default '$default' of argument '$name' is not valid: " . $this->check($default));
        }
    }

    public static function text(string $name, string $description = ''): self
    {
        return new self($name, $description, ArgumentType::Text, [], null, []);
    }

    /** @param array<string, string>|list<string> $choices value => description, or a plain list of values */
    public static function choice(string $name, array $choices, string $description = ''): self
    {
        $choicesWithDescriptions = [];
        foreach ($choices as $value => $choiceDescription) {
            $key = array_is_list($choices) ? $choiceDescription : (string) $value;
            $choicesWithDescriptions[$key] = array_is_list($choices) ? '' : $choiceDescription;
        }
        return new self($name, $description, ArgumentType::Choice, $choicesWithDescriptions, null, []);
    }

    /** A yes/no answer; read it with Input::flag(). */
    public static function confirm(string $name, string $description = ''): self
    {
        return new self($name, $description, ArgumentType::Confirm, [], null, []);
    }

    public function withDefault(string|bool $default): self
    {
        $defaultText = is_bool($default) ? ($default ? 'y' : 'n') : $default;
        return new self($this->name, $this->description, $this->type, $this->choices, $defaultText, $this->rules, $this->position, $this->onlyWhenArgument, $this->onlyWhenValues);
    }

    /** @param Closure(string): ?string $rule returns an error message, or null when the value is fine */
    public function withRule(Closure $rule): self
    {
        return new self($this->name, $this->description, $this->type, $this->choices, $this->default, [...$this->rules, $rule], $this->position, $this->onlyWhenArgument, $this->onlyWhenValues);
    }

    /** Reads the value from a word instead: atPosition(0) takes `plan` from `tool win plan`. name=value still works. */
    public function atPosition(int $position): self
    {
        return new self($this->name, $this->description, $this->type, $this->choices, $this->default, $this->rules, $position, $this->onlyWhenArgument, $this->onlyWhenValues);
    }

    /**
     * Applies only when an earlier argument holds one of the values: onlyWhen('action', 'set', 'unset').
     * Otherwise it is never asked, and a missing value is its default, or '' without one.
     */
    public function onlyWhen(string $argumentName, string ...$values): self
    {
        return new self($this->name, $this->description, $this->type, $this->choices, $this->default, $this->rules, $this->position, $argumentName, array_values($values));
    }

    /** @param array<string, string> $earlierValues the values of the arguments declared before this one */
    public function appliesGiven(array $earlierValues): bool
    {
        if ($this->onlyWhenArgument === null) {
            return true;
        }
        if (!array_key_exists($this->onlyWhenArgument, $earlierValues)) {
            throw new LogicException("Argument '$this->name' depends on '$this->onlyWhenArgument', which must be declared before it.");
        }
        return in_array($earlierValues[$this->onlyWhenArgument], $this->onlyWhenValues, true);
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

    /** The error message for a normalized value, or null when it is valid. */
    public function check(string $value): ?string
    {
        if ($value === '') {
            return "$this->name must not be empty";
        }
        if ($this->type === ArgumentType::Choice && !array_key_exists($value, $this->choices)) {
            return "$this->name must be one of: " . implode(', ', array_keys($this->choices));
        }
        if ($this->type === ArgumentType::Confirm && $value !== 'y' && $value !== 'n') {
            return "$this->name must be y or n";
        }
        foreach ($this->rules as $rule) {
            $error = $rule($value);
            if ($error !== null) {
                return "$this->name: $error";
            }
        }
        return null;
    }
}
