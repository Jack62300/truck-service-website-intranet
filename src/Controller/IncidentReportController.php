<?php

namespace App\Controller;

use App\Entity\IncidentPhoto;
use App\Entity\IncidentReport;
use App\Form\IncidentReportType;
use App\Security\Permission;
use App\Service\ActionLoggerService;
use App\Service\EmailNotificationService;
use App\Service\IncidentPhotoUploader;
use App\Service\MainLogManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class IncidentReportController extends AbstractController
{
    #[Route('/rapport/new', name: 'incident_report_new')]
    #[IsGranted(Permission::INCIDENT_CREATE)]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        IncidentPhotoUploader $uploader,
        MainLogManager $mainLogManager,
        ActionLoggerService $actionLogger,
        EmailNotificationService $emailService
    ): Response {
        /** @var \App\Entity\User $user */
        $user = $this->getUser();
        if (!$user) {
            throw $this->createAccessDeniedException();
        }

        // Création du rapport
        $report = new IncidentReport();
        $report->setAuthor($user);
        $report->setIsFinalized(true);

        $form = $this->createForm(IncidentReportType::class, $report);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {

            /** @var \Symfony\Component\HttpFoundation\File\UploadedFile[]|null $files */
            $files = $form->get('photos')->getData();

            // Upload photos (optionnel)
            if (!empty($files)) {
                foreach ($files as $file) {
                    $filename = $uploader->upload($file);

                    $photo = new IncidentPhoto();
                    $photo->setFilename($filename);
                    $photo->setOriginalName($file->getClientOriginalName());

                    $report->addPhoto($photo);
                }
            }

            // Persist du rapport
            $em->persist($report);
            $em->flush(); // ⬅️ le rapport existe réellement ici (ID OK)

            // =========================
            // AJOUT AUTOMATIQUE À LA MAIN COURANTE
            // =========================
            $mainLog = $mainLogManager->getOrCreateCurrentMainLog($user);

            $description = sprintf(
                "[RAPPORT #%d] %s\n%s",
                $report->getId(),
                $report->getTitle(),
                trim($report->getDescription())
            );

            $mainLogManager->addEntry(
                $mainLog,
                $user,
                $description,
                true,        // entrée automatique
                $report      // lien vers le rapport
            );

            // Logger l'action
            $actionLogger->logCreate(
                'IncidentReport',
                $report->getId(),
                "Création d'un rapport d'incident : {$report->getTitle()}"
            );

            // Préparer les photos pour l'email
            $uploadDir = $this->getParameter('kernel.project_dir') . '/public/uploads/incidents/';
            $photoFiles = [];
            foreach ($report->getPhotos() as $photo) {
                $photoFiles[] = [
                    'path' => $uploadDir . $photo->getFilename(),
                    'filename' => $photo->getOriginalName() ?: $photo->getFilename(),
                ];
            }

            // Envoyer email de notification
            try {
                $result = $emailService->sendIncidentEmail(
                    $report->getId(),
                    $report->getLocation() ?? 'Non spécifié',
                    $report->getSeverity() ?? 'non-définie',
                    $report->getDescription(),
                    $photoFiles
                );
                if (!$result) {
                    error_log("Email incident #{$report->getId()}: Aucun contact 'incidents' actif trouvé");
                } else {
                    error_log("Email incident #{$report->getId()}: Email mis en file d'attente avec succès");
                }
            } catch (\Exception $e) {
                error_log("Erreur lors de l'envoi de l'email d'incident #{$report->getId()}: " . $e->getMessage());
            }

            // Page de succès
            return $this->render('incident_report/success.html.twig', [
                'report' => $report,
            ]);
        }

        // Affichage formulaire
        return $this->render('incident_report/new.html.twig', [
            'form' => $form->createView(),
            'authorFullName' => $user->getPrenom().' '.$user->getNom(),
        ]);
    }
}
