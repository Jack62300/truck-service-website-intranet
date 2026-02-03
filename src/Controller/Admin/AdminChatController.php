<?php

namespace App\Controller\Admin;

use App\Entity\AdminChatMessage;
use App\Repository\AdminChatMessageRepository;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/chat')]
#[IsGranted(Permission::ADMIN_DASHBOARD)]
class AdminChatController extends AbstractController
{
    public function __construct(
        private readonly AdminChatMessageRepository $chatRepo,
        private readonly EntityManagerInterface $em,
        private readonly ?HubInterface $mercureHub = null,
    ) {}

    /**
     * Récupère les messages récents ou nouveaux messages (polling AJAX)
     */
    #[Route('/messages', name: 'admin_chat_messages', methods: ['GET'])]
    public function getMessages(Request $request): JsonResponse
    {
        $lastId = $request->query->getInt('lastId', 0);

        if ($lastId > 0) {
            // Polling: récupère uniquement les nouveaux messages
            $messages = $this->chatRepo->findMessagesAfterId($lastId);
        } else {
            // Chargement initial: récupère les 50 derniers messages
            $messages = array_reverse($this->chatRepo->findRecentMessages(50));
        }

        $data = array_map(function (AdminChatMessage $msg) {
            $author = $msg->getAuthor();
            return [
                'id' => $msg->getId(),
                'message' => $msg->getMessage(),
                'authorName' => $author->getPrenom() . ' ' . $author->getNom(),
                'authorAvatar' => $author->getAvatarName()
                    ? '/uploads/avatars/' . $author->getAvatarName()
                    : '/images/avatar-default.png',
                'createdAt' => $msg->getCreatedAt()->format('Y-m-d H:i:s'),
                'isCurrentUser' => $author->getId() === $this->getUser()?->getId(),
            ];
        }, $messages);

        return $this->json([
            'success' => true,
            'messages' => $data,
        ]);
    }

    /**
     * Envoie un nouveau message
     */
    #[Route('/send', name: 'admin_chat_send', methods: ['POST'])]
    public function sendMessage(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $messageText = trim($data['message'] ?? '');

        if (empty($messageText)) {
            return $this->json([
                'success' => false,
                'error' => 'Le message ne peut pas être vide',
            ], 400);
        }

        if (strlen($messageText) > 1000) {
            return $this->json([
                'success' => false,
                'error' => 'Le message est trop long (max 1000 caractères)',
            ], 400);
        }

        $user = $this->getUser();
        if (!$user) {
            return $this->json([
                'success' => false,
                'error' => 'Utilisateur non authentifié',
            ], 401);
        }

        $message = new AdminChatMessage();
        $message->setAuthor($user);
        $message->setMessage($messageText);

        $this->em->persist($message);
        $this->em->flush();

        $messageData = [
            'id' => $message->getId(),
            'message' => $message->getMessage(),
            'authorId' => $user->getId(),
            'authorName' => $user->getPrenom() . ' ' . $user->getNom(),
            'authorAvatar' => $user->getAvatarName()
                ? '/uploads/avatars/' . $user->getAvatarName()
                : '/images/avatar-default.png',
            'createdAt' => $message->getCreatedAt()->format('Y-m-d H:i:s'),
        ];

        // Publish to Mercure if available
        if ($this->mercureHub) {
            try {
                $update = new Update(
                    'admin-chat',
                    json_encode(['type' => 'new_message', 'data' => $messageData]),
                    private: true
                );
                $this->mercureHub->publish($update);
            } catch (\Throwable $e) {
                // Mercure not available, fallback to polling
            }
        }

        return $this->json([
            'success' => true,
            'message' => array_merge($messageData, ['isCurrentUser' => true]),
        ]);
    }

    /**
     * Nettoie les anciens messages (à exécuter via CRON ou manuellement)
     */
    #[Route('/cleanup', name: 'admin_chat_cleanup', methods: ['POST'])]
    #[IsGranted(Permission::ADMIN_SETTINGS)]
    public function cleanup(): JsonResponse
    {
        $deleted = $this->chatRepo->cleanOldMessages(1000);

        return $this->json([
            'success' => true,
            'deleted' => $deleted,
        ]);
    }

    /**
     * Get Mercure hub URL for WebSocket connection
     */
    #[Route('/mercure-config', name: 'admin_chat_mercure_config', methods: ['GET'])]
    public function getMercureConfig(): JsonResponse
    {
        $mercureUrl = $_ENV['MERCURE_PUBLIC_URL'] ?? null;

        return $this->json([
            'enabled' => $mercureUrl !== null && $this->mercureHub !== null,
            'url' => $mercureUrl,
            'topic' => 'admin-chat',
            'userId' => $this->getUser()?->getId(),
        ]);
    }
}
