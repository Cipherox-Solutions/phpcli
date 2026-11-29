<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Examples;

use Cipherox\PhpCli\Command;
use Cipherox\PhpCli\Console;
use Cipherox\PhpCli\Input;
use Cipherox\PhpCli\UsageException;

/** Positional words and an undeclared option, read straight from the input. */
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
        ];
    }

    public function run(Input $input, Console $console): int
    {
        $folder = $input->positional(0) ?? throw new UsageException('Give a folder: list-files <folder>');
        if (!is_dir($folder)) {
            throw new UsageException("No folder at $folder");
        }
        $extension = $input->option('ext');
        $rows = [];
        foreach (scandir($folder) ?: [] as $entry) {
            $path = $folder . DIRECTORY_SEPARATOR . $entry;
            if (!is_file($path) || ($extension !== null && pathinfo($entry, PATHINFO_EXTENSION) !== $extension)) {
                continue;
            }
            $rows[] = ['file' => $entry, 'bytes' => filesize($path)];
        }
        if ($rows === []) {
            $console->muted('No files.');
            return 0;
        }
        $console->table($rows);
        return 0;
    }
}
