<?php

namespace App\Twig;

use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

class AppTwigExtension extends AbstractExtension
{
    public function getFilters(): array
    {
        return [
            new TwigFilter('str_pad', [$this, 'strPad']),
        ];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('user_grade', [$this, 'getUserGrade']),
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

    /**
     * Retourne le grade le plus élevé de l'utilisateur
     */
    public function getUserGrade(array $roles): string
    {
        // Ordre hiérarchique (du plus élevé au plus bas)
        if (in_array('ROLE_DEV', $roles, true)) {
            return 'Développeur';
        }
        if (in_array('ROLE_ADMIN', $roles, true)) {
            return 'Administrateur';
        }
        if (in_array('ROLE_CHEF_EQUIPE', $roles, true)) {
            return 'Chef d\'équipe';
        }
        if (in_array('ROLE_SUPPORT', $roles, true)) {
            return 'Support';
        }
        if (in_array('ROLE_BUREAU', $roles, true)) {
            return 'Bureau';
        }
        return 'Utilisateur';
    }
}
