# Testing a command

`ScriptedTerminal` stands in for the console: it feeds scripted input and collects the output, so a command's prompts are tested without a terminal.

```php
use Cipherox\PhpCli\Application;
use Cipherox\PhpCli\Testing\ScriptedTerminal;

$terminal = new ScriptedTerminal(['staging']);           // lines typed, in order
$application = (new Application('tool', '', $terminal))->add(new DeployCommand());

$this->assertSame(0, $application->run(['deploy']));
$this->assertStringContainsString('Deploying to staging', $terminal->output());
```

## What it can script

| Constructor argument | Meaning |
|---|---|
| `$lines` | lines returned to prompts, in order; `null` means the input closed |
| `$keys` | key presses for choice lists, such as `new KeyPress(Key::Down)`; a non-empty list turns key support on |
| `$interactive` | `false` behaves like a script: nothing is asked |
| `$ansi` | whether colors and redrawn choice lists are on |

`ScriptedTerminal::nonInteractive()` is a script run with no input, for testing the exit code 2 paths.

## What it collects

- `$terminal->output()`: everything written to STDOUT
- `$terminal->errorOutput()`: everything written to STDERR
- `$terminal->hasUnreadInput()`: whether scripted lines or keys were left over, which usually means a prompt you expected was not asked

Reading more input than was scripted fails the test instead of hanging.

## Picking from a list

```php
use Cipherox\PhpCli\Terminal\{Key, KeyPress};

$terminal = new ScriptedTerminal([], [new KeyPress(Key::Down), new KeyPress(Key::Enter)]);
```

Key presses go in the second argument: `Key::Up`, `Key::Down`, `Key::Enter`, `Key::Escape`, and `KeyPress::character('y')` for a typed character.

## The menu

To test the menu, run the application with no arguments and script the answers in order: the command first, then each argument it asks.
