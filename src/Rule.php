<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

use Cipherox\PhpCli\Rules\EmailRule;
use Cipherox\PhpCli\Rules\ExistingDirectoryRule;
use Cipherox\PhpCli\Rules\ExistingFileRule;
use Cipherox\PhpCli\Rules\IntegerRule;
use Cipherox\PhpCli\Rules\PatternRule;
use Cipherox\PhpCli\Rules\UrlRule;

/**
 * A check on a value, for Argument::withRule() and Console::ask(). Use a ready-made one, or extend this class:
 * check() returns RuleResult::ok($value), or RuleResult::err() with a RuleViolation.
 */
abstract class Rule
{
    abstract public function check(string $value): RuleResult;

    /**
     * What the rule adds to the argument's JSON Schema, for editors: ['minimum' => 1]. Empty when it cannot say.
     *
     * @return array<string, mixed>
     */
    public function schema(): array
    {
        return [];
    }

    /** The value matches the regular expression; $message says what is expected ("lower case and dashes"). */
    final public static function pattern(string $regularExpression, string $message): self
    {
        return new PatternRule($regularExpression, $message);
    }

    final public static function integer(?int $minimum = null, ?int $maximum = null): self
    {
        return new IntegerRule($minimum, $maximum);
    }

    final public static function email(): self
    {
        return new EmailRule();
    }

    final public static function url(): self
    {
        return new UrlRule();
    }

    final public static function existingDirectory(): self
    {
        return new ExistingDirectoryRule();
    }

    final public static function existingFile(): self
    {
        return new ExistingFileRule();
    }
}
