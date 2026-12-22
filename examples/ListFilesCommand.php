<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Examples;

use Cipherox\PhpCli\Command;
use Cipherox\PhpCli\Console;
use Cipherox\PhpCli\ExitCode;
use Cipherox\PhpCli\Input;
use Cipherox\PhpCli\Table;
use Cipherox\PhpCli\Usage;
use Cipherox\PhpCli\UsageException;
use Cipherox\PhpCli\UsageList;
use Icphp\Core\Attribute\Throws;

/** Positional words and an undeclared option, read straight from the input. */
final class ListFilesCommand extends Command
{
    #[\Override]
    public function summary(): string
    {
        return 'List the files in a folder as a table';
    }

    #[\Override]
    public function usage(): UsageList
    {
        return new UsageList(
            new Usage('<folder>', 'every file in the folder'),
            new Usage('<folder> ext=php', 'only .php files'),
        );
    }

    #[\Override]
    #[Throws(UsageException::class)]
    public function run(Input $input, Console $console): int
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
            return ExitCode::Success->value;
        }
        $console->table($table);
        return ExitCode::Success->value;
    }
}
