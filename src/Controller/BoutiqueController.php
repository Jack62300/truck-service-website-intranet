<?php

namespace App\Controller;

use App\Entity\Article;
use App\Entity\Commande;
use App\Entity\CommandeItem;
use App\Repository\ArticleRepository;
use App\Repository\CommandeRepository;
use App\Security\Permission;
use App\Service\CommandePdfService;
use App\Service\EmailNotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/boutique')]
#[IsGranted(Permission::BOUTIQUE_VIEW)]
class BoutiqueController extends AbstractController
{
    #[Route('', name: 'boutique_index')]
    public function index(ArticleRepository $articleRepo): Response
    {
        $articles = $articleRepo->findBy(['isActive' => true], ['createdAt' => 'DESC']);

        return $this->render('boutique/index.html.twig', [
            'articles' => $articles,
        ]);
    }

    #[Route('/mes-commandes', name: 'boutique_mes_commandes')]
    public function mesCommandes(CommandeRepository $commandeRepo): Response
    {
        $commandes = $commandeRepo->findBy(
            ['user' => $this->getUser()],
            ['createdAt' => 'DESC']
        );

        return $this->render('boutique/mes_commandes.html.twig', [
            'commandes' => $commandes,
        ]);
    }

    #[Route('/commander', name: 'boutique_commander', methods: ['POST'])]
    public function commander(
        Request $request,
        EntityManagerInterface $em,
        ArticleRepository $articleRepo,
        EmailNotificationService $emailService,
        CommandePdfService $pdfService
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);

        // Validation CSRF
        $csrfToken = $data['_token'] ?? $request->headers->get('X-CSRF-TOKEN');
        if (!$this->isCsrfTokenValid('boutique_commander', $csrfToken)) {
            return $this->json(['success' => false, 'message' => 'Token CSRF invalide'], 403);
        }

        if (empty($data['items'])) {
            return $this->json(['success' => false, 'message' => 'Panier vide'], 400);
        }

        // Validation des items
        foreach ($data['items'] as $item) {
            if (!isset($item['articleId']) || !is_numeric($item['articleId'])) {
                return $this->json(['success' => false, 'message' => 'ID article invalide'], 400);
            }
            if (!isset($item['quantite']) || !is_numeric($item['quantite']) || $item['quantite'] < 1 || $item['quantite'] > 100) {
                return $this->json(['success' => false, 'message' => 'Quantité invalide (1-100)'], 400);
            }
        }

        $commande = new Commande();
        $commande->setUser($this->getUser());
        $commande->setCommentaire($data['commentaire'] ?? null);

        foreach ($data['items'] as $item) {
            $article = $articleRepo->find($item['articleId']);
            if (!$article || !$article->isActive()) {
                continue;
            }

            $commandeItem = new CommandeItem();
            $commandeItem->setArticle($article);
            $commandeItem->setQuantite($item['quantite']);
            $commande->addItem($commandeItem);
        }

        if ($commande->getItems()->isEmpty()) {
            return $this->json(['success' => false, 'message' => 'Aucun article valide'], 400);
        }

        $em->persist($commande);
        $em->flush();

        // Envoyer l'email de notification avec le PDF
        try {
            $pdfContent = $pdfService->generatePdf($commande);
            $emailService->sendOrderValidationEmail(
                $commande->getId(),
                $commande->getUser()->getPrenom() . ' ' . $commande->getUser()->getNom(),
                $pdfContent
            );
        } catch (\Exception $e) {
            // Logger l'erreur mais ne pas bloquer la commande
            error_log("Erreur lors de l'envoi de l'email de commande: " . $e->getMessage());
        }

        return $this->json([
            'success' => true,
            'message' => 'Commande envoyée avec succès',
            'commandeId' => $commande->getId(),
        ]);
    }
}
