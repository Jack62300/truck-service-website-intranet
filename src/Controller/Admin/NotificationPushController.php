<?php

namespace App\Controller\Admin;

use App\Entity\NotificationPush;
use App\Entity\NotificationPushRead;
use App\Repository\NotificationPushRepository;
use App\Repository\NotificationPushReadRepository;
use App\Repository\UserRepository;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;
use Lcobucci\JWT\Configuration;
use Lcobucci\JWT\Signer\Hmac\Sha256;
use Lcobucci\JWT\Signer\Key\InMemory;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin/notifications')]
#[IsGranted(Permission::ADMIN_DASHBOARD)]
class NotificationPushController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly NotificationPushRepository $notificationRepo,
        private readonly NotificationPushReadRepository $readRepo,
        private readonly UserRepository $userRepo,
        private readonly HubInterface $hub,
        private readonly TranslatorInterface $translator,
    ) {}

    /**
     * Liste des notifications créées
     */
    #[Route('', name: 'admin_notifications_index', methods: ['GET'])]
    public function index(): Response
    {
        $notifications = $this->notificationRepo->findAllActiveWithStats();

        $notificationsWithStats = [];
        foreach ($notifications as $notification) {
            $stats = $this->notificationRepo->getNotificationStats($notification);
            $notificationsWithStats[] = [
                'notification' => $notification,
                'stats' => $stats,
            ];
        }

        return $this->render('admin/notifications/index.html.twig', [
            'notificationsWithStats' => $notificationsWithStats,
        ]);
    }

    /**
     * Formulaire de création
     */
    #[Route('/create', name: 'admin_notifications_create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        if ($request->isMethod('POST')) {
            $type = $request->request->get('type');
            $message = trim($request->request->get('message', ''));
            $targetUserId = $request->request->get('target_user');
            $expiresInDays = $request->request->getInt('expires_in_days', 0);
            $niveau = $request->request->get('niveau', NotificationPush::NIVEAU_INFORMATION);

            if (empty($message)) {
                $this->addFlash('danger', $this->translator->trans('flash.notification.message_empty'));
                return $this->redirectToRoute('admin_notifications_create');
            }

            $notification = new NotificationPush();
            $notification->setType($type);
            $notification->setMessage($message);
            $notification->setNiveau($niveau);
            $notification->setCreatedBy($this->getUser());

            if ($type === NotificationPush::TYPE_SPECIFIC) {
                $targetUser = $this->userRepo->find($targetUserId);
                if (!$targetUser) {
                    $this->addFlash('danger', $this->translator->trans('flash.notification.target_user_not_found'));
                    return $this->redirectToRoute('admin_notifications_create');
                }
                $notification->setTargetUser($targetUser);
            }

            if ($expiresInDays > 0) {
                $expiresAt = (new \DateTimeImmutable())->modify("+{$expiresInDays} days");
                $notification->setExpiresAt($expiresAt);
            }

            $this->em->persist($notification);
            $this->em->flush();

            // Publier sur Mercure
            $this->publishNotificationToMercure($notification);

            $this->addFlash('success', $this->translator->trans('flash.notification.created'));
            return $this->redirectToRoute('admin_notifications_index');
        }

        $users = $this->userRepo->findBy(['isActive' => true], ['prenom' => 'ASC']);

        return $this->render('admin/notifications/create.html.twig', [
            'users' => $users,
        ]);
    }

    /**
     * Détails d'une notification (qui a lu/pas lu)
     */
    #[Route('/{id}', name: 'admin_notifications_detail', methods: ['GET'])]
    public function detail(int $id): Response
    {
        $notification = $this->notificationRepo->find($id);
        if (!$notification) {
            throw $this->createNotFoundException();
        }

        $stats = $this->notificationRepo->getNotificationStats($notification);

        // Utilisateurs qui ont lu
        $usersRead = [];
        foreach ($notification->getReads() as $read) {
            $usersRead[] = [
                'user' => $read->getUser(),
                'readAt' => $read->getReadAt(),
            ];
        }

        // Utilisateurs qui n'ont pas lu (pour TYPE_GENERAL)
        $usersUnread = [];
        if ($notification->getType() === NotificationPush::TYPE_GENERAL) {
            $allActiveUsers = $this->userRepo->findBy(['isActive' => true]);
            $readUserIds = array_map(fn($r) => $r->getUser()->getId(), $notification->getReads()->toArray());

            foreach ($allActiveUsers as $user) {
                if (!in_array($user->getId(), $readUserIds)) {
                    $usersUnread[] = $user;
                }
            }
        } else {
            // TYPE_SPECIFIC
            if ($notification->getReads()->isEmpty()) {
                $usersUnread[] = $notification->getTargetUser();
            }
        }

        return $this->render('admin/notifications/detail.html.twig', [
            'notification' => $notification,
            'stats' => $stats,
            'usersRead' => $usersRead,
            'usersUnread' => $usersUnread,
        ]);
    }

    /**
     * Désactiver une notification
     */
    #[Route('/{id}/disable', name: 'admin_notifications_disable', methods: ['POST'])]
    public function disable(int $id): Response
    {
        $notification = $this->notificationRepo->find($id);
        if (!$notification) {
            throw $this->createNotFoundException();
        }

        $notification->setIsActive(false);
        $this->em->flush();

        $this->addFlash('success', $this->translator->trans('flash.notification.disabled'));
        return $this->redirectToRoute('admin_notifications_index');
    }

    /**
     * API: Récupère les notifications non lues pour l'utilisateur connecté
     */
    #[Route('/api/unread', name: 'api_notifications_unread', methods: ['GET'])]
    #[IsGranted(Permission::SOS_VIEW_ALERTS)]
    public function apiUnread(): JsonResponse
    {
        $user = $this->getUser();
        $notifications = $this->notificationRepo->findActiveForUser($user);

        $data = array_map(function (NotificationPush $n) {
            return [
                'id' => $n->getId(),
                'message' => $n->getMessage(),
                'niveau' => $n->getNiveau(),
                'createdAt' => $n->getCreatedAt()->format('Y-m-d H:i:s'),
            ];
        }, $notifications);

        return $this->json([
            'success' => true,
            'notifications' => $data,
        ]);
    }

    /**
     * API: Marquer une notification comme lue
     */
    #[Route('/api/{id}/mark-read', name: 'api_notifications_mark_read', methods: ['POST'])]
    #[IsGranted(Permission::SOS_VIEW_ALERTS)]
    public function apiMarkRead(int $id): JsonResponse
    {
        $user = $this->getUser();
        $notification = $this->notificationRepo->find($id);

        if (!$notification) {
            return $this->json(['success' => false, 'error' => 'Notification non trouvée'], 404);
        }

        // Vérifier si déjà lue
        if ($notification->isReadBy($user)) {
            return $this->json(['success' => true, 'message' => 'Déjà lue']);
        }

        $read = new NotificationPushRead();
        $read->setNotification($notification);
        $read->setUser($user);

        $this->em->persist($read);
        $this->em->flush();

        return $this->json(['success' => true]);
    }

    /**
     * API: Récupère l'URL Mercure pour l'abonnement SSE
     */
    #[Route('/api/mercure-url', name: 'api_notifications_mercure_url', methods: ['GET'])]
    #[IsGranted(Permission::SOS_VIEW_ALERTS)]
    public function apiMercureUrl(): JsonResponse
    {
        try {
            $mercureUrl = $_ENV['MERCURE_PUBLIC_URL'] ?? null;

            // Si Mercure n'est pas configuré, retourner success=false pour activer le fallback polling
            if (!$mercureUrl || $mercureUrl === 'http://localhost:3000/.well-known/mercure') {
                return $this->json([
                    'success' => false,
                    'error' => 'Mercure non disponible, utilisation du polling',
                    'fallback' => 'polling'
                ], 200); // 200 OK pour éviter les erreurs dans la console
            }

            // Générer un JWT pour l'abonnement
            $jwtSecret = $_ENV['MERCURE_JWT_SECRET'] ?? 'default_secret';

            $config = Configuration::forSymmetricSigner(
                new Sha256(),
                InMemory::plainText($jwtSecret)
            );

            $now = new \DateTimeImmutable();
            $token = $config->builder()
                ->issuedAt($now)
                ->canOnlyBeUsedAfter($now)
                ->expiresAt($now->modify('+1 hour'))
                ->withClaim('mercure', [
                    'subscribe' => ['notifications']
                ])
                ->getToken($config->signer(), $config->signingKey())
                ->toString();

            return $this->json([
                'success' => true,
                'url' => $mercureUrl,
                'token' => $token
            ]);
        } catch (\Exception $e) {
            // Retourner 200 pour activer le fallback polling
            return $this->json([
                'success' => false,
                'error' => 'Mercure non disponible, utilisation du polling',
                'fallback' => 'polling'
            ], 200);
        }
    }

    /**
     * Publie une notification sur Mercure
     */
    private function publishNotificationToMercure(NotificationPush $notification): void
    {
        try {
            $data = [
                'id' => $notification->getId(),
                'message' => $notification->getMessage(),
                'niveau' => $notification->getNiveau(),
                'createdAt' => $notification->getCreatedAt()->format('Y-m-d H:i:s'),
            ];

            $update = new Update(
                'notifications',
                json_encode($data)
            );

            $this->hub->publish($update);
        } catch (\Exception $e) {
            // Log l'erreur mais ne bloque pas la création
            error_log('Erreur Mercure: ' . $e->getMessage());
        }
    }
}
