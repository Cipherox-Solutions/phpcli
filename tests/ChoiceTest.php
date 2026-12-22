<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Tests;

use Cipherox\PhpCli\Choice;
use PHPUnit\Framework\TestCase;

final class ChoiceTest extends TestCase
{
    public function testAListOfValues(): void
    {
        self::assertEquals([new Choice('user'), new Choice('machine')], Choice::listFrom(['user', 'machine']));
    }

    public function testValuesWithDescriptions(): void
    {
        self::assertEquals(
            [new Choice('80', 'HTTP'), new Choice('443', 'HTTPS')],
            Choice::listFrom(['80' => 'HTTP', '443' => 'HTTPS']),
        );
    }
}
