# Arguments and rules

Declare arguments in `arguments()`. Each one is parsed, checked, asked for when missing, and listed in the help.

## The three kinds

```php
Argument::text('name', 'description');

Argument::choice('scope', ['user', 'machine']);

Argument::choice('target', [
    'staging' => 'test server',
    'prod' => 'live',
]);

Argument::confirm('force')
    ->withDefault(false);           // stored as y or n
```

`arguments()` returns a list of them. The application checks the list when the command is added: only `Argument` objects, no name twice, and no name taken by a global flag (`help`, `silent`, `json`, `output`, `no-interaction`).

| Kind | Asked as | Accepts |
|---|---|---|
| `text` | a prompt | any text that passes its rules |
| `choice` | a list, picked with the arrow keys | one of its values |
| `confirm` | `[Y/n]` or `[y/N]` | `y`, `yes`, `true`, `1` or `n`, `no`, `false`, `0`; `--name` means yes |

## Defaults

`->withDefault('2')` for text and choice, `->withDefault(true)` for confirm. An argument with a default is never required: a script gets the default, and the menu offers it prefilled.

A default that fails its own rules is a mistake in the code and throws when the argument is declared.

## Rules

```php
Argument::text('port')
    ->withRule(Rule::integer(1, 65535));

Argument::text('slug')
    ->withRule(Rule::pattern('/^[a-z-]+$/', 'lower case and dashes'));

Argument::text('dir')
    ->withRule(new WritableRule());
```

Ready-made rules:

| Rule | Passes when |
|---|---|
| `Rule::pattern($regex, $message)` | the value matches; `$message` says what is expected |
| `Rule::integer($min, $max)` | a whole number, within the bounds that are given |
| `Rule::email()` | an email address |
| `Rule::url()` | a URL |
| `Rule::existingDirectory()` | a folder that exists |
| `Rule::existingFile()` | a file that exists |

A rule of your own extends `Rule` and returns a `RuleResult`: the value when it is fine, or a `RuleViolation` that says what is wrong.

```php
use Cipherox\PhpCli\Rule;
use Cipherox\PhpCli\RuleResult;
use Cipherox\PhpCli\RuleViolation;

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

`Argument::validate($value)` runs an argument's own checks (not empty, one of the choices, y or n, then its rules) and returns a `ValueResult`: `isOk()`, then `->value`, or `->violation` naming the argument and the reason. The application turns a violation into the message the user sees.

## Positions

`->atPosition(0)` reads the value from a word instead of `name=value`, and both work. With `Argument::choice('action', ['list', 'plan'])->atPosition(0)`, `tool win plan` and `tool win action=plan` are the same call, and the menu offers the actions as a list.

## Arguments that apply only sometimes

`->onlyWhen('action', 'set', 'unset')` makes an argument apply only to some values of an earlier one.

```php
public function arguments(): array
{
    return [
        Argument::choice('action', ['list', 'set', 'unset'])
            ->atPosition(0),

        Argument::text('name')
            ->atPosition(1)
            ->onlyWhen('action', 'set', 'unset'),

        Argument::choice('scope', ['user', 'machine'])
            ->withDefault('user')
            ->onlyWhen('action', 'set', 'unset'),

        Argument::confirm('secret')
            ->withDefault(false)
            ->onlyWhen('action', 'set'),
    ];
}
```

From the menu, `list` asks nothing more, `unset` asks for the name and the scope, and `set` asks for all three. On the command line, an argument that does not apply is never asked: missing means its default, or `''` without one. A value that is given is still checked.

The argument it depends on must be declared before it. Otherwise the run stops with an `InvalidDefinition` error: `Argument 'X' depends on 'Y', which must be declared before it.`

## In the help

Each argument is listed with its usage label, description, choices and default. One declared with `onlyWhen` says which values it applies to, for example "only for action set".
