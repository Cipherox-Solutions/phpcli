# Talking to the user

Inside `run()`, `$console` writes output and asks questions that are not declared arguments.

## Output

| Method | Writes |
|---|---|
| `line($text)` | a line |
| `write($text)` | text without a newline |
| `success($text)` | a line in green |
| `warning($text)` | a line in yellow |
| `muted($text)` | a dimmed line |
| `error($text)` | a red line, to STDERR |
| `table($table)` | a `Table`, aligned in columns |

```php
$console->table(
    Table::of('name', 'state')
        ->row('web', 'running')
        ->row('db', 'stopped'),
);
```

A `Table` is immutable: `row()` returns a new table. A cell is text, a number, a bool (`yes`/`no`) or `null` (empty); a row with the wrong number of cells throws. `withoutHeader()` drops the header line.

## Prompts

```php
$name = $console->ask('Project name', 'shop', Rule::pattern('/^[a-z-]+$/', 'lower case and dashes'));
$sure = $console->confirm('Delete the old build?', false);
$region = $console->choose('Region', new ChoiceList(new Choice('eu', 'Frankfurt'), new Choice('us', 'Virginia')), 'eu');
```

- `ask` repeats until the answer passes the `Rule`, and an empty answer takes the default.
- `choose` uses the arrow keys and Enter where the terminal allows it, and a numbered list otherwise.
- Esc, or input that closes, throws `CancelledException`; its `reason` is `CancelReason::Escape` or `CancelReason::InputClosed`. Let it escape `run()` and the exit code is 130.
- A prompt in a non-interactive run throws `NotInteractiveException`, a usage error, rather than waiting for input that never comes. `$console->isInteractive()` tells you which kind of run it is.

## Colors

Colors follow the terminal: on when output is a terminal that supports them, off in a pipe or a file. Set [`NO_COLOR`](https://no-color.org/) to turn them off everywhere. On Windows, phpcli turns on the console's escape-code support itself.

## Exit codes

| Code | When |
|---|---|
| 0 | `run()` returned 0 |
| 1 | an exception escaped `run()`: its message and location are printed; `PHPCLI_DEBUG=1` adds the trace |
| 2 | wrong usage: unknown command, missing or invalid argument, or a `UsageException` from the command |
| 130 | the user pressed Esc, or the input closed, at a prompt |

Anything else is what `run()` returned. The codes are the `ExitCode` enum: `ExitCode::Success->value`, `Failure`, `Usage`, `Cancelled`.

## Errors

Throw `UsageException` from `run()` when a call is wrong in a way the declared arguments cannot express, such as two options that cannot be used together. The user gets the message, and the exit code is 2.

Every exception phpcli throws for a run that went wrong extends `PhpCliException`, and the ones a method can throw are declared on it with `#[Throws]`:

| Exception | When |
|---|---|
| `UsageException` | a wrong call; the base of the three below |
| `MissingArgumentException` | a required argument is missing in a script; `$argument` says which |
| `InvalidValueException` | a given value fails its checks in a script; `$argument` and `$violation` |
| `NotInteractiveException` | a prompt in a non-interactive run; `$question` |
| `CancelledException` | Esc or closed input at a prompt; `$reason` |
| `TerminalException` | the terminal could not be read, such as `stty` failing |

A mistake in the code itself, such as a default that fails its own rules, a duplicate command name or a table row with the wrong number of cells, throws `InvalidDefinition`, a `LogicException`.
