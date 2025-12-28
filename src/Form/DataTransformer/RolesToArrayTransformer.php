<?php

namespace App\Form\DataTransformer;

use Symfony\Component\Form\DataTransformerInterface;

class RolesToArrayTransformer implements DataTransformerInterface
{
    // array → string (affichage)
    public function transform($roles): ?string
    {
        if (empty($roles)) {
            return null;
        }

        return is_array($roles) ? $roles[0] : $roles;
    }

    // string → array (BDD)
    public function reverseTransform($role): array
    {
        if (!$role) {
            return [];
        }

        return [$role];
    }
}
