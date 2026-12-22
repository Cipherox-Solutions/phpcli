# The command line

```text
tool <command> [words] [name=value] [--flag] [-- words]
```

| Written | Read with |
|---|---|
| `staging` (a word) | `$input->positional(0)`, `$input->positionals()`, or `$input->value()` for an argument declared `atPosition(0)` |
| `region=eu` or `--region=eu` | `$input->option('region')`, or `$input->value('region')` when declared |
| `--force` | the same as `force=y`; `$input->flag('force')` when declared as `Argument::confirm` |
| `-- a=b` | everything after `--` is a word |

Options that are not declared arguments are kept: `$input->undeclaredOptions()` gives them all as a `StringMap`, for commands that take free `NAME=VALUE` pairs.

## How a declared argument gets its value

1. **Given on the command line:** it must be valid. When it is not, an interactive run asks again; a script gets exit code 2.
2. **Missing, with a default:** the default. From the menu, every argument that applies is asked, with its default prefilled.
3. **Missing, required:** asked when interactive, otherwise exit code 2.
4. **Declared with `onlyWhen`, and the earlier argument holds another value:** never asked. Missing means its default, or `''` without one. A value that is given is still checked.

Arguments are resolved in the order `arguments()` lists them, so a later argument can depend on an earlier one.

## Interactive or not

A run is interactive when both input and output are a terminal. Then missing arguments are asked: text with a prompt, yes/no as `[Y/n]`, and a choice as a list picked with the arrow keys, or by number where the terminal has no key support.

Anything else, such as a pipe, a CI job or `< /dev/null`, is a script: nothing is asked and a missing value is an error with exit code 2.

## Reading values in run()

| Method | Returns |
|---|---|
| `$input->value('name')` | the resolved value of a declared argument, as a string; an undeclared name throws `InvalidDefinition` |
| `$input->flag('name')` | a declared yes/no argument as a `bool` |
| `$input->option('name')` | any `name=value` as given, or `null` |
| `$input->options()` | every option as given, as a `StringMap` |
| `$input->undeclaredOptions()` | the options that are not declared arguments, as a `StringMap` |
| `$input->positional(0)` | a word by position, or `null` |
| `$input->positionals()` | every word, as a `StringList` |
