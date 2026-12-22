<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Examples;

use Cipherox\PhpCli\Command;
use Cipherox\PhpCli\Console;
use Cipherox\PhpCli\Input;
use Cipherox\PhpCli\Table;
use Cipherox\PhpCli\UsageException;

/** Positional words and an undeclared option, read straight from the input. Returns a table as its result. */
final class ListFilesCommand extends Command
{
    public function summary(): string
    {
        return 'List the files in a folder as a table';
    }

    public function usage(): array
    {
        return [
            '<folder>' => 'every file in the folder',
            '<folder> ext=php' => 'only .php files',
            '<folder> --json' => 'the same, as JSON',
        ];
    }

    /** @throws UsageException */
    public function run(Input $input, Console $console): Table
    {
        $folder = $input->positional(0) ?? throw new UsageException('Give a folder: list-files <folder>');
        $entries = is_dir($folder) ? scandir($folder) : false;
        if ($entries === false) {
            throw new UsageException("No folder at $folder");
        }

        $extension = $input->option('ext');
        $table = Table::of('file', 'bytes');
        foreach ($entries as $entry) {
            $path = $folder . DIRECTORY_SEPARATOR . $entry;
            if (!is_file($path) || ($extension !== null && pathinfo($entry, PATHINFO_EXTENSION) !== $extension)) {
                continue;
            }
            $table = $table->row($entry, (int) filesize($path));
        }

        if ($table->isEmpty()) {
            $console->muted('No files.');
        }
        return $table;
    }
}
