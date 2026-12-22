# Getting started

## What you need

- PHP 8.4 or later, with `mbstring`
- Composer
- Windows, Linux or macOS

## Install

phpcli and [Ironclad PHP](https://github.com/Cipherox-Solutions/icphp-public), which it builds on, are not on Packagist yet. Point Composer at both repositories first; Composer reads repositories only from your own `composer.json`, so both lines are needed:

```bash
composer config repositories.icphp vcs https://github.com/Cipherox-Solutions/icphp-public
composer config repositories.phpcli vcs https://github.com/Cipherox-Solutions/phpcli
composer require icphp/framework:^0.2 cipherox/phpcli:^0.4
```

phpcli needs only `icphp/core` (typed lists, maps and results). Ironclad PHP publishes it inside `icphp/framework`, so for now that package and its dependencies (about 50 packages, mostly Symfony components) come along.

Composer reads these repositories through GitHub's API, which allows 60 requests an hour without a token. If it stops with "Could not authenticate against github.com", give Composer a token (`composer config -g github-oauth.github.com <token>`) or let it clone with git instead:

```bash
composer config repositories.icphp '{"type": "vcs", "url": "https://github.com/Cipherox-Solutions/icphp-public", "no-api": true}'
composer config repositories.phpcli '{"type": "vcs", "url": "https://github.com/Cipherox-Solutions/phpcli", "no-api": true}'
```

## A tool in two files

The entry point, `bin/tool`:

```php
<?php
require __DIR__ . '/../vendor/autoload.php';

use Cipherox\PhpCli\Application;

$application = (new Application('tool', '1.0'))
    ->discover(__DIR__ . '/../src/Command', 'App\\Command');

exit($application->run(...array_slice($argv, 1)));
```

One command, `src/Command/DeployCommand.php`:

```php
<?php
namespace App\Command;

use Cipherox\PhpCli\{Argument, ArgumentList, Choice, ChoiceList, Command, Console, ExitCode, Input, Rule, Usage, UsageList};

final class DeployCommand extends Command
{
    public function summary(): string
    {
        return 'Deploy the app';
    }

    public function arguments(): ArgumentList
    {
        return new ArgumentList(
            Argument::choice('target', new ChoiceList(new Choice('staging', 'test server'), new Choice('prod', 'live'))),
            Argument::text('replicas', 'how many')->withDefault('2')->withRule(Rule::integer(1, 10)),
            Argument::confirm('migrate', 'run migrations first')->withDefault(true),
        );
    }

    public function usage(): UsageList
    {
        return new UsageList(new Usage('target=staging', 'deploy to staging with the defaults'));
    }

    public function run(Input $input, Console $console): int
    {
        $console->line("Deploying to {$input->value('target')}, {$input->value('replicas')} replicas");
        if ($input->flag('migrate')) {
            $console->muted('running migrations');
        }
        $console->success('Done.');
        return ExitCode::Success->value;
    }
}
```

## What a user sees

```text
$ tool deploy target=prod --migrate          runs, nothing asked
$ tool deploy                                asks for target (arrow keys), uses the defaults
$ tool deploy < /dev/null                    "Missing target=<value>.", exit 2
$ tool                                       menu of every command; each argument is asked
$ tool help deploy                           summary, usage lines and arguments
```

- **The menu:** `tool` with no arguments lists every command. Pick one with the arrow keys, then each argument is asked with its default filled in. Esc quits.
- **The help:** `tool help` gives one line per command. `tool help deploy` or `tool deploy --help` shows the summary, `description()`, the `usage()` lines and every argument.
- **Scripts:** with no terminal attached, nothing is asked. A missing required argument is an error with exit code 2, never a prompt that hangs.

## Commands and their names

A command's name comes from its class: `DeployCommand` → `deploy`, `ListFilesCommand` → `list-files`. Override `name()` to choose another. `help` is built in, and two commands with the same name are an error when they are added.

`discover($directory, $namespace)` adds every concrete `Command` class in a folder (not its subfolders). Each file holds one class named like the file, with a constructor that takes no arguments. A command that needs constructor arguments is added with `add(new MyCommand($service))`.

| Method | Required | What it gives |
|---|---|---|
| `summary()` | yes | the one line in the menu and in `help` |
| `run(Input, Console)` | yes | the work; its return value is the exit code |
| `arguments()` | no | the declared arguments, in the order they are asked |
| `usage()` | no | example calls as `Usage(call, meaning)`, shown in the help |
| `description()` | no | longer text under the summary on the help page |

## Try the example

The repository's `examples/` folder holds a small tool:

```bash
composer install
php examples/demo
php examples/demo greet name=Ada language=es --shout
```
