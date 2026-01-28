<?php

namespace App\Controller\Admin;

use App\Entity\BlockageType;
use App\Repository\BlockageTypeRepository;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/blockage-types')]
#[IsGranted(Permission::ADMIN_DASHBOARD)]
class BlockageTypeAdminController extends AbstractController
{
    #[Route('', name: 'admin_blockage_type_index', methods: ['GET'])]
    public function index(BlockageTypeRepository $repo): Response
    {
        return $this->render('admin/blockage_type/index.html.twig', [
            'types' => $repo->findBy([], ['name' => 'ASC']),
        ]);
    }

    #[Route('/new', name: 'admin_blockage_type_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $em): Response
    {
        if ($request->isMethod('POST')) {
            $name = trim($request->request->get('name', ''));
            if ($name === '') {
                $this->addFlash('danger', 'Le nom du type est obligatoire.');
                return $this->redirectToRoute('admin_blockage_type_new');
            }

            $type = new BlockageType();
            $type->setName($name);
            $em->persist($type);
            $em->flush();

            $this->addFlash('success', 'Type de blocage ajouté.');
            return $this->redirectToRoute('admin_blockage_type_index');
        }

        return $this->render('admin/blockage_type/form.html.twig', [
            'type' => null,
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_blockage_type_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, BlockageType $type, EntityManagerInterface $em): Response
    {
        if ($request->isMethod('POST')) {
            $name = trim($request->request->get('name', ''));
            if ($name === '') {
                $this->addFlash('danger', 'Le nom du type est obligatoire.');
                return $this->redirectToRoute('admin_blockage_type_edit', ['id' => $type->getId()]);
            }

            $type->setName($name);
            $em->flush();

            $this->addFlash('success', 'Type de blocage modifié.');
            return $this->redirectToRoute('admin_blockage_type_index');
        }

        return $this->render('admin/blockage_type/form.html.twig', [
            'type' => $type,
        ]);
    }

    #[Route('/{id}/toggle', name: 'admin_blockage_type_toggle', methods: ['POST'])]
    public function toggle(Request $request, BlockageType $type, EntityManagerInterface $em): Response
    {
        $token = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('toggle_blockage_type_' . $type->getId(), $token)) {
            $this->addFlash('danger', 'Token CSRF invalide.');
            return $this->redirectToRoute('admin_blockage_type_index');
        }

        $type->setIsActive(!$type->isActive());
        $em->flush();

        $status = $type->isActive() ? 'activé' : 'désactivé';
        $this->addFlash('success', "Type de blocage {$status}.");
        return $this->redirectToRoute('admin_blockage_type_index');
    }
}
