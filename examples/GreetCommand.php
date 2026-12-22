<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Examples;

use Cipherox\PhpCli\Argument;
use Cipherox\PhpCli\Command;
use Cipherox\PhpCli\Console;
use Cipherox\PhpCli\ExitCode;
use Cipherox\PhpCli\Input;
use Cipherox\PhpCli\Rule;

final class GreetCommand extends Command
{
    public function summary(): string
    {
        return 'Say hello to someone';
    }

    public function arguments(): array
    {
        return [
            Argument::text('name', 'who to greet')
                ->withRule(Rule::pattern('/^\p{L}[\p{L} .\'-]*$/u', 'letters only')),

            Argument::choice('language', [
                'en' => 'English',
                'es' => 'Spanish',
                'ur' => 'Urdu',
            ])
                ->withDefault('en'),

            Argument::confirm('shout', 'in capitals')
                ->withDefault(false),
        ];
    }

    public function usage(): array
    {
        return [
            'name=Ada' => 'greet Ada in English',
            'name=Ada language=es --shout' => 'greet Ada in Spanish, in capitals',
        ];
    }

    public function run(Input $input, Console $console): int
    {
        $greeting = match ($input->string('language')) {
            'es' => 'Hola',
            'ur' => 'Assalam o Alaikum',
            default => 'Hello',
        };
        $message = "$greeting, {$input->string('name')}!";

        $console->line($input->bool('shout') ? mb_strtoupper($message) : $message);
        return ExitCode::Success->value;
    }
}
