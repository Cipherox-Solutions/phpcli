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
| `table($rows)` | rows as a table; the keys of the first row are the header |

```php
$console->table([
    ['name' => 'web', 'state' => 'running'],
    ['name' => 'db', 'state' => 'stopped'],
]);
```

## Prompts

```php
$name = $console->ask('Project name', 'shop', Rule::pattern('/^[a-z-]+$/', 'lower case and dashes'));
$sure = $console->confirm('Delete the old build?', false);
$region = $console->choose('Region', ['eu' => 'Frankfurt', 'us' => 'Virginia'], 'eu');
```

- `ask` repeats until the answer passes the check, and an empty answer takes the default.
- `choose` uses the arrow keys and Enter where the terminal allows it, and a numbered list otherwise.
- Esc, or input that closes, cancels the run with exit code 130.
- A prompt in a non-interactive run throws a usage error rather than waiting for input that never comes. `$console->isInteractive()` tells you which kind of run it is.

## Colors

Colors follow the terminal: on when output is a terminal that supports them, off in a pipe or a file. Set [`NO_COLOR`](https://no-color.org/) to turn them off everywhere. On Windows, phpcli turns on the console's escape-code support itself.

## Exit codes

| Code | When |
|---|---|
| 0 | `run()` returned 0 |
| 1 | an exception escaped `run()`: its message and location are printed; `PHPCLI_DEBUG=1` adds the trace |
| 2 | wrong usage: unknown command, missing or invalid argument, or a `UsageException` from the command |
| 130 | the user pressed Esc, or the input closed, at a prompt |

Anything else is what `run()` returned. The constants are on `Application`: `EXIT_SUCCESS`, `EXIT_FAILURE`, `EXIT_USAGE`, `EXIT_CANCELLED`.

Throw `UsageException` from `run()` when a call is wrong in a way the declared arguments cannot express, such as two options that cannot be used together. The user gets the message, and the exit code is 2.
