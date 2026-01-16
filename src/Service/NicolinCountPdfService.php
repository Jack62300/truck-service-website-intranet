<?php

namespace App\Service;

use App\Entity\NicolinCount;
use Dompdf\Dompdf;
use Dompdf\Options;
use Twig\Environment;

class NicolinCountPdfService
{
    public function __construct(
        private Environment $twig
    ) {}

    /**
     * Génère le PDF d'un comptage Nicolin
     */
    public function generatePdf(NicolinCount $count): string
    {
        $html = $this->twig->render('admin/nicolin_count/pdf.html.twig', [
            'count' => $count,
        ]);

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * Génère le nom de fichier pour le PDF
     */
    public function generateFilename(NicolinCount $count): string
    {
        return sprintf(
            'comptage_nicolin_S%02d_%d_%s.pdf',
            $count->getWeek(),
            $count->getYear(),
            $count->getCountDate()->format('Y-m-d')
        );
    }
}
