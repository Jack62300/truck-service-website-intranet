<?php

namespace App\Controller;

use App\Entity\Key;
use App\Form\KeyLoanType;
use App\Repository\KeyRepository;
use App\Security\Permission;
use App\Service\KeyLoanManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/cles')]
class KeyController extends AbstractController
{
    #[Route('', name: 'key_index')]
    #[IsGranted(Permission::KEY_VIEW)]
    public function index(KeyRepository $repo): Response
    {
        return $this->render('key/index.html.twig', [
            'keys' => $repo->findAllWithActiveLoan(),
        ]);
    }

    #[Route('/modal/{id}', name: 'key_loan_modal')]
    #[IsGranted(Permission::KEY_LOAN)]
    public function loanModal(Key $key): Response
    {
        return $this->render('key/_loan_modal.html.twig', [
            'key' => $key,
            'form' => $this->createForm(KeyLoanType::class)->createView(),
        ]);
    }

    #[Route('/{id}/loan', name: 'key_loan', methods: ['POST'])]
    #[IsGranted(Permission::KEY_LOAN)]
    public function loan(
        Key $key,
        Request $request,
        KeyLoanManager $manager
    ): JsonResponse {
        try {
            $form = $this->createForm(KeyLoanType::class);
            $form->handleRequest($request);

            if (!$form->isSubmitted()) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Formulaire non soumis. Veuillez réessayer.',
                ], 400);
            }

            if (!$form->isValid()) {
                $errors = [];
                foreach ($form->getErrors(true) as $error) {
                    $errors[] = $error->getMessage();
                }
                return new JsonResponse([
                    'success' => false,
                    'message' => $errors ? implode(', ', $errors) : 'Formulaire invalide',
                ], 400);
            }

            $data = $form->getData();

            $manager->loan(
                $key,
                $this->getUser(),
                $data['borrowerName'],
                $data['plateOrService']
            );

            return new JsonResponse(['success' => true]);
        } catch (\RuntimeException $e) {
            return new JsonResponse([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Erreur serveur: ' . $e->getMessage(),
            ], 500);
        }
    }

    #[Route('/{id}/return', name: 'key_return', methods: ['POST'])]
    #[IsGranted(Permission::KEY_RETURN)]
    public function returnKey(
        Key $key,
        Request $request,
        KeyLoanManager $manager
    ): JsonResponse {
        // Pas de validation CSRF pour les requêtes AJAX avec header X-Requested-With
        // (protection suffisante contre CSRF car les navigateurs n'envoient pas ce header en cross-origin)
        if ($request->headers->get('X-Requested-With') !== 'XMLHttpRequest') {
            return new JsonResponse(['success' => false, 'message' => 'Requête invalide'], 400);
        }

        $manager->restitute($key, $this->getUser());

        return new JsonResponse(['success' => true]);
    }
}
