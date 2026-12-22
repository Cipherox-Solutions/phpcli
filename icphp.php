<?php

declare(strict_types=1);

use Cipherox\PhpCli\Command;
use Cipherox\PhpCli\RuleViolation;
use Cipherox\PhpCli\UnknownCommand;
use Cipherox\PhpCli\Violation;

return [
    'paths' => ['src'],
    'types' => [
        'Cipherox\PhpCli\ValueResult' => ['value' => 'string', 'error' => Violation::class],
        'Cipherox\PhpCli\RuleResult' => ['value' => 'string', 'error' => RuleViolation::class],
        'Cipherox\PhpCli\CommandResult' => ['value' => Command::class, 'error' => UnknownCommand::class],
    ],
];
