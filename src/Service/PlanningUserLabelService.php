<?php

namespace App\Service;

use App\Entity\User;

class PlanningUserLabelService
{
    public function label(User $user): string
    {
        $full = trim(($user->getPrenom() ?? '').' '.($user->getNom() ?? ''));
        return $full !== '' ? $full.' <'.$user->getEmail().'>' : $user->getEmail();
    }
}
