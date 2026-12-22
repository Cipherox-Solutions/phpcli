# phpcli

A small PHP framework for command-line tools, built on Ironclad PHP's typed core.

- **One class per command.** Write `summary()` and `run()`, drop the file in a folder, done.
- **Declared arguments are asked when missing.** A person at the keyboard gets a prompt: text, a yes/no, or a list picked with the arrow keys. A script passes `name=value` and gets a clear error with exit code 2 instead of a hanging prompt.
- **A menu for free.** Run the tool with no arguments and pick a command from a list.
- **Help is generated** from each command's summary, usage lines and arguments.
- **Testable.** `ScriptedTerminal` feeds lines and key presses and collects the output, so a command's prompts are tested without a console.

Requires PHP 8.4+ with `mbstring`. Works on Windows, Linux and macOS.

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

`bin/tool`:

```php
<?php
require __DIR__ . '/../vendor/autoload.php';

use Cipherox\PhpCli\Application;

$application = (new Application('tool', '1.0'))
    ->discover(__DIR__ . '/../src/Command', 'App\\Command');

exit($application->run(...array_slice($argv, 1)));
```

`src/Command/DeployCommand.php`:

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
- [Upgrading from 0.3](docs/upgrading.md): every changed call, old and new

Also on [cipherox.com/open-source/phpcli/docs/](https://cipherox.com/open-source/phpcli/docs/).

## Examples

[`examples/`](examples) holds a small tool: `composer install`, then `php examples/demo`.

## Development

```bash
composer install
composer check        # generated types up to date, PHPStan at level max with Ironclad PHP's rules, then PHPUnit
```

## License

Apache-2.0

---

[Our open-source projects](https://cipherox.com/open-source/) · [Support our open-source work](https://cipherox.com/support/) · Made by [Cipherox](https://cipherox.com/)
