# Results, scripts and progress

A command can return what it found instead of printing it. The application then prints it in the format the caller asked for: text for a person, JSON or `key=value` lines for a script.

## Returning a result

A result is a class that implements `Result`, usually a final readonly class with public properties:

```php
use Cipherox\PhpCli\Result;

final readonly class WordCount implements Result
{
    public function __construct(
        public string $folder,
        public int $files,
        public int $words,
    ) {
    }
}
```

`run()` returns it, and the exit code is 0:

```php
public function run(Input $input, Console $console): WordCount
{
    $folder = $input->string('folder');

    // ... count the words ...

    return new WordCount($folder, $files, $words);
}
```

`$console->result($result)` prints one from anywhere in `run()`, the same way.

## The formats

```text
$ tool count-words notes
folder  notes
files   2
words   40

$ tool count-words notes --json
{
    "folder": "notes",
    "files": 2,
    "words": 40
}

$ tool count-words notes --output=kv
folder=notes
files=2
words=40
```

| Format | How the result is written |
|---|---|
| text | its `__toString()` when it is `Stringable`; otherwise one aligned `key value` line per property |
| `--json` | pretty-printed JSON |
| `--output=kv` | one `key=value` line per value; nested keys are joined with dots (`hosts.0=a.example`) |

The values come from `jsonSerialize()` when the result implements `JsonSerializable`, otherwise from its public properties. Nested arrays and objects are followed. A backed enum is written as its value, any other enum as its name, a date in ATOM format, `true`/`false` as `true`/`false` in kv and `yes`/`no` in text, `null` as an empty kv value. A kv value that holds a newline is written JSON-encoded, so each line stays one value. A value of any other type, such as a resource, throws `InvalidDefinition`.

A `Table` is a result too: text is the aligned table, JSON is a list of objects keyed by column.

## For scripts

- **STDOUT holds only the result.** Prompts, messages and progress go to STDERR. With `--json` or `--output=kv`, `line()`, `write()` and `table()` go to STDERR too, so STDOUT always parses.
- **`-n`, `--no-interaction`:** nothing is asked. Every missing required argument is named in one error, such as `Missing name=<value>, target=<value>.`, and the exit code is 2.
- **`-s`, `--silent`:** messages and progress are hidden; the result and errors are still printed. A silent run never asks.
- **Exit codes:** 0 done, 1 failed, 2 wrong usage, 130 cancelled.

## Progress

Long work in steps reports how far it is with `$console->progress()`:

```php
$words = $console->progress(count($files), function (Progress $progress) use ($files): int {
    $words = 0;

    foreach ($files as $file) {
        $words += str_word_count(file_get_contents($file));
        $progress->advance(label: basename($file));
    }

    return $words;
});
```

The console draws it for the run, always on STDERR:

| Run | Shows |
|---|---|
| a terminal with colors | one bar, redrawn in place |
| a pipe, a file or CI | a line at each tenth of the work |
| `-s` | nothing |

`progress()` returns what the closure returns. `advance()` takes the number of steps (default 1) and a label; it stops at the total and throws `InvalidDefinition` for a negative step.
