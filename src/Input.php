<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/**
 * What the command was called with.
 *
 *   tool deploy staging region=eu --force -- literal=text
 *
 * gives positionals [staging, literal=text], options {region: eu, force: y}
 * and, after the application resolves the command's arguments, their values.
 */
final readonly class Input
{
    private const string OPTION_NAME = '[A-Za-z_][A-Za-z0-9_.-]*';

    /**
     * @param list<string> $positionals
     * @param array<string, string> $options
     * @param array<string, string> $argumentValues
     */
    public function __construct(
        private array $positionals = [],
        private array $options = [],
        private array $argumentValues = [],
    ) {
    }

    /** @param list<string> $tokens the words after the command name */
    public static function fromTokens(array $tokens): self
    {
        $positionals = [];
        $options = [];
        $onlyPositionalsFollow = false;

        foreach ($tokens as $token) {
            if ($onlyPositionalsFollow) {
                $positionals[] = $token;
            } elseif ($token === '--') {
                $onlyPositionalsFollow = true;
            } elseif (preg_match('/^(?:--)?(' . self::OPTION_NAME . ')=(.*)$/s', $token, $match) === 1) {
                $options[$match[1]] = $match[2];
            } elseif (preg_match('/^--(' . self::OPTION_NAME . ')$/', $token, $match) === 1) {
                $options[$match[1]] = 'y';
            } else {
                $positionals[] = $token;
            }
        }

        return new self($positionals, $options);
    }

    /** @param array<string, string> $argumentValues */
    public function withArgumentValues(array $argumentValues): self
    {
        return new self($this->positionals, $this->options, $argumentValues);
    }

    public function positional(int $index): ?string
    {
        return $this->positionals[$index] ?? null;
    }

    /** @return list<string> */
    public function positionals(): array
    {
        return $this->positionals;
    }

    public function option(string $name): ?string
    {
        return $this->options[$name] ?? null;
    }

    /** @return array<string, string> every name=value given, declared as an argument or not */
    public function options(): array
    {
        return $this->options;
    }

    /** @return array<string, string> the options that are not declared arguments of the command */
    public function undeclaredOptions(): array
    {
        return array_diff_key($this->options, $this->argumentValues);
    }

    /** The value of a declared argument, given or asked. */
    public function string(string $argumentName): string
    {
        if (!array_key_exists($argumentName, $this->argumentValues)) {
            throw new InvalidDefinition("'$argumentName' is not a declared argument of this command.");
        }
        return $this->argumentValues[$argumentName];
    }

    /** A declared confirm argument as a bool. */
    public function bool(string $argumentName): bool
    {
        return $this->string($argumentName) === 'y';
    }

    /** A declared argument as an integer. Declare it withRule(Rule::integer()) so a wrong value is a usage error. */
    public function int(string $argumentName): int
    {
        $value = $this->string($argumentName);
        $number = filter_var($value, FILTER_VALIDATE_INT);
        if (!is_int($number)) {
            throw new InvalidDefinition("Argument '$argumentName' is '$value', not a whole number: declare it withRule(Rule::integer()).");
        }
        return $number;
    }

    /** The same as string(). */
    public function value(string $argumentName): string
    {
        return $this->string($argumentName);
    }

    /** The same as bool(). */
    public function flag(string $argumentName): bool
    {
        return $this->bool($argumentName);
    }
}
