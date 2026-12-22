# Testing a command

`ScriptedTerminal` stands in for the console: it feeds scripted input and collects the output, so a command's prompts are tested without a terminal.

```php
use Cipherox\PhpCli\Application;
use Cipherox\PhpCli\ExitCode;
use Cipherox\PhpCli\Testing\ScriptedTerminal;

$terminal = ScriptedTerminal::interactive('staging');     // lines typed, in order
$application = (new Application('tool', '', $terminal))->add(new DeployCommand());

$this->assertSame(ExitCode::Success->value, $application->run('deploy'));
$this->assertStringContainsString('Deploying to staging', $terminal->output());
```

## What it can script

| Call | Meaning |
|---|---|
| `ScriptedTerminal::interactive(...$lines)` | lines returned to prompts, in order; `null` means the input closed |
| `->withKeys(...$keys)` | key presses for choice lists, such as `new KeyPress(Key::Down)`; keys turn key support on |
| `->withAnsi()` | colors and redrawn choice lists on |
| `ScriptedTerminal::nonInteractive()` | behaves like a script: nothing is asked |

Each `with…` call returns a new terminal.

Use `nonInteractive()` to test the exit code 2 paths.

## What it collects

- `$terminal->output()`: everything written to STDOUT
- `$terminal->errorOutput()`: everything written to STDERR
- `$terminal->hasUnreadInput()`: whether scripted lines or keys were left over, which usually means a prompt you expected was not asked

Reading more input than was scripted fails the test instead of hanging.

## Picking from a list

```php
use Cipherox\PhpCli\Terminal\{Key, KeyPress};

$terminal = ScriptedTerminal::interactive()->withKeys(new KeyPress(Key::Down), new KeyPress(Key::Enter))->withAnsi();
```

Key presses go to `withKeys()`, and an arrow-key list needs `withAnsi()` too: `Key::Up`, `Key::Down`, `Key::Enter`, `Key::Escape`, and `KeyPress::character('y')` for a typed character.

## The menu

To test the menu, run the application with no arguments and script the answers in order: the command first, then each argument it asks.
