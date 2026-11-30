# phpcli

A small PHP framework for command-line tools, with no dependencies.

- **One class per command.** Write `summary()` and `run()`, drop the file in a folder, done.
- **Declared arguments are asked when missing.** A person at the keyboard gets a prompt: text, a yes/no, or a list picked with the arrow keys. A script passes `name=value` and gets a clear error with exit code 2 instead of a hanging prompt.
- **A menu for free.** Run the tool with no arguments and pick a command from a list.
- **Help is generated** from each command's summary, usage lines and arguments.
- **Testable.** `ScriptedTerminal` feeds lines and key presses and collects the output, so a command's prompts are tested without a console.

Requires PHP 8.2+ with `mbstring`. Works on Windows, Linux and macOS.

## Install

phpcli is not on Packagist yet, so point Composer at this repository first:

```bash
composer config repositories.phpcli vcs https://github.com/Cipherox-Solutions/phpcli
composer require cipherox/phpcli:^0.3
```

## A tool in two files

`bin/tool`:

```php
<?php
require __DIR__ . '/../vendor/autoload.php';

use Cipherox\PhpCli\Application;

$application = (new Application('tool', '1.0'))
    ->discover(__DIR__ . '/../src/Command', 'App\\Command');

exit($application->run(array_slice($argv, 1)));
```

`src/Command/DeployCommand.php`:

```php
<?php
namespace App\Command;

use Cipherox\PhpCli\{Argument, Command, Console, Input, Rule};

final class DeployCommand extends Command
{
    public function summary(): string
    {
        return 'Deploy the app';
    }

    public function arguments(): array
    {
        return [
            Argument::choice('target', ['staging' => 'test server', 'prod' => 'live']),
            Argument::text('replicas', 'how many')->withDefault('2')->withRule(Rule::integer(1, 10)),
            Argument::confirm('migrate', 'run migrations first')->withDefault(true),
        ];
    }

    public function usage(): array
    {
        return ['target=staging' => 'deploy to staging with the defaults'];
    }

    public function run(Input $input, Console $console): int
    {
        $console->line("Deploying to {$input->value('target')}, {$input->value('replicas')} replicas");
        if ($input->flag('migrate')) {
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
$ tool deploy < /dev/null                    "Missing target=<value>.", exit 2
$ tool                                       menu of every command; each argument is asked
$ tool help deploy                           summary, usage lines and arguments
```

The menu, the help and the prompts come from these declarations; nothing else is written for them.

## Documentation

- [Getting started](docs/getting-started.md): install, a tool in two files, what a user sees
- [The command line](docs/command-line.md): words, `name=value`, flags, and how an argument gets its value
- [Arguments and rules](docs/arguments.md): text, choice and yes/no arguments, defaults, rules, positions and `onlyWhen`
- [Talking to the user](docs/console.md): output, prompts, colors and exit codes
- [Testing a command](docs/testing.md): `ScriptedTerminal`, scripted lines and key presses

Also on [cipherox.com/open-source/phpcli/docs/](https://cipherox.com/open-source/phpcli/docs/).

## Examples

[`examples/`](examples) holds a small tool: `composer install`, then `php examples/demo`.

## Development

```bash
composer install
composer check        # PHPStan at level max, then PHPUnit
```

## License

Apache-2.0

---

[Our open-source projects](https://cipherox.com/open-source/) · [Support our open-source work](https://cipherox.com/support/) · Made by [Cipherox](https://cipherox.com/)
