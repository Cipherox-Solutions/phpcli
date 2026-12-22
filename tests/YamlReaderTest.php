<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Tests;

use Cipherox\PhpCli\File\YamlReader;
use Cipherox\PhpCli\InvalidInputException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class YamlReaderTest extends TestCase
{
    public function testReadsMapsListsAndScalars(): void
    {
        $yaml = <<<'YAML'
            ---
            # a file of steps
            defaults:
              region: eu   # trailing comment
            steps:
              - command: deploy
                with:
                  target: staging
                  force: true
                  note: 'it''s # not a comment'
                  path: "C:\\jdk\u00e9"
              -   command: env
                  words:
                    - JAVA_HOME
                    - C:\jdk
              -
                command: plain
            empty:
            YAML;

        self::assertSame([
            'defaults' => ['region' => 'eu'],
            'steps' => [
                ['command' => 'deploy', 'with' => ['target' => 'staging', 'force' => true, 'note' => "it's # not a comment", 'path' => 'C:\\jdké']],
                ['command' => 'env', 'words' => ['JAVA_HOME', 'C:\\jdk']],
                ['command' => 'plain'],
            ],
            'empty' => null,
        ], YamlReader::read($yaml));
    }

    public function testAListMayStartAtTheKeysIndent(): void
    {
        self::assertSame(['steps' => [['command' => 'a'], ['command' => 'b']]], YamlReader::read("steps:\n- command: a\n- command: b\n"));
    }

    /** yes, no, on, off and numbers with a leading zero stay text: only true and false are booleans. */
    public function testPlainScalarsStayText(): void
    {
        self::assertSame(
            ['a' => 'yes', 'b' => 'no', 'c' => 'on', 'd' => 'off', 'e' => '007', 'f' => '1.5', 'g' => '3', 'h' => 'y', 'i' => false],
            YamlReader::read("a: yes\nb: no\nc: on\nd: off\ne: 007\nf: 1.5\ng: 3\nh: y\ni: false\n"),
        );
    }

    public function testEmptyDocumentIsNull(): void
    {
        self::assertNull(YamlReader::read("# nothing\n\n"));
    }

    /** @return iterable<string, array{string, string}> */
    public static function unsupported(): iterable
    {
        yield 'flow list' => ["a: 1\nb: [1, 2]\n", 'line 2'];
        yield 'flow map' => ["b: {x: 1}\n", 'line 1'];
        yield 'anchor' => ["a: &x 1\n", 'line 1'];
        yield 'alias' => ["a: *x\n", 'line 1'];
        yield 'tag' => ["a: !!str 1\n", 'line 1'];
        yield 'block scalar' => ["a: |\n  text\n", 'line 1'];
        yield 'folded scalar' => ["a: >\n  text\n", 'line 1'];
        yield 'tab' => ["a:\n\tb: 1\n", 'line 2'];
        yield 'second document' => ["a: 1\n---\nb: 2\n", 'line 2'];
        yield 'duplicate key' => ["a: 1\na: 2\n", 'line 2'];
        yield 'bad indent' => ["a:\n    b: 1\n  c: 2\n", 'line 3'];
        yield 'unclosed quote' => ["a: \"text\n", 'line 1'];
        yield 'colon in plain value' => ["a: b: c\n", 'line 1'];
        yield 'not a key' => ["a: 1\njust text\n", 'line 2'];
    }

    #[DataProvider('unsupported')]
    public function testRejectsWhatItDoesNotReadWithTheLine(string $yaml, string $path): void
    {
        try {
            YamlReader::read($yaml);
            self::fail('Expected the YAML to be rejected.');
        } catch (InvalidInputException $invalid) {
            self::assertSame($path, $invalid->problems[0]->path);
        }
    }
}
