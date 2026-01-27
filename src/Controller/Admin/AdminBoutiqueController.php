<?php

namespace App\Controller\Admin;

use Exception;
use Dompdf\Dompdf;
use Dompdf\Options;
use App\Entity\Article;
use App\Entity\Commande;
use App\Security\Permission;
use App\Service\CommandePdfService;
use App\Repository\ArticleRepository;
use App\Repository\CommandeRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Service\EmailNotificationService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Contracts\Translation\TranslatorInterface;

#[Route('/admin/boutique')]
class AdminBoutiqueController extends AbstractController
{
    public function __construct(
        private TranslatorInterface $translator
    ) {}
    // ==================== GESTION ARTICLES ====================

    #[Route('/articles', name: 'admin_boutique_articles')]
    #[IsGranted(Permission::BOUTIQUE_ADMIN)]
    public function articles(ArticleRepository $articleRepo): Response
    {
        $articles = $articleRepo->findBy([], ['createdAt' => 'DESC']);

        return $this->render('admin/boutique/articles.html.twig', [
            'articles' => $articles,
        ]);
    }

    #[Route('/articles/nouveau', name: 'admin_boutique_article_new', methods: ['GET', 'POST'])]
    #[IsGranted(Permission::BOUTIQUE_ADMIN)]
    public function articleNew(Request $request, EntityManagerInterface $em, SluggerInterface $slugger): Response
    {
        if ($request->isMethod('POST')) {
            $article = new Article();
            $article->setNom($request->request->get('nom'));
            $article->setDescription($request->request->get('description'));
            $article->setReference($request->request->get('reference'));
            $article->setIsActive($request->request->get('isActive') === '1');

            // Upload photo
            $photoFile = $request->files->get('photo');
            if ($photoFile) {
                $originalFilename = pathinfo($photoFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename.'-'.uniqid().'.'.$photoFile->guessExtension();

                try {
                    $photoFile->move(
                        $this->getParameter('kernel.project_dir').'/public/uploads/articles',
                        $newFilename
                    );
                    $article->setPhoto($newFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', $this->translator->trans('flash.upload_error'));
                }
            }

            $em->persist($article);
            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.created'));
            return $this->redirectToRoute('admin_boutique_articles');
        }

        return $this->render('admin/boutique/article_form.html.twig', [
            'article' => null,
        ]);
    }

    #[Route('/articles/{id}/edit', name: 'admin_boutique_article_edit', methods: ['GET', 'POST'])]
    #[IsGranted(Permission::BOUTIQUE_ADMIN)]
    public function articleEdit(Article $article, Request $request, EntityManagerInterface $em, SluggerInterface $slugger): Response
    {
        if ($request->isMethod('POST')) {
            $article->setNom($request->request->get('nom'));
            $article->setDescription($request->request->get('description'));
            $article->setReference($request->request->get('reference'));
            $article->setIsActive($request->request->get('isActive') === '1');

            // Upload photo
            $photoFile = $request->files->get('photo');
            if ($photoFile) {
                $originalFilename = pathinfo($photoFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename.'-'.uniqid().'.'.$photoFile->guessExtension();

                try {
                    $photoFile->move(
                        $this->getParameter('kernel.project_dir').'/public/uploads/articles',
                        $newFilename
                    );

                    // Supprimer ancienne photo
                    if ($article->getPhoto()) {
                        $oldFile = $this->getParameter('kernel.project_dir').'/public/uploads/articles/'.$article->getPhoto();
                        if (file_exists($oldFile)) {
                            unlink($oldFile);
                        }
                    }

                    $article->setPhoto($newFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', $this->translator->trans('flash.upload_error'));
                }
            }

            $em->flush();

            $this->addFlash('success', $this->translator->trans('flash.updated'));
            return $this->redirectToRoute('admin_boutique_articles');
        }

        return $this->render('admin/boutique/article_form.html.twig', [
            'article' => $article,
        ]);
    }

    #[Route('/articles/{id}/delete', name: 'admin_boutique_article_delete', methods: ['POST'])]
    #[IsGranted(Permission::BOUTIQUE_ADMIN)]
    public function articleDelete(Article $article, EntityManagerInterface $em): Response
    {
        // Supprimer la photo
        if ($article->getPhoto()) {
            $photoFile = $this->getParameter('kernel.project_dir').'/public/uploads/articles/'.$article->getPhoto();
            if (file_exists($photoFile)) {
                unlink($photoFile);
            }
        }

        $em->remove($article);
        $em->flush();

        $this->addFlash('success', $this->translator->trans('flash.deleted'));
        return $this->redirectToRoute('admin_boutique_articles');
    }

    // ==================== GESTION COMMANDES ====================

    #[Route('/commandes', name: 'admin_boutique_commandes')]
    #[IsGranted(Permission::BOUTIQUE_ADMIN)]
    public function commandes(CommandeRepository $commandeRepo): Response
    {
        $commandes = $commandeRepo->findBy([], ['createdAt' => 'DESC']);

        return $this->render('admin/boutique/commandes.html.twig', [
            'commandes' => $commandes,
        ]);
    }

    #[Route('/commandes/{id}', name: 'admin_boutique_commande_detail')]
    #[IsGranted(Permission::BOUTIQUE_ADMIN)]
    public function commandeDetail(Commande $commande): Response
    {
        return $this->render('admin/boutique/commande_detail.html.twig', [
            'commande' => $commande,
        ]);
    }

    #[Route('/commandes/{id}/approve', name: 'admin_boutique_commande_approve', methods: ['POST'])]
    #[IsGranted(Permission::BOUTIQUE_ADMIN)]
    public function commandeApprove(Commande $commande, EntityManagerInterface $em, CommandePdfService $pdfService, EmailNotificationService $emailService,): Response
    {
        $commande->setStatus(Commande::STATUS_APPROVED);
        $commande->setValidatedAt(new \DateTimeImmutable());
        $commande->setValidatedBy($this->getUser());

        $em->flush();

        try {
            $pdfContent = $pdfService->generatePdf($commande);
            $emailService->sendOrderValidationEmail(
                $commande->getId(),
                $commande->getUser()->getPrenom() . ' ' . $commande->getUser()->getNom(),
                $pdfContent
            );
        } catch (Exception $e) {
            // Logger l'erreur mais ne pas bloquer la commande
            error_log("Erreur lors de l'envoi de l'email de commande: " . $e->getMessage());
        }

        $this->addFlash('success', $this->translator->trans('flash.order_approved'));
        return $this->redirectToRoute('admin_boutique_commandes');
    }

    #[Route('/commandes/{id}/reject', name: 'admin_boutique_commande_reject', methods: ['POST'])]
    #[IsGranted(Permission::BOUTIQUE_ADMIN)]
    public function commandeReject(Commande $commande, EntityManagerInterface $em): Response
    {
        $commande->setStatus(Commande::STATUS_REJECTED);
        $commande->setValidatedAt(new \DateTimeImmutable());
        $commande->setValidatedBy($this->getUser());

        $em->flush();

        $this->addFlash('success', $this->translator->trans('flash.order_rejected'));
        return $this->redirectToRoute('admin_boutique_commandes');
    }

    #[Route('/commandes/{id}/pdf', name: 'admin_boutique_commande_pdf')]
    #[IsGranted(Permission::BOUTIQUE_ADMIN)]
    public function commandePdf(Commande $commande): Response
    {
        $html = $this->renderView('admin/boutique/commande_pdf.html.twig', [
            'commande' => $commande,
        ]);

        $options = new Options();
        $options->set('defaultFont', 'Arial');
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return new Response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="commande-'.$commande->getId().'.pdf"',
        ]);
    }
}
