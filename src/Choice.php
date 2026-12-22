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

    /**
     * Reads choices as declared: a list of values, or value => description.
     *
     * @param array<int|string, string> $choices
     * @return list<self>
     */
    public static function listFrom(array $choices): array
    {
        if (array_is_list($choices)) {
            return array_map(static fn (string $value): self => new self($value), $choices);
        }
        $parsed = [];
        foreach ($choices as $value => $description) {
            $parsed[] = new self((string) $value, $description);
        }
        return $parsed;
    }
}
