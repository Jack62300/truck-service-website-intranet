<?php

namespace App\Service;

use App\Entity\Commande;
use Dompdf\Dompdf;
use Dompdf\Options;
use Twig\Environment;

class CommandePdfService
{
    public function __construct(
        private Environment $twig
    ) {}

    /**
     * Génère le PDF d'une commande
     */
    public function generatePdf(Commande $commande): string
    {
        $html = $this->twig->render('admin/boutique/commande_pdf.html.twig', [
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

        return $dompdf->output();
    }
}
