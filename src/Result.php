<?php

declare(strict_types=1);

namespace Cipherox\PhpCli;

/**
 * What a command returns when it has data to show: a final readonly class whose public properties are the data.
 * The application writes it for the mode: text, --json or --output=kv.
 *
 * Text uses __toString() when the class is Stringable; JSON and kv use jsonSerialize() when it is
 * JsonSerializable. Otherwise all three come from the public properties.
 */
interface Result
{
}
