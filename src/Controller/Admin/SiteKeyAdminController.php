<?php

namespace App\Controller\Admin;

use App\Entity\Site;
use App\Entity\SiteKey;
use App\Form\SiteKeyType;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin/site-keys')]
#[IsGranted(Permission::SITE_EDIT)]
class SiteKeyAdminController extends AbstractController
{
    public function __construct(
        private readonly TranslatorInterface $translator
    ) {
    }
    #[Route('/new/{siteId}', name: 'admin_site_key_new')]
    public function new(int $siteId, Request $request, EntityManagerInterface $em): Response
    {
        $site = $em->getRepository(Site::class)->find($siteId);

        if (!$site) {
            throw $this->createNotFoundException('Site non trouvé');
        }

        $siteKey = new SiteKey();
        $siteKey->setSite($site);

        $form = $this->createForm(SiteKeyType::class, $siteKey);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($siteKey);
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.created'));

            return $this->redirectToRoute('admin_sites_show', ['id' => $site->getId()]);
        }

        return $this->render('admin/site_key/form.html.twig', [
            'form' => $form->createView(),
            'site' => $site,
            'title' => 'Ajouter une clé',
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_site_key_edit')]
    public function edit(SiteKey $siteKey, Request $request, EntityManagerInterface $em): Response
    {
        $form = $this->createForm(SiteKeyType::class, $siteKey);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.updated'));

            return $this->redirectToRoute('admin_sites_show', ['id' => $siteKey->getSite()->getId()]);
        }

        return $this->render('admin/site_key/form.html.twig', [
            'form' => $form->createView(),
            'site' => $siteKey->getSite(),
            'title' => 'Modifier la clé',
        ]);
    }

    #[Route('/{id}/delete', name: 'admin_site_key_delete', methods: ['POST'])]
    public function delete(SiteKey $siteKey, Request $request, EntityManagerInterface $em): Response
    {
        $siteId = $siteKey->getSite()->getId();

        if (!$this->isCsrfTokenValid('delete_site_key_' . $siteKey->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        $em->remove($siteKey);
        $em->flush();

        $this->addFlash('success', $this->translator->trans('flash.deleted'));

        return $this->redirectToRoute('admin_sites_show', ['id' => $siteId]);
    }
}
