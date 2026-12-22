<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Tests\Fixtures;

use Cipherox\PhpCli\Argument;
use Cipherox\PhpCli\Command;
use Cipherox\PhpCli\Console;
use Cipherox\PhpCli\Input;

/** Like syscli's env: an action word, a conditional argument, undeclared name=value options and a later word. */
final class EnvCommand extends Command
{
    /** @var list<array{action: string, scope: string, options: array<string, string>, words: list<string>}> */
    private array $runs = [];

    /** @return list<array{action: string, scope: string, options: array<string, string>, words: list<string>}> */
    public function runs(): array
    {
        return $this->runs;
    }

    public function summary(): string
    {
        return 'Set or unset variables';
    }

    public function arguments(): array
    {
        return [
            Argument::choice('action', ['list', 'set', 'unset'], 'what to do')->atPosition(0)->withDefault('list'),
            Argument::choice('scope', ['user', 'machine'], 'where')->withDefault('user')->onlyWhen('action', 'set', 'unset'),
        ];
    }

    public function run(Input $input, Console $console): int
    {
        $this->runs[] = [
            'action' => $input->string('action'),
            'scope' => $input->string('scope'),
            'options' => $input->undeclaredOptions(),
            'words' => $input->positionals(),
        ];
        return 0;
    }
}
