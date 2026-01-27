<?php

namespace App\Controller;

use App\Entity\DriverBan;
use App\Form\DriverBanType;
use App\Repository\DriverBanRepository;
use App\Security\Permission;
use App\Service\DriverBanPhotoUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/driver-ban')]
#[IsGranted(Permission::DRIVER_BAN_VIEW)]
class DriverBanController extends AbstractController
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {
    }

    /**
     * Liste publique de tous les chauffeurs bannis (approuvés et actifs)
     */
    #[Route('/list', name: 'driver_ban_public_list', methods: ['GET'])]
    public function publicList(DriverBanRepository $repo): Response
    {
        $activeBans = $repo->findActive();

        return $this->render('driver_ban/public_list.html.twig', [
            'bans' => $activeBans,
        ]);
    }

    /**
     * Liste des demandes de bannissement de l'utilisateur
     */
    #[Route('', name: 'driver_ban_index', methods: ['GET'])]
    public function index(DriverBanRepository $repo): Response
    {
        $user = $this->getUser();
        $bans = $repo->findByUser($user);

        return $this->render('driver_ban/index.html.twig', [
            'bans' => $bans,
        ]);
    }

    /**
     * Soumettre une nouvelle demande de bannissement
     */
    #[Route('/new', name: 'driver_ban_new', methods: ['GET', 'POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        DriverBanPhotoUploader $photoUploader
    ): Response {
        $ban = new DriverBan();
        $form = $this->createForm(DriverBanType::class, $ban);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $ban->setCreatedBy($this->getUser());

            // Validation: si durée est définie, l'unité doit aussi l'être
            if ($ban->getDuration() !== null && $ban->getDurationUnit() === null) {
                $this->addFlash('danger', $this->translator->trans('flash.driver_ban_duration_unit_required'));
                return $this->render('driver_ban/new.html.twig', [
                    'form' => $form,
                ]);
            }

            // Gestion de l'upload photo
            $photoFile = $form->get('photo')->getData();
            if ($photoFile) {
                $filename = $photoUploader->upload($photoFile);
                $ban->setPhotoFilename($filename);
            }

            $em->persist($ban);
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.driver_ban_submitted'));
            return $this->redirectToRoute('driver_ban_index');
        }

        return $this->render('driver_ban/new.html.twig', [
            'form' => $form,
        ]);
    }

    /**
     * Voir les détails d'un bannissement
     */
    #[Route('/{id}', name: 'driver_ban_show', methods: ['GET'])]
    public function show(DriverBan $ban): Response
    {
        // Vérifier que l'utilisateur est le créateur ou un admin
        if ($ban->getCreatedBy() !== $this->getUser() && !$this->isGranted(Permission::DRIVER_BAN_ADMIN)) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('driver_ban/show.html.twig', [
            'ban' => $ban,
        ]);
    }
}
