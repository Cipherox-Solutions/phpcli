<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

use Closure;

/** Ready-made checks for Argument::withRule(). Any Closure(string): ?string works as well. */
final class Rule
{
    /** @return Closure(string): ?string */
    public static function pattern(string $regularExpression, string $message): Closure
    {
        return static fn (string $value): ?string => preg_match($regularExpression, $value) === 1 ? null : $message;
    }

    /** @return Closure(string): ?string */
    public static function integer(?int $minimum = null, ?int $maximum = null): Closure
    {
        return static function (string $value) use ($minimum, $maximum): ?string {
            $number = filter_var($value, FILTER_VALIDATE_INT);
            if ($number === false) {
                return 'must be a whole number';
            }
            if ($minimum !== null && $number < $minimum) {
                return "must be at least $minimum";
            }
            if ($maximum !== null && $number > $maximum) {
                return "must be at most $maximum";
            }
            return null;
        };
    }

    /** @return Closure(string): ?string */
    public static function email(): Closure
    {
        return static fn (string $value): ?string => filter_var($value, FILTER_VALIDATE_EMAIL) === false ? 'must be an email address' : null;
    }

    /** @return Closure(string): ?string */
    public static function url(): Closure
    {
        return static fn (string $value): ?string => filter_var($value, FILTER_VALIDATE_URL) === false ? 'must be a URL' : null;
    }

    /** @return Closure(string): ?string */
    public static function existingDirectory(): Closure
    {
        return static fn (string $value): ?string => is_dir($value) ? null : "no directory at $value";
    }

    /** @return Closure(string): ?string */
    public static function existingFile(): Closure
    {
        return static fn (string $value): ?string => is_file($value) ? null : "no file at $value";
    }
}
