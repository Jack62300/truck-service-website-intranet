<?php

namespace App\Controller\Admin;

use App\Entity\WorkShiftConfig;
use App\Form\Admin\WorkShiftConfigType;
use App\Repository\WorkShiftConfigRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/settings')]
class SettingsController extends AbstractController
{
    #[Route('/shifts', name: 'admin_settings_shifts', methods: ['GET','POST'])]
    public function shifts(
        Request $request,
        WorkShiftConfigRepository $repo,
        EntityManagerInterface $em
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_ADMIN');

        $config = $repo->getSingleton() ?? (new WorkShiftConfig());
        $form = $this->createForm(WorkShiftConfigType::class, $config);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($config->getId() === null) {
                $em->persist($config);
            }
            $em->flush();

            $this->addFlash('success', 'Configuration horaires mise à jour.');
            return $this->redirectToRoute('admin_settings_shifts');
        }

        return $this->render('admin/settings/shifts.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}
