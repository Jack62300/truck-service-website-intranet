<?php

namespace App\Service;

use App\Entity\TaskBoard;
use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\Filesystem\Filesystem;
use Twig\Environment;

class TaskPdfGenerator
{
    private Dompdf $dompdf;

    public function __construct(
        private Environment $twig,
        private string $projectDir,
    ) {
        $options = new Options();
        $options->set('isRemoteEnabled', true);

        $this->dompdf = new Dompdf($options);
    }

    /**
     * Génère un PDF et retourne le chemin ABSOLU du fichier.
     */
    public function generate(TaskBoard $board): string
    {
        $html = $this->twig->render('pdf/task_board.html.twig', [
            'board' => $board,
        ]);

        $this->dompdf->loadHtml($html, 'UTF-8');
        $this->dompdf->setPaper('A4', 'portrait');
        $this->dompdf->render();

        $outDir = $this->projectDir . '/public/uploads/boards';
        (new Filesystem())->mkdir($outDir);

        $filename = sprintf(
            'board_%s_%s_%d.pdf',
            $board->getBoardDate()->format('Ymd'),
            strtolower($board->getShift()),
            $board->getId()
        );

        $path = $outDir . '/' . $filename;
        file_put_contents($path, $this->dompdf->output());

        return $path;
    }
}
