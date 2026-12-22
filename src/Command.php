<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

use Icphp\Core\Attribute\Throws;

/**
 * One command of a tool. Extend it, fill in summary() and run(), and register it with Application::add()
 * or put it in a folder given to Application::discover().
 */
abstract class Command
{
    /** One line for the command list. */
    abstract public function summary(): string;

    /**
     * Returns the exit code: 0 (ExitCode::Success->value) for success. Throw UsageException for a wrong call;
     * the prompts of Console throw CancelledException, NotInteractiveException and TerminalException.
     */
    #[Throws(UsageException::class, CancelledException::class, TerminalException::class)]
    abstract public function run(Input $input, Console $console): int;

    /** The word that runs it: the class name without "Command", in kebab-case (DeployAppCommand → deploy-app). */
    public function name(): string
    {
        $shortName = substr((string) strrchr('\\' . static::class, '\\'), 1);
        $withoutSuffix = preg_replace('/Command$/', '', $shortName) ?? $shortName;
        return strtolower(preg_replace('/(?<=[a-z0-9])(?=[A-Z])/', '-', $withoutSuffix) ?? $withoutSuffix);
    }

    /** The named values the command needs. Missing ones are asked when the terminal is interactive. */
    public function arguments(): ArgumentList
    {
        return new ArgumentList();
    }

    /** Example calls for the help page. */
    public function usage(): UsageList
    {
        return new UsageList();
    }

    /** Longer text shown under the summary on the command's help page. */
    public function description(): string
    {
        return '';
    }
}
