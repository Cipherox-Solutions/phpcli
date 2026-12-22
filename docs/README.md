# phpcli documentation

phpcli is a small PHP framework for command-line tools, strictly typed, with no dependencies. One class per command; declared arguments are asked for when missing; the menu and the help come for free.

## Start here

- [Getting started](getting-started.md): install, a tool in two files, what a user sees
- [The command line](command-line.md): words, `name=value`, flags, and how an argument gets its value
- [Arguments and rules](arguments.md): text, choice and yes/no arguments, defaults, rules, positions and `onlyWhen`
- [Talking to the user](console.md): output, prompts, colors and exit codes
- [Results, scripts and progress](results.md): returning a result, `--json`, `--output=kv`, `-s`, `-n`, progress
- [Files, schemas and calls from PHP](files.md): `tool run steps.yaml`, `--save`, `tool schema`, `$app->call()`
- [Testing a command](testing.md): `ScriptedTerminal`, scripted lines and key presses

## Upgrading

- [From 0.3 or 0.5 to 0.6](upgrading.md): every changed call, old and new
