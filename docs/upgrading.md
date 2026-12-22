# Upgrading

## From 0.5 to 0.6

0.6 adds files as a third way to run a command ([files](files.md)). A command needs no change.

```bash
composer require cipherox/phpcli:^0.6
```

- `run` and `schema` are now built-in commands. A tool with a command of either name gets `InvalidDefinition` from `add()`; rename the command.
- `save` is a reserved argument name, for `--save=file.yaml`. Rename an argument called `save`.
- The command list and `help` show `run`, `schema` and the `--save` flag. A test that compares the whole list needs the new lines.
- An unknown command and invalid values from a file or `call()` throw the new `UnknownCommandException` and `InvalidInputException`; both extend `UsageException`, so existing catches still work.
- `Rule` has a new `schema()` method that returns `[]`. A custom rule may override it for editors.

## From 0.3 to 0.5

0.5 keeps the shape of a 0.3 command: `arguments()` returns a list of `Argument`, `usage()` returns call => meaning, and `run(Input, Console)` does the work. Most tools need only the version bump. What changed is below, most likely first.

0.4.0 is superseded: it required Ironclad PHP at run time and replaced arrays with typed lists. 0.5 has no dependencies and takes arrays again. From 0.4, follow this page from the 0.3 column; the 0.4 types (`ArgumentList`, `ChoiceList`, `UsageList`, `StringMap`, `CommandMap`) are gone.

### Composer

PHP 8.4 or later, with `mbstring`. Nothing else.

```bash
composer require cipherox/phpcli:^0.5
```

A project that added the Ironclad PHP repository for 0.4 can remove it, and `icphp/framework` too unless it uses it itself.

### Output moved to STDERR

STDOUT now holds only what a command produces, so a pipe or a file gets just that.

| Written by | 0.3 | 0.5 |
|---|---|---|
| `line()`, `write()`, `table()` | STDOUT | STDOUT; STDERR with `--json` or `--output=kv` |
| `success()`, `warning()`, `muted()` | STDOUT | STDERR, hidden by `-s` |
| prompts and choice lists | STDOUT | STDERR |
| `error()` | STDERR | STDERR |

In tests, assertions on prompts or on `success()`, `warning()` and `muted()` messages move from `$terminal->output()` to `$terminal->errorOutput()`. A command whose `success()` line is its real output should print it with `line()`.

### Global flags

These words are now read by the application, before or after the command name, and no longer reach the command:

- `-s`, `--silent`
- `--json`, `--output=…`
- `-n`, `--no-interaction`

A command that took `--json` or `--silent` itself now gets the global behaviour instead. Words after `--` are passed through as before.

An argument can no longer be named `help`, `silent`, `json`, `output` or `no-interaction`; `Application::add()` throws `InvalidDefinition` for it.

### Rules are objects

| 0.3 | 0.5 |
|---|---|
| `Rule::integer(1, 10)` returned a `Closure` | returns a `Rule`; the call is the same |
| `->withRule(fn (string $v): ?string => …)` | `->withRule(new MyRule())`, a class that extends `Rule` |
| `$console->ask($q, $default, fn (string $v): ?string => …)` | `$console->ask($q, $default, new MyRule())` |
| `$argument->check($value): ?string` | `$argument->validate($value): ValueResult` |

```php
final class WritableRule extends Rule
{
    public function check(string $value): RuleResult
    {
        if (is_writable($value)) {
            return RuleResult::ok($value);
        }

        return RuleResult::err(RuleViolation::custom($value, 'not writable'));
    }
}
```

`validate()` returns a `ValueResult`: `isOk()`, then `->value`, or `->violation` with the argument and the reason.

### Tables

| 0.3 | 0.5 |
|---|---|
| `$console->table([['name' => 'web', 'state' => 'up']])` | `$console->table(Table::of('name', 'state')->row('web', 'up'))` |
| `Table::render($rows)` | `Table::of(...)->row(...)->render()` |

### Exceptions

| 0.3 | 0.5 |
|---|---|
| `new UsageException('message')` | unchanged; it now extends `PhpCliException` |
| a missing argument in a script: `UsageException` | `MissingArgumentException`, a `UsageException`; `$arguments` lists every missing one |
| an invalid value in a script: `UsageException` | `InvalidValueException`, a `UsageException` |
| a prompt in a non-interactive run: `UsageException` | `NotInteractiveException`, a `UsageException` |
| Esc or closed input: `CancelledException` | the same, with `->reason` (`CancelReason::Escape` or `InputClosed`) |
| a terminal failure: `RuntimeException` | `TerminalException` |
| a mistake in a declaration: `LogicException` | `InvalidDefinition`, a `LogicException` |
| `UnknownCommandException` | gone; an unknown command is exit code 2 with a suggestion |

A `catch (UsageException)` still catches every usage error.

Several missing arguments are now named in one message: `Missing name=<value>, target=<value>.`

### Exit codes

`Application::EXIT_SUCCESS`, `EXIT_FAILURE`, `EXIT_USAGE` and `EXIT_CANCELLED` still work and are deprecated. The `ExitCode` enum replaces them: `ExitCode::Usage->value`.

### Unchanged

- `Application::run(array_slice($argv, 1))`, `add()`, `discover()`, `commands()`
- `Argument::text()`, `choice($name, [...])`, `confirm()`, `withDefault()`, `atPosition()`, `onlyWhen()`
- `Input::value()`, `flag()`, `option()`, `options()`, `positional()`, `positionals()`, `undeclaredOptions()`
- `Console::line()`, `write()`, `confirm()`, `choose($q, [...], $default)`, `ask()` without a rule, `isInteractive()`
- `new ScriptedTerminal($lines, $keys, $interactive, $ansi)`, `nonInteractive()`, `output()`, `errorOutput()`, `hasUnreadInput()`

### New, optional

- `$input->string()`, `int()` and `bool()` read declared arguments typed; `value()` and `flag()` are their old names.
- `run()` may return a `Result`, printed as text, JSON or kv lines ([results](results.md)).
- `$console->progress()` shows work in steps for the run.
- `ScriptedTerminal::interactive(...$lines)`, `->withKeys()`, `->withAnsi()` script a terminal step by step.
