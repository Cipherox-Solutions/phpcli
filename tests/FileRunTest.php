<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Tests;

use Cipherox\PhpCli\Application;
use Cipherox\PhpCli\ExitCode;
use Cipherox\PhpCli\Testing\ScriptedTerminal;
use Cipherox\PhpCli\Tests\Fixtures\DeployCommand;
use Cipherox\PhpCli\Tests\Fixtures\EnvCommand;
use PHPUnit\Framework\TestCase;

final class FileRunTest extends TestCase
{
    private string $folder = '';

    protected function setUp(): void
    {
        $this->folder = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'phpcli-' . bin2hex(random_bytes(4));
        mkdir($this->folder);
    }

    protected function tearDown(): void
    {
        $files = glob($this->folder . DIRECTORY_SEPARATOR . '*');
        foreach ($files === false ? [] : $files as $file) {
            unlink($file);
        }
        rmdir($this->folder);
    }

    public function testRunsEachStepWithDefaults(): void
    {
        $deploy = new DeployCommand();
        $env = new EnvCommand();
        $terminal = ScriptedTerminal::nonInteractive();
        $file = $this->file('steps.yaml', <<<'YAML'
            defaults:
              replicas: 3
            steps:
              - command: deploy
                with:
                  target: staging
                  force: true
              - command: deploy
                with:
                  target: prod
                  replicas: 2
                  label: 007
              - command: env
                with:
                  action: set
                  scope: machine
                options:
                  JAVA_HOME: C:\jdk
              - command: env
                with:
                  action: unset
                words:
                  - JAVA_HOME
            YAML);

        self::assertSame(0, $this->app($terminal, $deploy, $env)->run(['run', $file]));
        self::assertSame([
            ['target' => 'staging', 'replicas' => '3', 'force' => 'y', 'label' => 'none'],
            ['target' => 'prod', 'replicas' => '2', 'force' => 'n', 'label' => '007'],
        ], $deploy->runs());
        self::assertSame([
            ['action' => 'set', 'scope' => 'machine', 'options' => ['JAVA_HOME' => 'C:\\jdk'], 'words' => ['set']],
            ['action' => 'unset', 'scope' => 'user', 'options' => [], 'words' => ['unset', 'JAVA_HOME']],
        ], $env->runs());
        self::assertStringContainsString('[1/4] deploy', $terminal->errorOutput());
    }

    public function testChecksEveryStepBeforeAnyRuns(): void
    {
        $deploy = new DeployCommand();
        $terminal = ScriptedTerminal::nonInteractive();
        $file = $this->file('steps.yaml', <<<'YAML'
            defaults:
              colour: red
            steps:
              - command: deploy
                with:
                  target: staging
              - command: deploy
                with:
                  target: qa
                  replicas: 11
                  force: maybe
                  extra: 1
              - command: depoly
              - command: deploy
                with:
                  label: true
              - command: deploy
                run: now
            YAML);

        self::assertSame(ExitCode::Usage->value, $this->app($terminal, $deploy)->run(['run', $file]));
        self::assertSame([], $deploy->runs());
        $errors = $terminal->errorOutput();
        foreach ([
            'steps[1].with.extra: deploy has no argument by this name',
            'steps[1].with.target: target must be one of: staging, prod',
            'steps[1].with.replicas: replicas: must be at most 10',
            'steps[1].with.force: force must be y or n',
            "steps[2].command: unknown command 'depoly'; did you mean 'deploy'?",
            'steps[3].with.label: must be text, not true/false: quote it',
            'steps[4].run: unknown key; use: command, with, options, words',
        ] as $line) {
            self::assertStringContainsString($line, $errors);
        }
    }

    public function testReportsMissingValuesAndUnusedDefaults(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();
        $file = $this->file('a.yaml', "steps:\n  - command: deploy\n");
        self::assertSame(2, $this->app($terminal, new DeployCommand())->run(['run', $file]));
        self::assertStringContainsString('steps[0].with.target: is required', $terminal->errorOutput());

        $terminal = ScriptedTerminal::nonInteractive();
        $file = $this->file('b.yaml', "defaults:\n  colour: red\nsteps:\n  - command: deploy\n    with:\n      target: prod\n");
        self::assertSame(2, $this->app($terminal, new DeployCommand())->run(['run', $file]));
        self::assertStringContainsString("defaults.colour: no step's command declares this argument", $terminal->errorOutput());
    }

    public function testYamlErrorsNameTheLine(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();
        $file = $this->file('a.yaml', "steps:\n  - command: deploy\n    with: {target: prod}\n");

        self::assertSame(2, $this->app($terminal, new DeployCommand())->run(['run', $file]));
        self::assertStringContainsString('line 3:', $terminal->errorOutput());
    }

    public function testFileProblems(): void
    {
        $cases = [
            [$this->folder . '/missing.yaml', 'missing.yaml: cannot be read'],
            [$this->file('a.txt', 'x'), 'a.txt: use a .yaml, .yml or .json file'],
            [$this->file('b.json', '{"steps": [}'), 'b.json: '],
            [$this->file('c.json', '{"steps": []}'), 'steps: has no steps'],
            [$this->file('d.json', '{"steps": [{"command": "deploy", "with": {"target": "prod", "replicas": 1.5}}]}'), 'steps[0].with.replicas: must be text, a whole number or true/false, not float'],
            [$this->file('e.yaml', "step:\n  - command: deploy\n"), 'step: unknown key; use: $schema, defaults, steps'],
            [$this->file('f.yaml', "steps:\n  - command: deploy\n    with:\n      target: prod\n      label: null\n"), 'steps[0].with.label: must be text, a whole number or true/false, not null'],
            [$this->file('g.yaml', "steps:\n  - command: env\n    with:\n      action: list\n    options:\n      action: set\n"), 'steps[0].options.action: is an argument of env: put it under with'],
        ];
        foreach ($cases as [$file, $message]) {
            $terminal = ScriptedTerminal::nonInteractive();
            self::assertSame(2, $this->app($terminal, new DeployCommand(), new EnvCommand())->run(['run', $file]), $message);
            self::assertStringContainsString($message, $terminal->errorOutput());
        }
    }

    public function testJsonRunPrintsOneDocument(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();
        $file = $this->file('steps.json', '{"steps": [{"command": "deploy", "with": {"target": "staging", "replicas": 2}}, {"command": "env"}]}');

        self::assertSame(0, $this->app($terminal, new DeployCommand(), new EnvCommand())->run(['run', $file, '--json']));
        self::assertSame([
            'steps' => [
                ['step' => 0, 'command' => 'deploy', 'exit' => 0, 'result' => ['target' => 'staging', 'replicas' => 2]],
                ['step' => 1, 'command' => 'env', 'exit' => 0, 'result' => null],
            ],
        ], json_decode($terminal->output(), true, flags: JSON_THROW_ON_ERROR));
    }

    public function testKvRunAndAFailingStepStopsTheRun(): void
    {
        $failing = new DeployCommand(exitCode: 3);
        $terminal = ScriptedTerminal::nonInteractive();
        $file = $this->file('steps.yaml', "steps:\n  - command: deploy\n    with:\n      target: prod\n  - command: deploy\n    with:\n      target: staging\n");

        self::assertSame(3, $this->app($terminal, $failing)->run(['run', $file, '--output=kv']));
        self::assertCount(1, $failing->runs());
        self::assertSame("steps.0.step=0\nsteps.0.command=deploy\nsteps.0.exit=3\nsteps.0.result=\n", $terminal->output());
    }

    public function testFileRunNeverAsksUnlessAskIsGiven(): void
    {
        $file = $this->file('steps.yaml', "steps:\n  - command: deploy\n");

        $terminal = ScriptedTerminal::interactive('prod');
        self::assertSame(2, $this->app($terminal, new DeployCommand())->run(['run', $file]));
        self::assertTrue($terminal->hasUnreadInput());

        $deploy = new DeployCommand();
        $terminal = ScriptedTerminal::interactive('prod');
        self::assertSame(0, $this->app($terminal, $deploy)->run(['run', $file, '--ask']));
        self::assertSame(['prod'], array_column($deploy->runs(), 'target'));
    }

    public function testSaveWritesAFileThatRunsWithTheSameValues(): void
    {
        foreach (['saved.yaml', 'saved.json'] as $name) {
            $path = $this->folder . DIRECTORY_SEPARATOR . $name;
            $first = new DeployCommand();
            $terminal = ScriptedTerminal::nonInteractive();
            self::assertSame(0, $this->app($terminal, $first)->run(['deploy', 'prod', 'replicas=4', '--force', 'label=on: "x" # y', "--save=$path"]));
            $again = new DeployCommand();
            self::assertSame(0, $this->app(ScriptedTerminal::nonInteractive(), $again)->run(['run', $path]));
            self::assertSame($first->runs(), $again->runs(), $name);
        }
        self::assertSame(
            "steps:\n  - command: deploy\n    with:\n      target: prod\n      replicas: 4\n      force: true\n      label: \"on: \\\"x\\\" # y\"\n",
            file_get_contents($this->folder . DIRECTORY_SEPARATOR . 'saved.yaml'),
        );
    }

    public function testInteractiveAnswersSaveAsAFile(): void
    {
        $path = $this->folder . DIRECTORY_SEPARATOR . 'asked.yaml';
        $asked = new DeployCommand();
        $terminal = ScriptedTerminal::interactive('prod');
        self::assertSame(0, $this->app($terminal, $asked)->run(['deploy', "--save=$path"]));
        self::assertFalse($terminal->hasUnreadInput());

        $again = new DeployCommand();
        self::assertSame(0, $this->app(ScriptedTerminal::nonInteractive(), $again)->run(['run', $path]));
        self::assertSame($asked->runs(), $again->runs());
    }

    public function testSaveKeepsUndeclaredOptionsAndWords(): void
    {
        $path = $this->folder . DIRECTORY_SEPARATOR . 'env.yaml';
        $first = new EnvCommand();
        self::assertSame(0, $this->app(ScriptedTerminal::nonInteractive(), $first)->run(['env', 'unset', 'JAVA_HOME', 'scope=machine', 'NOTE=yes', "--save=$path"]));
        $again = new EnvCommand();
        self::assertSame(0, $this->app(ScriptedTerminal::nonInteractive(), $again)->run(['run', $path]));
        self::assertSame($first->runs(), $again->runs());
        self::assertSame("steps:\n  - command: env\n    with:\n      action: unset\n      scope: machine\n    options:\n      NOTE: yes\n    words:\n      - JAVA_HOME\n", file_get_contents($path));
    }

    public function testSaveNeedsACommandAndAKnownExtension(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();
        self::assertSame(2, $this->app($terminal, new DeployCommand())->run(['--save=a.yaml']));
        self::assertStringContainsString('--save goes with a command', $terminal->errorOutput());

        $terminal = ScriptedTerminal::nonInteractive();
        self::assertSame(2, $this->app($terminal, new DeployCommand())->run(['deploy', 'prod', '--save=' . $this->folder . '/a.txt']));
        self::assertStringContainsString('--save needs a .yaml, .yml or .json file', $terminal->errorOutput());
    }

    public function testRunNeedsAFile(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();
        self::assertSame(2, $this->app($terminal)->run(['run']));
        self::assertStringContainsString('Missing <file>.', $terminal->errorOutput());
    }

    private function app(ScriptedTerminal $terminal, DeployCommand|EnvCommand ...$commands): Application
    {
        return (new Application('tool', '', $terminal))->add(...$commands);
    }

    private function file(string $name, string $content): string
    {
        $path = $this->folder . DIRECTORY_SEPARATOR . $name;
        file_put_contents($path, $content);
        return $path;
    }
}
