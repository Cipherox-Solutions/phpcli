<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/**
 * @internal The flags every command takes, before or after the command name, up to "--":
 * -s/--silent, --json, --output=text|json|kv, -n/--no-interaction, --save=file.
 */
final readonly class GlobalFlags
{
    public const array RESERVED_NAMES = ['help', 'silent', 'json', 'output', 'no-interaction', 'save'];

    /** @param list<string> $rest the words that are not global flags, in order */
    private function __construct(
        public Mode $mode,
        public array $rest,
        public ?string $save = null,
    ) {
    }

    /**
     * @param list<string> $words
     * @throws UsageException
     */
    public static function parse(array $words): self
    {
        $format = null;
        $silent = false;
        $noInteraction = false;
        $save = null;
        $rest = [];
        $onlyPositionalsFollow = false;

        foreach ($words as $word) {
            if ($onlyPositionalsFollow) {
                $rest[] = $word;
                continue;
            }
            $onlyPositionalsFollow = $word === '--';
            $wordFormat = match (true) {
                $word === '--json' => OutputFormat::Json,
                str_starts_with($word, '--output=') => self::format(substr($word, strlen('--output='))),
                default => null,
            };
            if ($wordFormat !== null) {
                if ($format !== null && $format !== $wordFormat) {
                    throw new UsageException("Choose one output format, not both {$format->value} and {$wordFormat->value}.");
                }
                $format = $wordFormat;
            } elseif ($word === '-s' || $word === '--silent') {
                $silent = true;
            } elseif ($word === '-n' || $word === '--no-interaction') {
                $noInteraction = true;
            } elseif (str_starts_with($word, '--save=')) {
                $save = substr($word, strlen('--save='));
                if ($save === '') {
                    throw new UsageException('--save needs a file: --save=deploy.yaml');
                }
            } else {
                $rest[] = $word;
            }
        }

        return new self(new Mode($format ?? OutputFormat::Text, $silent, $noInteraction), $rest, $save);
    }

    /** @throws UsageException */
    private static function format(string $name): OutputFormat
    {
        return OutputFormat::tryFrom($name)
            ?? throw new UsageException("Unknown output format '$name'. Use text, json or kv.");
    }
}
