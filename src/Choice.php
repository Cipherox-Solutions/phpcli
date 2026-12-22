<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/** One value a choice argument or Console::choose() accepts, with an optional description. */
final readonly class Choice
{
    public function __construct(
        public string $value,
        public string $description = '',
    ) {
        if ($value === '') {
            throw new InvalidDefinition('A choice cannot be empty.');
        }
    }

    /** Choices without descriptions: Choice::list('user', 'machine'). */
    public static function list(string ...$values): ChoiceList
    {
        return new ChoiceList(...array_map(static fn (string $value): self => new self($value), array_values($values)));
    }
}
