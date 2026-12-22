<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Tests;

use Cipherox\PhpCli\Input;
use Cipherox\PhpCli\InvalidDefinition;
use Icphp\Core\StringMap;
use PHPUnit\Framework\TestCase;

final class InputTest extends TestCase
{
    public function testSplitsWordsOptionsAndFlags(): void
    {
        $input = Input::fromTokens('staging', 'region=eu', '--force', '--mode=fast', 'NAME=a=b');

        self::assertSame(['staging'], $input->positionals()->toArray());
        self::assertSame(['region' => 'eu', 'force' => 'y', 'mode' => 'fast', 'NAME' => 'a=b'], $input->options()->toArray());
        self::assertSame('staging', $input->positional(0));
        self::assertNull($input->positional(1));
        self::assertSame('eu', $input->option('region'));
        self::assertNull($input->option('missing'));
    }

    public function testDoubleDashMakesTheRestPositional(): void
    {
        $input = Input::fromTokens('a', '--', 'b=c', '--d');

        self::assertSame(['a', 'b=c', '--d'], $input->positionals()->toArray());
        self::assertTrue($input->options()->isEmpty());
    }

    public function testWordsThatAreNotOptionNamesStayPositional(): void
    {
        $input = Input::fromTokens('=x', '1=2', '-5', 'C:\\path with=sign');

        self::assertSame(['=x', '1=2', '-5', 'C:\\path with=sign'], $input->positionals()->toArray());
    }

    public function testEmptyValueIsKept(): void
    {
        self::assertSame('', Input::fromTokens('replace=')->option('replace'));
    }

    public function testUndeclaredOptionsExcludeArguments(): void
    {
        $input = Input::fromTokens('name=Ada', 'PATH_X=1', '--shout')
            ->withArgumentValues((new StringMap())->with('name', 'Ada')->with('shout', 'y'));

        self::assertSame(['PATH_X' => '1'], $input->undeclaredOptions()->toArray());
        self::assertSame('Ada', $input->value('name'));
        self::assertTrue($input->flag('shout'));
    }

    public function testValueOfAnUndeclaredArgumentFails(): void
    {
        $this->expectException(InvalidDefinition::class);
        (new Input())->value('missing');
    }
}
