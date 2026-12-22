<?php

declare(strict_types=1);

namespace Cipherox\PhpCli\Output;

/** @internal */
final class ProgressText
{
    private const int BAR_WIDTH = 20;

    public static function of(int $done, int $total, string $label): string
    {
        $percent = $total === 0 ? 100 : intdiv($done * 100, $total);
        return trim("$done/$total $percent% $label");
    }

    public static function bar(int $done, int $total): string
    {
        $filled = $total === 0 ? self::BAR_WIDTH : intdiv($done * self::BAR_WIDTH, $total);
        return '[' . str_repeat('#', $filled) . str_repeat('.', self::BAR_WIDTH - $filled) . ']';
    }
}
