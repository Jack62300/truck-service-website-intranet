<?php

namespace App\Controller;

use App\Entity\PassageConsigne;
use App\Form\PassageConsigneType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

class PassageConsigneController extends AbstractController
{
    #[Route('/passage-consigne/new', name: 'passage_consigne_new')]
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
}
