<?php

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;

class AppTwigExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('str_pad', [$this, 'strPad']),
        ];
    }

    /**
     * @param string|int $value
     */
    public function strPad($value, int $length = 2, string $padString = '0', string $direction = 'left'): string
    {
        $type = match ($direction) {
            'right' => STR_PAD_RIGHT,
            'both'  => STR_PAD_BOTH,
            default => STR_PAD_LEFT,
        };

        return str_pad((string) $value, $length, $padString, $type);
    }
}
