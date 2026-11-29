<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Tests;

use Cipherox\PhpCli\Argument;
use Cipherox\PhpCli\Rule;
use LogicException;
use PHPUnit\Framework\TestCase;

final class ArgumentTest extends TestCase
{
    public function testTextWithRule(): void
    {
        $port = Argument::text('port')->withRule(Rule::integer(1, 65535));

        self::assertNull($port->check('8080'));
        self::assertSame('port: must be at most 65535', $port->check('70000'));
        self::assertSame('port: must be a whole number', $port->check('eighty'));
        self::assertSame('port must not be empty', $port->check(''));
        self::assertTrue($port->isRequired());
    }

    public function testChoiceAcceptsOnlyItsValues(): void
    {
        $scope = Argument::choice('scope', ['user', 'machine']);

        self::assertSame(['user' => '', 'machine' => ''], $scope->choices);
        self::assertNull($scope->check('machine'));
        self::assertSame('scope must be one of: user, machine', $scope->check('system'));
    }

    public function testConfirmNormalizesAnswers(): void
    {
        $force = Argument::confirm('force')->withDefault(false);

        self::assertSame('y', $force->normalize(' Yes '));
        self::assertSame('n', $force->normalize('0'));
        self::assertSame('maybe', $force->normalize('maybe'));
        self::assertSame('force must be y or n', $force->check('maybe'));
        self::assertSame('n', $force->default);
        self::assertFalse($force->isRequired());
    }

    public function testInvalidDefaultFailsAtDeclaration(): void
    {
        $this->expectException(LogicException::class);
        Argument::choice('scope', ['user', 'machine'])->withDefault('system');
    }

    public function testInvalidNameFails(): void
    {
        $this->expectException(LogicException::class);
        Argument::text('has space');
    }

    public function testEmptyChoiceListFails(): void
    {
        $this->expectException(LogicException::class);
        Argument::choice('scope', []);
    }

    public function testRules(): void
    {
        self::assertNull(Rule::email()('a@b.co'));
        self::assertSame('must be an email address', Rule::email()('a@'));
        self::assertNull(Rule::url()('https://cipherox.com'));
        self::assertSame('must be a URL', Rule::url()('cipherox'));
        self::assertNull(Rule::existingDirectory()(__DIR__));
        self::assertNull(Rule::existingFile()(__FILE__));
        self::assertSame('no file at ' . __DIR__, Rule::existingFile()(__DIR__));
        self::assertSame('lower case', Rule::pattern('/^[a-z]+$/', 'lower case')('Abc'));
        self::assertSame('must be at least 2', Rule::integer(2)('1'));
    }
}
