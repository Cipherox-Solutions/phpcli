<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/** What is wrong at one place in a file, or in the values given to Application::call(). */
enum InputProblemKind
{
    /** The file cannot be read; the path is the file. */
    case Unreadable;
    /** The file is not .yaml, .yml or .json; the path is the file. */
    case UnsupportedFormat;
    /** The YAML or JSON does not parse; the detail says why. */
    case Syntax;
    case NotAMap;
    case NotAList;
    /** Not text, a whole number or true/false; the detail is the type found. */
    case NotAValue;
    /** true or false where an argument takes text. */
    case NotText;
    /** The detail lists the keys allowed here. */
    case UnknownKey;
    case MissingKey;
    case NoSteps;
    /** The detail is the command name; the suggestion, if any, is in $suggestion. */
    case UnknownCommand;
    /** The command does not declare this argument; the detail is the command name. */
    case UnknownArgument;
    /** An option under options: is a declared argument of the command; the detail is the command name. */
    case DeclaredOption;
    /** Words are given, but no argument is declared at this position; the detail is the position. */
    case NoArgumentAtPosition;
    /** Words are given, so this positioned argument needs a value or a default first. */
    case NeededBeforeWords;
    /** A required argument has no value. */
    case Missing;
    /** The value breaks the argument's type or rules; $violation says how. */
    case Invalid;
    /** A key under defaults is an argument of no step's command. */
    case UnusedDefault;
}
