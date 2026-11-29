<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Tests;

use Cipherox\PhpCli\Input;
use LogicException;
use PHPUnit\Framework\TestCase;

final class InputTest extends TestCase
{
    public function testSplitsWordsOptionsAndFlags(): void
    {
        $input = Input::fromTokens(['staging', 'region=eu', '--force', '--mode=fast', 'NAME=a=b']);

        self::assertSame(['staging'], $input->positionals());
        self::assertSame(['region' => 'eu', 'force' => 'y', 'mode' => 'fast', 'NAME' => 'a=b'], $input->options());
    }

    public function testDoubleDashMakesTheRestPositional(): void
    {
        $input = Input::fromTokens(['a', '--', 'b=c', '--d']);

        self::assertSame(['a', 'b=c', '--d'], $input->positionals());
        self::assertSame([], $input->options());
    }

    public function testWordsThatAreNotOptionNamesStayPositional(): void
    {
        $input = Input::fromTokens(['=x', '1=2', '-5', 'C:\\path with=sign']);

        self::assertSame(['=x', '1=2', '-5', 'C:\\path with=sign'], $input->positionals());
    }

    public function testEmptyValueIsKept(): void
    {
        self::assertSame('', Input::fromTokens(['replace='])->option('replace'));
    }

    public function testUndeclaredOptionsExcludeArguments(): void
    {
        $input = Input::fromTokens(['name=Ada', 'PATH_X=1'])->withArgumentValues(['name' => 'Ada']);

        self::assertSame(['PATH_X' => '1'], $input->undeclaredOptions());
        self::assertSame('Ada', $input->value('name'));
    }

    public function testValueOfAnUndeclaredArgumentFails(): void
    {
        $this->expectException(LogicException::class);
        (new Input())->value('missing');
    }
}
