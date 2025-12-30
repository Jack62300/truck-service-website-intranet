<?php

namespace App\Controller;

use App\Entity\Key;
use App\Form\KeyLoanType;
use App\Repository\KeyRepository; // ✅ BON USE
use App\Service\KeyLoanManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/cles')]
#[IsGranted('ROLE_USER')]
class KeyController extends AbstractController
{
    #[Route('', name: 'key_index')]
    public function index(KeyRepository $repo): Response
    {
        return $this->render('key/index.html.twig', [
            'keys' => $repo->findAllWithActiveLoan(),
        ]);
    }

    #[Route('/modal/{id}', name: 'key_loan_modal')]
    public function loanModal(Key $key): Response
    {
        return $this->render('key/_loan_modal.html.twig', [
            'key' => $key,
            'form' => $this->createForm(KeyLoanType::class)->createView(),
        ]);
    }

    #[Route('/{id}/loan', name: 'key_loan', methods: ['POST'])]
    public function loan(
        Key $key,
        Request $request,
        KeyLoanManager $manager
    ): JsonResponse {
        $form = $this->createForm(KeyLoanType::class);
        $form->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Formulaire invalide',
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
    }

    #[Route('/{id}/return', name: 'key_return', methods: ['POST'])]
    public function returnKey(
        Key $key,
        KeyLoanManager $manager
    ): JsonResponse {
        $manager->restitute($key, $this->getUser());

        return new JsonResponse(['success' => true]);
    }
}
