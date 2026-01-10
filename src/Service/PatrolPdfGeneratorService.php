<?php

namespace App\Service;

use App\Entity\Checkpoint;
use App\Repository\CheckpointRepository;
use Knp\Snappy\Pdf;
use Twig\Environment;

class PatrolPdfGeneratorService
{
    public function __construct(
        private readonly Environment $twig,
        private readonly Pdf $pdf,
        private readonly QrCodeGeneratorService $qrGenerator
    ) {
    }

    /**
     * Generate PDF with single QR code (A4)
     */
    public function generateQrSingle(Checkpoint $checkpoint): string
    {
        $qrImage = $this->qrGenerator->generateQrCodeImage($checkpoint, 400);

        $html = $this->twig->render('patrol/pdf/qr_single.html.twig', [
            'checkpoint' => $checkpoint,
            'qrImage' => $qrImage,
        ]);

        return $this->pdf->getOutputFromHtml($html, [
            'encoding' => 'utf-8',
            'page-size' => 'A4',
            'margin-top' => 20,
            'margin-bottom' => 20,
            'margin-left' => 20,
            'margin-right' => 20,
        ]);
    }

    /**
     * Generate PDF with QR code and instructions (A4)
     */
    public function generateQrWithInstructions(Checkpoint $checkpoint): string
    {
        $qrImage = $this->qrGenerator->generateQrCodeImage($checkpoint, 300);

        $html = $this->twig->render('patrol/pdf/qr_instructions.html.twig', [
            'checkpoint' => $checkpoint,
            'qrImage' => $qrImage,
        ]);

        return $this->pdf->getOutputFromHtml($html, [
            'encoding' => 'utf-8',
            'page-size' => 'A4',
            'margin-top' => 20,
            'margin-bottom' => 20,
            'margin-left' => 20,
            'margin-right' => 20,
        ]);
    }

    /**
     * Generate PDF sheet with multiple QR codes (2x3 grid)
     */
    public function generateQrSheet(array $checkpoints): string
    {
        // Prepare checkpoint data with QR images
        $checkpointData = [];
        foreach ($checkpoints as $checkpoint) {
            if ($checkpoint->getQrToken()) {
                $checkpointData[] = [
                    'checkpoint' => $checkpoint,
                    'qrImage' => $this->qrGenerator->generateQrCodeImage($checkpoint, 200),
                ];
            }
        }

        $html = $this->twig->render('patrol/pdf/qr_sheet.html.twig', [
            'checkpointData' => $checkpointData,
        ]);

        return $this->pdf->getOutputFromHtml($html, [
            'encoding' => 'utf-8',
            'page-size' => 'A4',
            'margin-top' => 10,
            'margin-bottom' => 10,
            'margin-left' => 10,
            'margin-right' => 10,
        ]);
    }
}
