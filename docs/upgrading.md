# Upgrading from 0.3 to 0.4

0.4 rebuilds phpcli on Ironclad PHP's typed core: arrays in the public API became typed lists, maps and objects, closures became classes, and every failure has its own exception. The behaviour on the command line is the same: the same prompts, messages and exit codes.

## Composer

PHP 8.4 or later. Add the Ironclad PHP repository next to phpcli's, and require both:

```bash
composer config repositories.icphp vcs https://github.com/Cipherox-Solutions/icphp-public
composer require icphp/framework:^0.2 cipherox/phpcli:^0.4
```

Without a GitHub token, Composer may hit GitHub's API limit on these repositories; [Getting started](getting-started.md#install) shows the `no-api` form that clones with git instead.

## The entry point

| 0.3 | 0.4 |
|---|---|
| `$application->run(array_slice($argv, 1))` | `$application->run(...array_slice($argv, 1))` |
| `$application->run(['deploy', 'target=prod'])` | `$application->run('deploy', 'target=prod')` |
| `$application->commands()` returns `array<string, Command>` | returns a `CommandMap`; `->get($name)`, `->keys()`, `->toArray()` |

## Exit codes

| 0.3 | 0.4 |
|---|---|
| `Application::EXIT_SUCCESS` | `ExitCode::Success->value` |
| `Application::EXIT_FAILURE` | `ExitCode::Failure->value` |
| `Application::EXIT_USAGE` | `ExitCode::Usage->value` |
| `Application::EXIT_CANCELLED` | `ExitCode::Cancelled->value` |

`run()` still returns an `int`.

## Declaring a command

```php
// 0.3
public function arguments(): array
{
    return [
        Argument::choice('action', ['list', 'set'])->atPosition(0),
        Argument::choice('scope', ['user' => 'this user', 'machine' => 'every user'])->withDefault('user'),
    ];
}

public function usage(): array
{
    return ['set NAME=VALUE' => 'set a variable'];
}

// 0.4
public function arguments(): ArgumentList
{
    return new ArgumentList(
        Argument::choice('action', Choice::list('list', 'set'))->atPosition(0),
        Argument::choice('scope', new ChoiceList(new Choice('user', 'this user'), new Choice('machine', 'every user')))
            ->withDefault('user'),
    );
}

public function usage(): UsageList
{
    return new UsageList(new Usage('set NAME=VALUE', 'set a variable'));
}
```

- `Choice::list('a', 'b')` is a `ChoiceList` of choices without descriptions; `new Choice($value, $description)` adds one.
- `withDefault`, `atPosition` and `onlyWhen` are unchanged.
- A command that uses `#[\Override]` keeps it; the method names did not change.

## Rules

| 0.3 | 0.4 |
|---|---|
| `Rule::integer(1, 10)` returned a `Closure` | returns a `Rule`; the call is the same |
| `->withRule(fn (string $v): ?string => …)` | `->withRule(new MyRule())`, a class that extends `Rule` |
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

## Input

| 0.3 | 0.4 |
|---|---|
| `$input->undeclaredOptions()` returned `array<string, string>` | returns a `StringMap`: `->isEmpty()`, `->get()`, `->keys()`, `foreach`, or `->toArray()` |
| `$input->options()` returned an array | returns a `StringMap` |
| `$input->positionals()` returned a list | returns a `StringList` |
| `$input->value('undeclared')` threw `LogicException` | throws `InvalidDefinition`, still a `LogicException` |

`value()`, `flag()`, `option()` and `positional()` are unchanged.

A check such as `$variables === []` on `undeclaredOptions()` is now always false; use `->isEmpty()`. A map built from an array literal goes through `StringMap::fromIterable([...])`.

## Console

| 0.3 | 0.4 |
|---|---|
| `$console->table([['name' => 'web', 'state' => 'up']])` | `$console->table(Table::of('name', 'state')->row('web', 'up'))` |
| `$console->ask($q, $default, fn (string $v): ?string => …)` | `$console->ask($q, $default, new MyRule())` |
| `$console->choose($q, ['eu' => 'Frankfurt'], 'eu')` | `$console->choose($q, new ChoiceList(new Choice('eu', 'Frankfurt')), 'eu')` |

`line`, `write`, `success`, `warning`, `muted`, `error`, `confirm`, `ask` without a rule and `isInteractive` are unchanged.

## Exceptions

| 0.3 | 0.4 |
|---|---|
| `new UsageException('message')` | unchanged; it now extends `PhpCliException` |
| a missing argument in a script: `UsageException` | `MissingArgumentException`, a `UsageException` |
| an invalid value in a script: `UsageException` | `InvalidValueException`, a `UsageException` |
| a prompt in a non-interactive run: `UsageException` | `NotInteractiveException`, a `UsageException` |
| Esc or closed input: `CancelledException` | the same, with `->reason` (`CancelReason::Escape` or `InputClosed`) |
| a terminal failure: `RuntimeException` | `TerminalException` |
| a mistake in a declaration: `LogicException` | `InvalidDefinition`, a `LogicException` |
| `UnknownCommandException` | gone; an unknown command is exit code 2 with a suggestion |

A `catch (UsageException)` still catches every usage error.

## Testing

| 0.3 | 0.4 |
|---|---|
| `new ScriptedTerminal(['a', 'b'])` | `ScriptedTerminal::interactive('a', 'b')` |
| `new ScriptedTerminal(['a', null])` | `ScriptedTerminal::interactive('a', null)` |
| `new ScriptedTerminal([], [new KeyPress(Key::Down)])` | `ScriptedTerminal::interactive()->withKeys(new KeyPress(Key::Down))` |
| `new ScriptedTerminal([], [], true, true)` | `ScriptedTerminal::interactive()->withAnsi()` |
| `ScriptedTerminal::nonInteractive()` | unchanged |

`output()`, `errorOutput()` and `hasUnreadInput()` are unchanged. Reading past the script throws a `LogicException`, as before.

A list of lines held in a variable is spread: `ScriptedTerminal::interactive(...$lines)`.
