<?php

namespace App\Service;

use App\Entity\BonIntervention;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\Filesystem\Filesystem;
use Twig\Environment;

class BonInterventionPdfService
{
    private string $uploadDir;

    public function __construct(
        private Environment $twig,
        private Filesystem $filesystem,
        string $projectDir
    ) {
        $this->uploadDir = $projectDir . '/public/uploads/bons_intervention';
    }

    /**
     * Generate PDF content for a bon d'intervention
     */
    public function generatePdf(BonIntervention $bon): string
    {
        $html = $this->twig->render('admin/bon_intervention/pdf.html.twig', [
            'bon' => $bon,
        ]);

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $options->set('chroot', realpath($this->uploadDir . '/../..'));

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf->output();
    }

    /**
     * Generate and save PDF file
     */
    public function generateAndSavePdf(BonIntervention $bon): string
    {
        // Ensure directory exists
        if (!$this->filesystem->exists($this->uploadDir)) {
            $this->filesystem->mkdir($this->uploadDir, 0755);
        }

        $filename = $this->generateFilename($bon);
        $filepath = $this->uploadDir . '/' . $filename;

        $pdfContent = $this->generatePdf($bon);
        file_put_contents($filepath, $pdfContent);

        return $filename;
    }

    /**
     * Generate filename for the PDF
     */
    public function generateFilename(BonIntervention $bon): string
    {
        return sprintf(
            '%s_%s.pdf',
            $bon->getReference(),
            $bon->getDate()->format('Y-m-d')
        );
    }

    /**
     * Get full path to a saved PDF
     */
    public function getPdfPath(BonIntervention $bon): ?string
    {
        if (!$bon->getPdfFilename()) {
            return null;
        }

        $path = $this->uploadDir . '/' . $bon->getPdfFilename();

        return $this->filesystem->exists($path) ? $path : null;
    }

    /**
     * Get public URL for the PDF
     */
    public function getPdfUrl(BonIntervention $bon): ?string
    {
        if (!$bon->getPdfFilename()) {
            return null;
        }

        return '/uploads/bons_intervention/' . $bon->getPdfFilename();
    }

    /**
     * Delete saved PDF file
     */
    public function deletePdf(BonIntervention $bon): void
    {
        $path = $this->getPdfPath($bon);

        if ($path && $this->filesystem->exists($path)) {
            $this->filesystem->remove($path);
        }
    }
}
