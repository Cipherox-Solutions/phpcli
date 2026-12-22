<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

use Icphp\Core\StringList;
use Icphp\Core\StringMap;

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

    public function __construct(
        private StringList $positionals = new StringList(),
        private StringMap $options = new StringMap(),
        private StringMap $argumentValues = new StringMap(),
    ) {
    }

    /** Parses the words after the command name. */
    public static function fromTokens(string ...$tokens): self
    {
        $positionals = [];
        $options = new StringMap();
        $onlyPositionalsFollow = false;

        foreach ($tokens as $token) {
            if ($onlyPositionalsFollow) {
                $positionals[] = $token;
            } elseif ($token === '--') {
                $onlyPositionalsFollow = true;
            } elseif (preg_match('/^(?:--)?(' . self::OPTION_NAME . ')=(.*)$/s', $token, $match) === 1) {
                $options = $options->with($match[1], $match[2]);
            } elseif (preg_match('/^--(' . self::OPTION_NAME . ')$/', $token, $match) === 1) {
                $options = $options->with($match[1], 'y');
            } else {
                $positionals[] = $token;
            }
        }

        return new self(new StringList(...$positionals), $options);
    }

    public function withArgumentValues(StringMap $argumentValues): self
    {
        return new self($this->positionals, $this->options, $argumentValues);
    }

    public function positional(int $index): ?string
    {
        return $this->positionals->has($index) ? $this->positionals->get($index) : null;
    }

    public function positionals(): StringList
    {
        return $this->positionals;
    }

    public function option(string $name): ?string
    {
        return $this->options->has($name) ? $this->options->get($name) : null;
    }

    /** Every name=value given, declared as an argument or not. */
    public function options(): StringMap
    {
        return $this->options;
    }

    /** The options that are not declared arguments of the command. */
    public function undeclaredOptions(): StringMap
    {
        $undeclared = new StringMap();
        foreach ($this->options as $name => $value) {
            if (!$this->argumentValues->has($name)) {
                $undeclared = $undeclared->with($name, $value);
            }
        }
        return $undeclared;
    }

    /** The value of a declared argument, given or asked. */
    public function value(string $argumentName): string
    {
        if (!$this->argumentValues->has($argumentName)) {
            throw new InvalidDefinition("'$argumentName' is not a declared argument of this command.");
        }
        return $this->argumentValues->get($argumentName);
    }

    /** A declared confirm argument as a bool. */
    public function flag(string $argumentName): bool
    {
        return $this->value($argumentName) === 'y';
    }
}
