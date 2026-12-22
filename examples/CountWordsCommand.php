<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Examples;

use Cipherox\PhpCli\Argument;
use Cipherox\PhpCli\Command;
use Cipherox\PhpCli\Console;
use Cipherox\PhpCli\Input;
use Cipherox\PhpCli\Progress;
use Cipherox\PhpCli\Rule;

/** Progress that follows the mode, and a typed result. */
final class CountWordsCommand extends Command
{
    public function summary(): string
    {
        return 'Count the words in the text files of a folder';
    }

    public function arguments(): array
    {
        return [
            Argument::text('folder', 'where the .txt files are')
                ->atPosition(0)
                ->withRule(Rule::existingDirectory()),
        ];
    }

    public function usage(): array
    {
        return [
            'notes' => 'count the words in notes/*.txt',
            'notes --json' => 'the same, as JSON',
        ];
    }

    public function run(Input $input, Console $console): WordCount
    {
        $folder = $input->string('folder');
        $files = glob($folder . DIRECTORY_SEPARATOR . '*.txt');
        $files = $files === false ? [] : $files;

        $words = $console->progress(count($files), static function (Progress $progress) use ($files): int {
            $words = 0;
            foreach ($files as $file) {
                $words += str_word_count((string) file_get_contents($file));
                $progress->advance(label: basename($file));
            }
            return $words;
        });

        return new WordCount($folder, count($files), $words);
    }
}
