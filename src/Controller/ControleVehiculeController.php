<?php

namespace App\Controller;

use App\Entity\ControleItemResultat;
use App\Entity\ControleVehicule;
use App\Form\ControleVehiculeType;
use App\Repository\ControleItemRepository;
use App\Repository\ControleVehiculeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/controle-vehicule')]
class ControleVehiculeController extends AbstractController
{
    #[Route('/', name: 'controle_index', methods: ['GET'])]
    public function index(ControleVehiculeRepository $repo): Response
    {
        return $this->render('controle/index.html.twig', [
            'controles' => $repo->findLatest(50),
        ]);
    }

    #[Route('/new', name: 'controle_new', methods: ['GET','POST'])]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        ControleItemRepository $itemRepo,
        SluggerInterface $slugger
    ): Response {
        $controle = new ControleVehicule();

        foreach ($itemRepo->findActifsOrdered() as $item) {
            $r = new ControleItemResultat();
            $r->setItem($item)->setOk(true);
            $controle->addResultat($r);
        }

        $form = $this->createForm(ControleVehiculeType::class, $controle);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            /** @var UploadedFile[] $photos */
            $photos = $form->get('photos')->getData();

            if ($photos) {
                $uploadedPhotos = [];
                foreach ($photos as $photo) {
                    if ($photo instanceof UploadedFile) {
                        $safeName = $slugger->slug(pathinfo($photo->getClientOriginalName(), PATHINFO_FILENAME));
                        $fileName = $safeName.'-'.uniqid().'.'.$photo->guessExtension();

                        $photo->move(
                            $this->getParameter('controle_images_directory'),
                            $fileName
                        );

                        $uploadedPhotos[] = $fileName;
                    }
                }

                // Merge with existing photos
                $existingPhotos = $controle->getPhotos();
                $controle->setPhotos(array_merge($existingPhotos, $uploadedPhotos));
            }

            $em->persist($controle);
            $em->flush();

            return $this->redirectToRoute('controle_show', ['id' => $controle->getId()]);
        }

        return $this->render('controle/form.html.twig', [
            'form' => $form,
            'controle' => $controle,
            'mode' => 'new',
        ]);
    }

    #[Route('/{id}', name: 'controle_show', methods: ['GET'])]
    public function show(ControleVehicule $controle): Response
    {
        return $this->render('controle/show.html.twig', [
            'controle' => $controle,
            'mode' => 'web',
        ]);
    }

    #[Route('/{id}/edit', name: 'controle_edit', methods: ['GET','POST'])]
    public function edit(
        Request $request,
        ControleVehicule $controle,
        EntityManagerInterface $em,
        SluggerInterface $slugger
    ): Response {
        if ($controle->isValide()) {
            throw $this->createAccessDeniedException('Contrôle validé');
        }

        $form = $this->createForm(ControleVehiculeType::class, $controle);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            /** @var UploadedFile[] $photos */
            $photos = $form->get('photos')->getData();

            if ($photos) {
                $uploadedPhotos = [];
                foreach ($photos as $photo) {
                    if ($photo instanceof UploadedFile) {
                        $safeName = $slugger->slug(pathinfo($photo->getClientOriginalName(), PATHINFO_FILENAME));
                        $fileName = $safeName.'-'.uniqid().'.'.$photo->guessExtension();

                        $photo->move(
                            $this->getParameter('controle_images_directory'),
                            $fileName
                        );

                        $uploadedPhotos[] = $fileName;
                    }
                }

                // Merge with existing photos (max 10 total)
                $existingPhotos = $controle->getPhotos();
                $allPhotos = array_merge($existingPhotos, $uploadedPhotos);
                $controle->setPhotos(array_slice($allPhotos, 0, 10));
            }

            $em->flush();

            return $this->redirectToRoute('controle_show', ['id' => $controle->getId()]);
        }

        return $this->render('controle/form.html.twig', [
            'form' => $form,
            'controle' => $controle,
            'mode' => 'edit',
        ]);
    }

    #[Route('/{id}/valider', name: 'controle_valider', methods: ['POST'])]
    public function valider(
        Request $request,
        ControleVehicule $controle,
        EntityManagerInterface $em
    ): Response {
        if (!$this->isCsrfTokenValid('valider_'.$controle->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException();
        }

        if ($controle->isValide()) {
            throw $this->createAccessDeniedException();
        }

        $controle->setValide(true);
        $em->flush();

        return $this->redirectToRoute('controle_show', [
            'id' => $controle->getId()
        ]);
    }
}
