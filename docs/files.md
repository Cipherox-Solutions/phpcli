# Files, schemas and calls from PHP

A command's `arguments()` already say what it takes. From them phpcli gives two more ways to run it besides the command line: a YAML or JSON file of steps, and `Application::call()` from PHP. All three go through the same checks, so a value that the command line refuses is refused in a file and in a call too.

## Run a file of steps

```yaml
# deploy.yaml
$schema: ./tool.schema.json   # optional: lets an editor complete and check the file

defaults:                     # optional: values for every step whose command declares the argument
  label: nightly

steps:
  - command: deploy
    with:                     # the command's declared arguments
      target: staging
      replicas: 3
      force: true
  - command: env
    with:
      action: set
      scope: user
    options:                  # name=value options the command reads with undeclaredOptions()
      JAVA_HOME: C:\jdk
  - command: env
    with:
      action: unset
    words:                    # extra words after the declared positions, as positional(1) and on
      - JAVA_HOME
```

```text
$ tool run deploy.yaml                 checks every step, then runs them in order
$ tool run deploy.yaml --json          one JSON document: {"steps": [{"step", "command", "exit", "result"}]}
$ tool run deploy.yaml --output=kv     the same as steps.0.result.name=... lines
$ tool run deploy.yaml --ask           may ask for missing values, on an interactive terminal
```

- The whole file is checked before the first step runs: its shape, the command names, every value and every missing required argument. All problems are reported together, each with its path, and the run exits 2:

  ```text
  steps[0].with.replicas: replicas: must be at most 10
  steps[1].command: unknown command 'depoly'; did you mean 'deploy'?
  ```

- A default that no step's command declares is a problem too: `defaults.colour: no step's command declares this argument`.

- A file run never asks, unless `--ask` is given and the terminal is interactive.
- Steps run in order. A step that returns a nonzero exit code stops the run, and the tool exits with that code. A step that returns a `Result` counts as exit 0.
- In text mode each step prints as it runs, with a `[1/3] deploy` line on STDERR. With `--json` or `--output=kv`, STDOUT holds one document for the whole run. A command that prints a result itself with `Console::result()` adds its own document; return the result from `run()` instead.
- `-s` and `-n` work as for one command.
- `.yaml`, `.yml` and `.json` are read. Any other extension is refused.

### Values

- `true` and `false` fill yes/no (confirm) arguments. `y`, `yes`, `n` and `no` work too.
- Whole numbers become text, as typed on the command line: `replicas: 3` is `"3"`.
- Every other plain value stays text. `yes`, `no`, `on`, `off`, `007` and `1.5` are read as the text you see, not as booleans or numbers.
- `true` or `false` for a text argument, `null`, a decimal number, a list or a map is a problem at its path. Quote a value to keep it text: `label: "true"`.

### The YAML phpcli reads

phpcli has no dependencies, so it reads YAML with a small reader of its own. It reads block maps and lists, plain, `'single'` and `"double"` quoted values, comments and blank lines, and one optional `---` at the top. It refuses the rest with the line number, so a file is never misread:

- flow collections `[a, b]` and `{a: 1}`
- anchors `&a`, aliases `*a` and tags `!!str`
- multi-line values `|` and `>`
- tabs for indentation, and a second document
- a plain value holding `: ` (quote it)

`"double"` quoted values use JSON escapes (`"\u00e9"`, `"C:\\jdk"`). Write anything else as JSON instead: `tool run deploy.json` reads the same shape.

## Save a run as a file

`--save=file.yaml` (or `.json`) writes the values a run used as a file that `tool run` reads back to the same values. It is written after every value is resolved and before the command runs, so the answers given at the prompts are saved:

```text
$ tool deploy --save=deploy.yaml       asks for target, writes deploy.yaml, deploys
$ tool run deploy.yaml                 the same deploy, nothing asked
```

```yaml
steps:
  - command: deploy
    with:
      target: prod
      replicas: 1
      force: false
```

- Every argument that applies is written, defaults included. Undeclared `name=value` options go under `options:`, extra words under `words:`.
- An existing file is replaced.
- `--save` goes with a command; with `run`, `schema`, `help` or nothing else it is a usage error.

## The schema

`tool schema` prints the JSON Schema (draft 2020-12) of a file of steps for this tool. `tool schema deploy` prints the schema of one command's values, with its required arguments.

```text
$ tool schema > tool.schema.json
```

Point an editor at it with `$schema: ./tool.schema.json` at the top of the file, or with the editor's YAML schema settings. It knows each command's arguments, their types, choices, defaults and descriptions, and the limits of `Rule::integer()` and `Rule::pattern()`.

The schema is for editors. phpcli does not check files against it: it checks them with the same code that checks the command line.

A custom rule can describe itself by overriding `schema()`:

```php
final class EvenRule extends Rule
{
    public function schema(): array
    {
        return ['type' => 'integer', 'multipleOf' => 2];
    }

    public function check(string $value): RuleResult { /* ... */ }
}
```

## Call a command from PHP

```php
$result = $app->call('deploy', ['target' => 'staging', 'replicas' => 3, 'force' => true]);

$app->call('env', with: ['action' => 'set'], options: ['JAVA_HOME' => 'C:\jdk']);
$app->call('env', with: ['action' => 'unset'], words: ['JAVA_HOME']);
```

- Returns what the command's `run()` returns: an exit code or a `Result`. Nothing is printed for a `Result`; the caller has it.
- Never asks. A missing value without a default is a problem, as with `-n`.
- Throws `UnknownCommandException` (with `$suggestion`) or `InvalidInputException`, whose `$problems` list every `InputProblem` with its `path` (`with.replicas`), `kind` and details. Both extend `UsageException`.
- The command writes to the tool's terminal, or to the `Console` passed as the fifth argument.

## Built-in names

`help`, `run` and `schema` are built-in commands, and `save` is a global flag, so a tool cannot declare a command or argument with those names.
