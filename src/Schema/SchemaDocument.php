<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Schema;

use Cipherox\PhpCli\Result;
use JsonSerializable;
use Stringable;

/** @internal The result of `tool schema`: the JSON Schema, printed as JSON in every mode. */
final readonly class SchemaDocument implements Result, JsonSerializable, Stringable
{
    /** @param array<string, mixed> $schema */
    public function __construct(public array $schema)
    {
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return $this->schema;
    }

    public function __toString(): string
    {
        return json_encode($this->schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    }
}
