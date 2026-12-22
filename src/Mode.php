<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/**
 * How the tool was asked to run, from the global flags:
 * -s/--silent, --json or --output=text|json|kv, -n/--no-interaction.
 */
final readonly class Mode
{
    public function __construct(
        public OutputFormat $format = OutputFormat::Text,
        public bool $silent = false,
        public bool $noInteraction = false,
    ) {
    }

    /** JSON or kv: STDOUT holds only the result, so it parses. */
    public function isMachine(): bool
    {
        return $this->format !== OutputFormat::Text;
    }
}
