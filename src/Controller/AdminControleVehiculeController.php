<?php

namespace App\Controller;

use App\Entity\ControleVehicule;
use App\Repository\ControleVehiculeRepository;
use Knp\Snappy\Pdf;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request; // ✅ IMPORT MANQUANT
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/controle-vehicule')]
class AdminControleVehiculeController extends AbstractController
{
    #[Route('/', name: 'admin_controle_index')]
    public function index(ControleVehiculeRepository $repo): Response
    {
        return $this->render('admin_controle/index.html.twig', [
            'controles' => $repo->findLatest(200),
        ]);
    }

    #[Route('/{id}', name: 'admin_controle_show')]
    public function show(ControleVehicule $controle): Response
    {
        return $this->render('admin_controle/show.html.twig', [
            'controle' => $controle,
            'mode' => 'web',
        ]);
    }

    #[Route('/{id}/pdf', name: 'admin_controle_pdf')]
    public function pdf(
        ControleVehicule $controle,
        Pdf $pdf,
        Request $request
    ): Response {
        // URL absolue du site (ex: http://localhost)
        $baseUrl = $request->getSchemeAndHttpHost();

        $html = $this->renderView('admin_controle/pdf.html.twig', [
            'controle' => $controle,
            'baseUrl'  => $baseUrl,
            'mode'     => 'pdf',
        ]);

        return new Response(
            $pdf->getOutputFromHtml($html),
            200,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="controle-'.$controle->getId().'.pdf"',
            ]
        );
    }
}
