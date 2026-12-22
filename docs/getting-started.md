# Getting started

## What you need

- PHP 8.4 or later, with `mbstring`
- Composer
- Windows, Linux or macOS

## Install

phpcli has no dependencies besides PHP. It is not on Packagist yet, so point Composer at its repository first:

```bash
composer config repositories.phpcli vcs https://github.com/Cipherox-Solutions/phpcli
composer require cipherox/phpcli:^0.6
```

Composer reads the repository through GitHub's API, which allows 60 requests an hour without a token. If it stops with "Could not authenticate against github.com", give Composer a token (`composer config -g github-oauth.github.com <token>`) or let it clone with git instead:

```bash
composer config repositories.phpcli '{"type": "vcs", "url": "https://github.com/Cipherox-Solutions/phpcli", "no-api": true}'
```

## A tool in two files

The entry point, `bin/tool`:

```php
<?php
require __DIR__ . '/../vendor/autoload.php';

use Cipherox\PhpCli\Application;

$application = (new Application('tool', '1.0'))
    ->discover(__DIR__ . '/../src/Command', 'App\Command');

exit($application->run(array_slice($argv, 1)));
```

One command, `src/Command/DeployCommand.php`:

```php
<?php
namespace App\Command;

use Cipherox\PhpCli\Argument;
use Cipherox\PhpCli\Command;
use Cipherox\PhpCli\Console;
use Cipherox\PhpCli\Input;
use Cipherox\PhpCli\Rule;

final class DeployCommand extends Command
{
    public function summary(): string
    {
        return 'Deploy the app';
    }

    public function arguments(): array
    {
        return [
            Argument::choice('target', [
                'staging' => 'test server',
                'prod' => 'live',
            ]),

            Argument::text('replicas', 'how many')
                ->withDefault('2')
                ->withRule(Rule::integer(1, 10)),

            Argument::confirm('migrate', 'run migrations first')
                ->withDefault(true),
        ];
    }

    public function usage(): array
    {
        return [
            'target=staging' => 'deploy to staging with the defaults',
        ];
    }

    public function run(Input $input, Console $console): int
    {
        $target = $input->string('target');
        $replicas = $input->int('replicas');

        $console->line("Deploying to $target, $replicas replicas");

        if ($input->bool('migrate')) {
            $console->muted('running migrations');
        }

        $console->success('Done.');

        return 0;
    }
}
```

## What a user sees

```text
$ tool deploy target=prod --migrate          runs, nothing asked
$ tool deploy                                asks for target (arrow keys), uses the defaults
$ tool deploy -n                             "Missing target=<value>.", exit 2
$ tool                                       menu of every command; each argument is asked
$ tool help deploy                           summary, usage lines and arguments
```

- **The menu:** `tool` with no arguments lists every command. Pick one with the arrow keys, then each argument is asked with its default filled in. Esc quits.
- **The help:** `tool help` gives one line per command. `tool help deploy` or `tool deploy --help` shows the summary, `description()`, the `usage()` lines and every argument.
- **Scripts:** with no terminal attached, or with `-n`, nothing is asked. Every missing required argument is named in one error with exit code 2, never a prompt that hangs.

## Commands and their names

A command's name comes from its class: `DeployCommand` → `deploy`, `ListFilesCommand` → `list-files`. Override `name()` to choose another. `help` is built in, an argument cannot be named after a global flag (`help`, `silent`, `json`, `output`, `no-interaction`), and two commands with the same name are an error when they are added.

`discover($directory, $namespace)` adds every concrete `Command` class in a folder (not its subfolders). Each file holds one class named like the file, with a constructor that takes no arguments. A command that needs constructor arguments is added with `add(new MyCommand($service))`.

| Method | Required | What it gives |
|---|---|---|
| `summary()` | yes | the one line in the menu and in `help` |
| `run(Input, Console)` | yes | the work; returns the exit code, or a `Result` to print ([results](results.md)) |
| `arguments()` | no | the declared arguments, in the order they are asked |
| `usage()` | no | example calls as `call => meaning`, shown in the help |
| `description()` | no | longer text under the summary on the help page |

## Try the example

The repository's `examples/` folder holds a small tool:

```bash
composer install
php examples/demo
php examples/demo greet name=Ada language=es --shout
```
