<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Tests;

use Cipherox\PhpCli\Application;
use Cipherox\PhpCli\Argument;
use Cipherox\PhpCli\Command;
use Cipherox\PhpCli\Console;
use Cipherox\PhpCli\Input;
use Cipherox\PhpCli\InputProblem;
use Cipherox\PhpCli\InputProblemKind;
use Cipherox\PhpCli\InvalidDefinition;
use Cipherox\PhpCli\InvalidInputException;
use Cipherox\PhpCli\Rule;
use Cipherox\PhpCli\Testing\ScriptedTerminal;
use Cipherox\PhpCli\Tests\Fixtures\DeployCommand;
use Cipherox\PhpCli\Tests\Fixtures\EnvCommand;
use Cipherox\PhpCli\Tests\Fixtures\Release;
use Cipherox\PhpCli\UnknownCommandException;
use PHPUnit\Framework\TestCase;

final class SchemaAndCallTest extends TestCase
{
    public function testSchemaForOneCommand(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();
        self::assertSame(0, $this->app($terminal)->run(['schema', 'deploy']));

        self::assertSame([
            '$schema' => 'https://json-schema.org/draft/2020-12/schema',
            'title' => 'tool deploy',
            'type' => 'object',
            'description' => 'Deploy a target',
            'properties' => [
                'target' => ['enum' => ['staging', 'prod'], 'description' => 'where to deploy'],
                'replicas' => ['type' => 'integer', 'minimum' => 1, 'maximum' => 10, 'description' => 'how many', 'default' => 1],
                'force' => ['type' => 'boolean', 'description' => 'skip checks', 'default' => false],
                'label' => ['type' => ['string', 'integer'], 'description' => 'a free label', 'default' => 'none'],
            ],
            'additionalProperties' => false,
            'required' => ['target'],
        ], json_decode($terminal->output(), true, flags: JSON_THROW_ON_ERROR));
    }

    public function testSchemaForAFileOfSteps(): void
    {
        $terminal = ScriptedTerminal::nonInteractive();
        self::assertSame(0, $this->app($terminal)->run(['schema']));

        $schema = json_decode($terminal->output(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(['steps'], self::at($schema, 'required'));
        $steps = self::at($schema, 'properties', 'steps', 'items');
        self::assertSame(['deploy', 'env'], self::at($steps, 'properties', 'command', 'enum'));
        self::assertSame('deploy', self::at($steps, 'allOf', 0, 'if', 'properties', 'command', 'const'));
        $with = self::at($steps, 'allOf', 0, 'then', 'properties', 'with');
        self::assertIsArray($with);
        self::assertArrayNotHasKey('required', $with);
        self::assertSame(['user', 'machine'], self::at($steps, 'allOf', 1, 'then', 'properties', 'with', 'properties', 'scope', 'enum'));
    }

    public function testPatternRuleSchemaKeepsOnlyPatternsWithoutFlags(): void
    {
        self::assertSame(['pattern' => '^[a-z-]+$'], Rule::pattern('/^[a-z-]+$/', 'x')->schema());
        self::assertSame(['pattern' => '^a/b$'], Rule::pattern('#^a/b$#', 'x')->schema());
        self::assertSame([], Rule::pattern('/^[a-z]+$/i', 'x')->schema());
        self::assertSame([], Rule::email()->schema());
    }

    public function testCallRunsThroughTheSameChecks(): void
    {
        $deploy = new DeployCommand();
        $outcome = $this->app(ScriptedTerminal::nonInteractive(), $deploy)->call('deploy', ['target' => 'prod', 'replicas' => 3, 'force' => true]);

        self::assertEquals(new Release('prod', 3), $outcome);
        self::assertSame([['target' => 'prod', 'replicas' => '3', 'force' => 'y', 'label' => 'none']], $deploy->runs());
    }

    public function testCallPassesOptionsAndWords(): void
    {
        $env = new EnvCommand();
        $this->app(ScriptedTerminal::nonInteractive(), null, $env)->call('env', ['action' => 'unset'], ['NOTE' => 'x'], ['JAVA_HOME']);

        self::assertSame([['action' => 'unset', 'scope' => 'user', 'options' => ['NOTE' => 'x'], 'words' => ['unset', 'JAVA_HOME']]], $env->runs());
    }

    public function testCallReportsEveryProblemWithItsPath(): void
    {
        $deploy = new DeployCommand();
        try {
            $this->app(ScriptedTerminal::interactive('prod'), $deploy)->call('deploy', ['replicas' => 0, 'colour' => 'red']);
            self::fail('Expected invalid input.');
        } catch (InvalidInputException $invalid) {
            self::assertSame(
                [['with.colour', InputProblemKind::UnknownArgument], ['with.target', InputProblemKind::Missing], ['with.replicas', InputProblemKind::Invalid]],
                array_map(static fn (InputProblem $problem): array => [$problem->path, $problem->kind], $invalid->problems),
            );
        }
        self::assertSame([], $deploy->runs());
    }

    public function testCallUnknownCommandSuggestsTheClosest(): void
    {
        try {
            $this->app(ScriptedTerminal::nonInteractive())->call('deplyo');
            self::fail('Expected an unknown command.');
        } catch (UnknownCommandException $unknown) {
            self::assertSame('deploy', $unknown->suggestion);
        }
    }

    public function testRunIsABuiltInName(): void
    {
        $this->expectException(InvalidDefinition::class);
        $this->expectExceptionMessage("'run' is built in");
        (new Application('tool'))->add(self::named('run'));
    }

    public function testSchemaIsABuiltInName(): void
    {
        $this->expectException(InvalidDefinition::class);
        $this->expectExceptionMessage("'schema' is built in");
        (new Application('tool'))->add(self::named('schema'));
    }

    public function testSaveIsAReservedArgumentName(): void
    {
        $this->expectException(InvalidDefinition::class);
        (new Application('tool'))->add(self::withArgument('save'));
    }

    private static function at(mixed $data, string|int ...$keys): mixed
    {
        foreach ($keys as $key) {
            self::assertIsArray($data);
            self::assertArrayHasKey($key, $data);
            $data = $data[$key] ?? null;
        }
        return $data;
    }

    private function app(ScriptedTerminal $terminal, ?DeployCommand $deploy = null, ?EnvCommand $env = null): Application
    {
        return (new Application('tool', '', $terminal))->add($deploy ?? new DeployCommand(), $env ?? new EnvCommand());
    }

    private static function named(string $name): Command
    {
        return new class ($name) extends Command {
            public function __construct(private readonly string $commandName)
            {
            }

            public function name(): string
            {
                return $this->commandName;
            }

            public function summary(): string
            {
                return 'x';
            }

            public function run(Input $input, Console $console): int
            {
                return 0;
            }
        };
    }

    private static function withArgument(string $name): Command
    {
        return new class ($name) extends Command {
            public function __construct(private readonly string $argumentName)
            {
            }

            public function summary(): string
            {
                return 'x';
            }

            public function arguments(): array
            {
                return [Argument::text($this->argumentName)];
            }

            public function run(Input $input, Console $console): int
            {
                return 0;
            }
        };
    }
}
