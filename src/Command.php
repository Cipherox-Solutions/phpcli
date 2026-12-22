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

    /**
     * Does the work. Return an exit code (ExitCode::Success->value is 0), or a Result to have it written
     * for the mode (text, --json, --output=kv) with exit code 0. Throw UsageException for a wrong call;
     * the prompts of Console throw CancelledException, NotInteractiveException and TerminalException.
     *
     * @throws UsageException|CancelledException|TerminalException
     */
    abstract public function run(Input $input, Console $console): int|Result;

    /** The word that runs it: the class name without "Command", in kebab-case (DeployAppCommand → deploy-app). */
    public function name(): string
    {
        $shortName = substr((string) strrchr('\\' . static::class, '\\'), 1);
        $withoutSuffix = preg_replace('/Command$/', '', $shortName) ?? $shortName;
        return strtolower(preg_replace('/(?<=[a-z0-9])(?=[A-Z])/', '-', $withoutSuffix) ?? $withoutSuffix);
    }

    /**
     * The named values the command needs, in the order they are asked. Missing ones are asked when the
     * terminal is interactive.
     *
     * @return list<Argument>
     */
    public function arguments(): array
    {
        return [];
    }

    /**
     * Example calls for the help page: the words after the command name => what the call does.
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
