<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Examples;

use Cipherox\PhpCli\Argument;
use Cipherox\PhpCli\ArgumentList;
use Cipherox\PhpCli\Choice;
use Cipherox\PhpCli\ChoiceList;
use Cipherox\PhpCli\Command;
use Cipherox\PhpCli\Console;
use Cipherox\PhpCli\ExitCode;
use Cipherox\PhpCli\Input;
use Cipherox\PhpCli\Rule;
use Cipherox\PhpCli\Usage;
use Cipherox\PhpCli\UsageList;

final class GreetCommand extends Command
{
    #[\Override]
    public function summary(): string
    {
        return 'Say hello to someone';
    }

    #[\Override]
    public function arguments(): ArgumentList
    {
        return new ArgumentList(
            Argument::text('name', 'who to greet')->withRule(Rule::pattern('/^\p{L}[\p{L} .\'-]*$/u', 'letters only')),
            Argument::choice('language', new ChoiceList(
                new Choice('en', 'English'),
                new Choice('es', 'Spanish'),
                new Choice('ur', 'Urdu'),
            ), 'greeting language')->withDefault('en'),
            Argument::confirm('shout', 'in capitals')->withDefault(false),
        );
    }

    #[\Override]
    public function usage(): UsageList
    {
        return new UsageList(
            new Usage('name=Ada', 'greet Ada in English'),
            new Usage('name=Ada language=es --shout', 'greet Ada in Spanish, in capitals'),
        );
    }

    #[\Override]
    public function run(Input $input, Console $console): int
    {
        $greeting = match ($input->value('language')) {
            'es' => 'Hola',
            'ur' => 'Assalam o Alaikum',
            default => 'Hello',
        };
        $message = "$greeting, {$input->value('name')}!";
        $console->success($input->flag('shout') ? mb_strtoupper($message) : $message);
        return ExitCode::Success->value;
    }
}
