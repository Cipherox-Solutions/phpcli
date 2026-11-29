<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/**
 * One command of a tool. Extend it, fill in summary() and run(), and register it with Application::add()
 * or put it in a folder given to Application::discover().
 */
abstract class Command
{
    /** One line for the command list. */
    abstract public function summary(): string;

    /** Returns the exit code: 0 for success. */
    abstract public function run(Input $input, Console $console): int;

    /** The word that runs it: the class name without "Command", in kebab-case (DeployAppCommand → deploy-app). */
    public function name(): string
    {
        $shortName = substr(strrchr('\\' . static::class, '\\') ?: static::class, 1);
        $withoutSuffix = preg_replace('/Command$/', '', $shortName) ?: $shortName;
        return strtolower(preg_replace('/(?<=[a-z0-9])(?=[A-Z])/', '-', $withoutSuffix) ?? $withoutSuffix);
    }

    /**
     * The named values the command needs. Missing ones are asked when the terminal is interactive.
     *
     * @return list<Argument>
     */
    public function arguments(): array
    {
        return [];
    }

    /**
     * Example calls for the help page, without the tool name: "add <domain> <port>" => "map a domain to a port".
     *
     * @return array<string, string>
     */
    public function usage(): array
    {
        return [];
    }

    /** Longer text shown under the summary on the command's help page. */
    public function description(): string
    {
        return '';
    }
}
