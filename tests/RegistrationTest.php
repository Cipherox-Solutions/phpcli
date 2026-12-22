<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Tests;

use Cipherox\PhpCli\Application;
use Cipherox\PhpCli\Argument;
use Cipherox\PhpCli\Command;
use Cipherox\PhpCli\Console;
use Cipherox\PhpCli\Input;
use Cipherox\PhpCli\InvalidDefinition;
use Cipherox\PhpCli\Testing\ScriptedTerminal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Application::add() checks what a command declares. */
final class RegistrationTest extends TestCase
{
    /** @return iterable<string, array{array<mixed>, array<mixed>, string}> */
    public static function badDeclarations(): iterable
    {
        yield 'arguments not a list' => [['a' => Argument::text('a')], [], 'must return a list'];
        yield 'not an Argument' => [['name'], [], 'Argument'];
        yield 'reserved name' => [[Argument::text('json')], [], "'json': it is a global flag"];
        yield 'duplicate name' => [[Argument::text('a'), Argument::text('a')], [], "'a' twice"];
        yield 'usage not string to string' => [[], ['run it'], 'usage'];
    }

    /**
     * @param array<mixed> $arguments
     * @param array<mixed> $usage
     */
    #[DataProvider('badDeclarations')]
    public function testABadDeclarationFailsAtRegistration(array $arguments, array $usage, string $message): void
    {
        $this->expectException(InvalidDefinition::class);
        $this->expectExceptionMessage($message);

        (new Application('demo', '', ScriptedTerminal::nonInteractive()))->add($this->command($arguments, $usage));
    }

    /**
     * @param array<mixed> $arguments
     * @param array<mixed> $usage
     */
    private function command(array $arguments, array $usage): Command
    {
        return new class ($arguments, $usage) extends Command {
            /**
             * @param array<mixed> $declaredArguments
             * @param array<mixed> $declaredUsage
             */
            public function __construct(
                private readonly array $declaredArguments,
                private readonly array $declaredUsage,
            ) {
            }

            public function name(): string
            {
                return 'bad';
            }

            public function summary(): string
            {
                return 'Declares something wrong';
            }

            public function arguments(): array
            {
                return $this->declaredArguments;
            }

            public function usage(): array
            {
                return $this->declaredUsage;
            }

            public function run(Input $input, Console $console): int
            {
                return 0;
            }
        };
    }
}
