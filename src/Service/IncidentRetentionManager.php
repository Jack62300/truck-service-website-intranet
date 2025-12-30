<?php

namespace App\Service;

use App\Entity\IncidentReport;
use App\Repository\IncidentReportRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Filesystem\Filesystem;

class IncidentRetentionManager
{
    public function __construct(
        private readonly IncidentReportRepository $reportRepository,
        private readonly EntityManagerInterface $em,
        private readonly string $photosDir,
        private readonly Filesystem $fs = new Filesystem(),
    ) {}

    public function purge(\DateTimeImmutable $before, int $batchSize, bool $dryRun): array
    {
        $reports = $this->reportRepository->findExpired($before, $batchSize);

        $stats = [
            'candidates' => count($reports),
            'reports_deleted' => 0,
            'files_deleted' => 0,
            'files_missing' => 0,
        ];

        foreach ($reports as $report) {
            \assert($report instanceof IncidentReport);

            // Suppression des photos sur disque
            foreach ($report->getPhotos() as $photo) {
                $path = rtrim($this->photosDir, '/').'/'.$photo->getFilename();

                if ($this->fs->exists($path)) {
                    if (!$dryRun) {
                        $this->fs->remove($path);
                    }
                    $stats['files_deleted']++;
                } else {
                    $stats['files_missing']++;
                }
            }

            if (!$dryRun) {
                $this->em->remove($report); // cascade remove → photos DB
            }

            $stats['reports_deleted']++;
        }

        if (!$dryRun) {
            $this->em->flush();
        }

        return $stats;
    }
}
