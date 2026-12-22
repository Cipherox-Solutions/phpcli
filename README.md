# phpcli

A small PHP framework for command-line tools. Strictly typed, no dependencies.

- **One class per command.** Write `summary()` and `run()`, drop the file in a folder, done.
- **Declared arguments are asked when missing.** A person at the keyboard gets a prompt: text, a yes/no, or a list picked with the arrow keys. A script passes `name=value` and gets a clear error with exit code 2 instead of a hanging prompt.
- **For people and for scripts.** `--json` or `--output=kv` print a command's result for scripts to parse, `-n` never asks, `-s` prints only the result. Prompts and messages go to STDERR, so STDOUT holds only the result.
- **A menu for free.** Run the tool with no arguments and pick a command from a list.
- **Help is generated** from each command's summary, usage lines and arguments.
- **Testable.** `ScriptedTerminal` feeds lines and key presses and collects the output, so a command's prompts are tested without a console.

Requires PHP 8.4+ with `mbstring`. Works on Windows, Linux and macOS.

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

`bin/tool`:

```php
<?php
require __DIR__ . '/../vendor/autoload.php';

use Cipherox\PhpCli\Application;

$application = (new Application('tool', '1.0'))
    ->discover(__DIR__ . '/../src/Command', 'App\Command');

exit($application->run(array_slice($argv, 1)));
```

`src/Command/DeployCommand.php`:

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

```text
$ tool deploy target=prod --migrate          runs, nothing asked
$ tool deploy                                asks for target (arrow keys), uses the defaults
$ tool deploy -n                             "Missing target=<value>.", exit 2
$ tool                                       menu of every command; each argument is asked
$ tool help deploy                           summary, usage lines and arguments
$ tool deploy --save=deploy.yaml             asks, then writes the values used as a file
$ tool run deploy.yaml                       checks every step in the file, then runs them
$ tool schema                                JSON Schema of the file, for editors
```

The same declarations check a YAML or JSON file of steps and a call from PHP, `$app->call('deploy', ['target' => 'prod'])`, so the command line, files and code share one validated path.

The menu, the help, the prompts and the flags come from these declarations; nothing else is written for them.

## Documentation

- [Getting started](docs/getting-started.md): install, a tool in two files, what a user sees
- [The command line](docs/command-line.md): words, `name=value`, flags, and how an argument gets its value
- [Arguments and rules](docs/arguments.md): text, choice and yes/no arguments, defaults, rules, positions and `onlyWhen`
- [Talking to the user](docs/console.md): output, prompts, colors and exit codes
- [Results, scripts and progress](docs/results.md): returning a result, `--json`, `--output=kv`, `-s`, `-n`, progress
- [Files, schemas and calls from PHP](docs/files.md): `tool run steps.yaml`, `--save`, `tool schema`, `$app->call()`
- [Testing a command](docs/testing.md): `ScriptedTerminal`, scripted lines and key presses
- [Upgrading from 0.3 or 0.5](docs/upgrading.md): every changed call, old and new

Also on [cipherox.com/open-source/phpcli/docs/](https://cipherox.com/open-source/phpcli/docs/).

## Examples

[`examples/`](examples) holds a small tool: `composer install`, then `php examples/demo`.

## Development

```bash
composer install
composer check        # PHPStan at level max with Ironclad PHP's rules (development only), then PHPUnit
```

## License

Apache-2.0

---

[Our open-source projects](https://cipherox.com/open-source/) · [Support our open-source work](https://cipherox.com/support/) · Made by [Cipherox](https://cipherox.com/)
