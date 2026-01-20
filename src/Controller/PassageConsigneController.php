<?php

namespace App\Controller;

use App\Entity\PassageConsigne;
use App\Entity\ConsigneValidation;
use App\Form\PassageConsigneType;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

class PassageConsigneController extends AbstractController
{
    #[Route('/passage-consigne/new', name: 'passage_consigne_new')]
    #[IsGranted(Permission::CONSIGNE_CREATE)]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        SluggerInterface $slugger
    ): Response {
        $passageConsigne = new PassageConsigne();

        $form = $this->createForm(PassageConsigneType::class, $passageConsigne);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            $passageConsigne->setCreatedBy($this->getUser());

            /** @var UploadedFile[] $photos */
            $photos = $form->get('photos')->getData();

            $photoNames = [];

            if (!empty($photos)) {
                foreach ($photos as $photo) {
                    if (!$photo instanceof UploadedFile) {
                        continue;
                    }

                    $originalFilename = pathinfo(
                        $photo->getClientOriginalName(),
                        PATHINFO_FILENAME
                    );

                    $safeFilename = $slugger->slug($originalFilename);
                    $newFilename = $safeFilename . '-' . uniqid() . '.' . $photo->guessExtension();

                    $photo->move(
                        $this->getParameter('consignes_photos_dir'),
                        $newFilename
                    );

                    $photoNames[] = $newFilename;
                }
            }

            // 🔥 LIGNE CRITIQUE
            $passageConsigne->setPhotos($photoNames);

            $em->persist($passageConsigne);
            $em->flush();

            return $this->redirectToRoute('app_home');
        }

        return $this->render('home/form.html.twig', [
            'form' => $form,
        ]);
    }

    #[Route('/passage-consigne/{id}/validate', name: 'passage_consigne_validate', methods: ['POST'])]
    #[IsGranted(Permission::CONSIGNE_VALIDATE)]
    public function validate(
        PassageConsigne $consigne,
        Request $request,
        EntityManagerInterface $em
    ): JsonResponse {
        $user = $this->getUser();

        if (!$user) {
            return new JsonResponse(['error' => 'Non authentifié'], 401);
        }

        // Validation CSRF
        $data = json_decode($request->getContent(), true) ?? [];
        $csrfToken = $data['_token'] ?? $request->headers->get('X-CSRF-TOKEN');
        if (!$this->isCsrfTokenValid('validate_consigne_' . $consigne->getId(), $csrfToken)) {
            return new JsonResponse(['error' => 'Token CSRF invalide'], 403);
        }

        // Vérifier si l'utilisateur a déjà validé
        if ($consigne->isValidatedBy($user)) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Vous avez déjà validé cette consigne'
            ]);
        }

        // Créer la validation
        $validation = new ConsigneValidation();
        $validation->setUser($user);
        $validation->setConsigne($consigne);

        $em->persist($validation);
        $em->flush();

        // Retourner la liste mise à jour des validations
        $validations = [];
        foreach ($consigne->getValidations() as $v) {
            $validations[] = [
                'id' => $v->getId(),
                'user' => [
                    'id' => $v->getUser()->getId(),
                    'prenom' => $v->getUser()->getPrenom(),
                    'nom' => $v->getUser()->getNom(),
                    'avatar' => $v->getUser()->getAvatarName(),
                ],
                'validatedAt' => $v->getValidatedAt()->format('d/m/Y H:i'),
            ];
        }

        return new JsonResponse([
            'success' => true,
            'message' => 'Consigne validée',
            'validations' => $validations,
            'count' => count($validations),
        ]);
    }
}
