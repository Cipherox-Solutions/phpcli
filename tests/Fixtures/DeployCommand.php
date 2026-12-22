<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Tests\Fixtures;

use Cipherox\PhpCli\Argument;
use Cipherox\PhpCli\Command;
use Cipherox\PhpCli\Console;
use Cipherox\PhpCli\Input;
use Cipherox\PhpCli\Rule;

/** Records each run, so a test can tell whether any step ran. */
final class DeployCommand extends Command
{
    /** @var list<array<string, string>> */
    private array $runs = [];

    public function __construct(private readonly int $exitCode = 0)
    {
    }

    /** @return list<array<string, string>> */
    public function runs(): array
    {
        return $this->runs;
    }

    public function summary(): string
    {
        return 'Deploy a target';
    }

    public function arguments(): array
    {
        return [
            Argument::choice('target', ['staging', 'prod'], 'where to deploy')->atPosition(0),
            Argument::text('replicas', 'how many')->withDefault('1')->withRule(Rule::integer(1, 10)),
            Argument::confirm('force', 'skip checks')->withDefault('n'),
            Argument::text('label', 'a free label')->withDefault('none'),
        ];
    }

    public function run(Input $input, Console $console): int|Release
    {
        $this->runs[] = [
            'target' => $input->string('target'),
            'replicas' => $input->string('replicas'),
            'force' => $input->string('force'),
            'label' => $input->string('label'),
        ];
        return $this->exitCode === 0 ? new Release($input->string('target'), $input->int('replicas')) : $this->exitCode;
    }
}
