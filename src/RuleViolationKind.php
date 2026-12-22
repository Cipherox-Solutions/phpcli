<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

enum RuleViolationKind
{
    case NotAWholeNumber;
    case BelowMinimum;
    case AboveMaximum;
    case NotAnEmail;
    case NotAUrl;
    case NoDirectory;
    case NoFile;
    case NoMatch;
    case Custom;
}
