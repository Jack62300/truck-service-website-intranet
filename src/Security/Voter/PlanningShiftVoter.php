<?php

namespace App\Security\Voter;

use App\Entity\PlanningShift;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class PlanningShiftVoter extends Voter
{
    public const VIEW = 'PLANNING_VIEW';
    public const EDIT = 'PLANNING_EDIT';
    public const DELETE = 'PLANNING_DELETE';

    protected function supports(string $attribute, mixed $subject): bool
    {
        if (!in_array($attribute, [self::VIEW, self::EDIT, self::DELETE], true)) {
            return false;
        }

        return $subject instanceof PlanningShift;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        // Admin/manager : tout
        if (method_exists($user, 'getRoles')) {
            $roles = $user->getRoles();
            if (in_array('ROLE_ADMIN', $roles, true) || in_array('ROLE_PLANNING_MANAGER', $roles, true)) {
                return true;
            }
        }

        /** @var PlanningShift $shift */
        $shift = $subject;

        // Agent : uniquement ses propres entrées
        return $shift->getAgent()?->getId() === $user->getId();
    }
}
