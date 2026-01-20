<?php

namespace App\Security\Voter;

use App\Entity\User;
use App\Security\Permission;
use App\Security\RolePermissionMapper;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Voter principal pour le système de permissions granulaires.
 *
 * Ce voter vérifie:
 * 1. D'abord les permissions explicites de l'utilisateur
 * 2. Puis les permissions dérivées des rôles (rétrocompatibilité)
 */
class PermissionVoter extends Voter
{
    /**
     * Vérifie si ce voter supporte l'attribut donné.
     * Supporte toutes les permissions définies dans la classe Permission.
     */
    protected function supports(string $attribute, mixed $subject): bool
    {
        // Vérifie si l'attribut est une permission valide
        return Permission::exists($attribute);
    }

    /**
     * Effectue le vote pour une permission.
     */
    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        // L'utilisateur doit être connecté
        if (!$user instanceof User) {
            return false;
        }

        // L'utilisateur doit être actif
        if (!$user->isActive()) {
            return false;
        }

        // 1. Vérifier les permissions explicites de l'utilisateur
        if ($user->hasPermission($attribute)) {
            return true;
        }

        // 2. Vérifier les permissions dérivées des rôles (rétrocompatibilité)
        $roles = $user->getRoles();
        $rolePermissions = RolePermissionMapper::getPermissionsForRoles($roles);

        return in_array($attribute, $rolePermissions, true);
    }
}
