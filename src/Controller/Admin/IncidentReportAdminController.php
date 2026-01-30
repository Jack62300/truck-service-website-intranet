<?php

namespace App\Controller\Admin;

use App\Entity\IncidentReport;
use App\Repository\IncidentReportRepository;
use App\Security\Permission;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;



#[Route('/admin/rapports')]
#[IsGranted(Permission::INCIDENT_ADMIN_VIEW)]
class IncidentReportAdminController extends AbstractController
{
    #[Route('', name: 'admin_incident_report_index', methods: ['GET'])]
    public function index(IncidentReportRepository $repo): Response
    {
        return $this->render('admin/incident_report/index.html.twig', [
            'reports' => $repo->findLatest(200),
        ]);
    }

    #[Route('/{id}', name: 'admin_incident_report_show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(IncidentReport $report): Response
    {
        return $this->render('admin/incident_report/show.html.twig', [
            'report' => $report,
        ]);
    }

   #[Route('/{id}/pdf', name: 'admin_incident_report_pdf')]
    public function pdf(IncidentReport $report): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $publicDir  = realpath($projectDir . '/public');

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);

        // 🔥 POINT CRITIQUE 🔥
        // Autorise Dompdf à lire UNIQUEMENT le dossier /public
        $options->setChroot($publicDir);

        $dompdf = new Dompdf($options);

        $html = $this->renderView('admin/incident_report/pdf.html.twig', [
            'report' => $report,
            'publicDir' => $publicDir,
        ]);

        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return new Response(
            $dompdf->output(),
            200,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="rapport_'.$report->getId().'.pdf"',
            ]
        );
    }

    #[Route('/{id}/pre-plainte', name: 'admin_incident_report_pre_complaint', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function preComplaint(IncidentReport $report): Response
    {
        $projectDir = $this->getParameter('kernel.project_dir');
        $publicDir  = realpath($projectDir . '/public');

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->setChroot($publicDir);

        $dompdf = new Dompdf($options);

        $html = $this->renderView('admin/incident_report/pre_complaint_pdf.html.twig', [
            'report' => $report,
            'companyName' => 'TWV - Trans Vannes Voyageurs',
            'companyAddress' => 'À compléter',
            'companyPhone' => 'À compléter',
        ]);

        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return new Response(
            $dompdf->output(),
            200,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="pre_plainte_rapport_'.$report->getId().'.pdf"',
            ]
        );
    }
}
