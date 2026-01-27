<?php

namespace App\Controller\Admin;

use App\Entity\WorkShiftConfig;
use App\Form\Admin\WorkShiftConfigType;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\WorkShiftConfigRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin/settings')]
#[IsGranted(Permission::ADMIN_SETTINGS)]
class SettingsController extends AbstractController
{
    public function __construct(
        private readonly TranslatorInterface $translator,
    ) {}

    #[Route('/shifts', name: 'admin_settings_shifts', methods: ['GET','POST'])]
    public function shifts(
        Request $request,
        WorkShiftConfigRepository $repo,
        EntityManagerInterface $em
    ): Response {
        $this->denyAccessUnlessGranted(Permission::ADMIN_SETTINGS);

        $config = $repo->getSingleton() ?? (new WorkShiftConfig());
        $form = $this->createForm(WorkShiftConfigType::class, $config);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($config->getId() === null) {
                $em->persist($config);
            }
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.updated'));
            return $this->redirectToRoute('admin_settings_shifts');
        }

        return $this->render('admin/settings/shifts.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
