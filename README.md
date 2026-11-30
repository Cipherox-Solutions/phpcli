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

A command's name comes from its class: `DeployCommand` → `deploy`, `ListFilesCommand` → `list-files`. Override `name()` to choose another.

## The command line

```text
tool <command> [words] [name=value] [--flag] [-- words]
```

| Written | Read with |
|---|---|
| `staging` (a word) | `$input->positional(0)`, `$input->positionals()`, or `$input->value()` for an argument declared `atPosition(0)` |
| `region=eu` or `--region=eu` | `$input->option('region')`, or `$input->value('region')` when declared |
| `--force` | the same as `force=y`; `$input->flag('force')` when declared as `Argument::confirm` |
| `-- a=b` | everything after `--` is a word |

Options that are not declared arguments are kept: `$input->undeclaredOptions()` gives them all, for commands that take free `NAME=VALUE` pairs.

How a declared argument gets its value:

1. Given on the command line: it must be valid. When it is not, an interactive run asks again; a script gets exit code 2.
2. Missing, with a default: the default. From the menu, every argument that applies is asked, with its default prefilled.
3. Missing, required: asked when interactive, otherwise exit code 2.
4. Declared with `onlyWhen` and the earlier argument holds another value: never asked; missing means its default, or `''` without one.

## Arguments and rules

```php
Argument::text('name', 'description');
Argument::choice('scope', ['user', 'machine']);                    // or value => description
Argument::confirm('force')->withDefault(false);                   // stored as y or n
Argument::text('port')->withRule(Rule::integer(1, 65535));
Argument::text('slug')->withRule(Rule::pattern('/^[a-z-]+$/', 'lower case and dashes'));
Argument::text('dir')->withRule(fn (string $value): ?string => is_writable($value) ? null : 'not writable');
```

`->atPosition(0)` reads the value from a word instead of `name=value` (both work): with `Argument::choice('action', ['list', 'plan'])->atPosition(0)`, `tool win plan` and `tool win action=plan` are the same call, and the menu offers the actions as a list.

`->onlyWhen('action', 'set', 'unset')` makes an argument apply only to some values of an earlier one. With an `action` word followed by `Argument::choice('scope', ['user', 'machine'])->withDefault('user')->onlyWhen('action', 'set')`, the menu asks for the scope after `set` and not after `list`. The argument it depends on must be declared before it.

Ready-made rules: `pattern`, `integer`, `email`, `url`, `existingDirectory`, `existingFile`. A rule is any `Closure(string): ?string` that returns an error message or null. A default that fails its own rules is a mistake in the code and throws when the argument is declared.

## Talking to the user

Inside `run()`, `$console` has `line`, `write`, `success`, `warning`, `muted`, `error` (to STDERR), `table($rows)`, and the prompts `ask`, `confirm`, `choose` for questions that are not arguments. A prompt in a non-interactive run throws a usage error rather than waiting for input that never comes.

Colors follow the terminal and turn off with [`NO_COLOR`](https://no-color.org/).

## Exit codes

| Code | When |
|---|---|
| 0 | `run()` returned 0 |
| 1 | an exception escaped `run()`: its message and location are printed; `PHPCLI_DEBUG=1` adds the trace |
| 2 | wrong usage: unknown command, missing or invalid argument, or a `UsageException` from the command |
| 130 | the user pressed Esc or the input closed at a prompt |

Anything else is what `run()` returned.

## Testing a command

```php
use Cipherox\PhpCli\Application;
use Cipherox\PhpCli\Testing\ScriptedTerminal;

$terminal = new ScriptedTerminal(['staging']);           // lines typed, in order
$application = (new Application('tool', '', $terminal))->add(new DeployCommand());

$this->assertSame(0, $application->run(['deploy']));
$this->assertStringContainsString('Deploying to staging', $terminal->output());
```

Key presses go in the second argument (`new KeyPress(Key::Down)`), and `ScriptedTerminal::nonInteractive()` behaves like a script. Reading more input than was scripted fails the test instead of hanging.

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
