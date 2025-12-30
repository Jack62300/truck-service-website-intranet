<?php

namespace App\Controller;

use App\Entity\IncidentPhoto;
use App\Entity\IncidentReport;
use App\Form\IncidentReportType;
use App\Service\IncidentPhotoUploader;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class IncidentReportController extends AbstractController
{
    #[Route('/rapport/new', name: 'incident_report_new')]
    #[IsGranted('ROLE_USER')]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        IncidentPhotoUploader $uploader
    ): Response {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();

        $report = new IncidentReport();
        $report->setAuthor($user);
        $report->setIsFinalized(true);

        $form = $this->createForm(IncidentReportType::class, $report);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            /** @var \Symfony\Component\HttpFoundation\File\UploadedFile[]|null $files */
            $files = $form->get('photos')->getData();

            if ($files) {
                foreach ($files as $file) {
                    $filename = $uploader->upload($file);

                    $photo = new IncidentPhoto();
                    $photo->setFilename($filename);
                    $photo->setOriginalName($file->getClientOriginalName());

                    $report->addPhoto($photo);
                }
            }

            $em->persist($report);
            $em->flush();

            return $this->render('incident_report/success.html.twig', [
                'report' => $report,
            ]);
        }

        return $this->render('incident_report/new.html.twig', [
            'form' => $form->createView(),
            'authorFullName' => $user->getPrenom().' '.$user->getNom(),
        ]);
    }
}
