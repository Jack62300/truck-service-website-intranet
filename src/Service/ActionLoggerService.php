<?php

namespace App\Service;

use App\Entity\ActionLog;
use App\Entity\User;
use App\Repository\ActionLogRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

class ActionLoggerService
{
    // Types d'actions
    public const ACTION_LOGIN = 'login';
    public const ACTION_LOGOUT = 'logout';
    public const ACTION_CREATE = 'create';
    public const ACTION_UPDATE = 'update';
    public const ACTION_DELETE = 'delete';
    public const ACTION_VIEW = 'view';
    public const ACTION_EXPORT = 'export';
    public const ACTION_IMPORT = 'import';
    public const ACTION_DOWNLOAD = 'download';
    public const ACTION_UPLOAD = 'upload';

    public function __construct(
        private ActionLogRepository $actionLogRepository,
        private RequestStack $requestStack,
        private Security $security
    ) {
    }

    /**
     * Log une action utilisateur
     */
    public function log(
        string $actionType,
        string $description,
        ?string $entityType = null,
        ?int $entityId = null,
        ?string $details = null
    ): void {
        $user = $this->security->getUser();

        if (!$user instanceof User) {
            return; // Ne log pas si pas d'utilisateur connecté
        }

        $request = $this->requestStack->getCurrentRequest();

        $log = new ActionLog();
        $log->setUser($user);
        $log->setActionType($actionType);
        $log->setDescription($description);
        $log->setEntityType($entityType);
        $log->setEntityId($entityId);
        $log->setDetails($details);
        $log->setIpAddress($request?->getClientIp() ?? '0.0.0.0');
        $log->setUserAgent($request?->headers->get('User-Agent'));

        // Détermine si c'est un admin
        $log->setIsAdmin(in_array('ROLE_ADMIN', $user->getRoles(), true));

        $this->actionLogRepository->save($log, true);
    }

    /**
     * Log une création
     */
    public function logCreate(string $entityType, int $entityId, string $description): void
    {
        $this->log(self::ACTION_CREATE, $description, $entityType, $entityId);
    }

    /**
     * Log une modification
     */
    public function logUpdate(string $entityType, int $entityId, string $description, ?string $details = null): void
    {
        $this->log(self::ACTION_UPDATE, $description, $entityType, $entityId, $details);
    }

    /**
     * Log une suppression
     */
    public function logDelete(string $entityType, int $entityId, string $description): void
    {
        $this->log(self::ACTION_DELETE, $description, $entityType, $entityId);
    }

    /**
     * Log une connexion
     */
    public function logLogin(User $user): void
    {
        $request = $this->requestStack->getCurrentRequest();

        $log = new ActionLog();
        $log->setUser($user);
        $log->setActionType(self::ACTION_LOGIN);
        $log->setDescription('Connexion au système');
        $log->setIpAddress($request?->getClientIp() ?? '0.0.0.0');
        $log->setUserAgent($request?->headers->get('User-Agent'));
        $log->setIsAdmin(in_array('ROLE_ADMIN', $user->getRoles(), true));

        $this->actionLogRepository->save($log, true);
    }

    /**
     * Log une déconnexion
     */
    public function logLogout(): void
    {
        $this->log(self::ACTION_LOGOUT, 'Déconnexion du système');
    }
}
