<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/**
 * One problem in a file of steps or in the values given to Application::call(), at a path such as
 * steps[2].with.replicas, or "line 4" for YAML syntax.
 */
final readonly class InputProblem
{
    public function __construct(
        public string $path,
        public InputProblemKind $kind,
        public string $detail = '',
        public ?Argument $argument = null,
        public ?Violation $violation = null,
        public ?string $suggestion = null,
    ) {
    }

    /** steps[2] + with → steps[2].with; an empty path gives the segment alone. */
    public static function join(string $path, string $segment): string
    {
        return $path === '' ? $segment : "$path.$segment";
    }
}
