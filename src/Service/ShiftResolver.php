<?php

namespace App\Service;

use App\Entity\ShiftConfiguration;
use App\Entity\Task;
use App\Repository\ShiftConfigurationRepository;

/**
 * Service central de résolution des postes (Jour / Nuit)
 * Utilisé par :
 *  - les tâches / planning (resolveShift)
 *  - la main courante (resolveWindow, resolveWindowForShift)
 */
final class ShiftResolver
{
    public function __construct(
        private readonly WorkShiftSettings $settings,
        private readonly ShiftConfigurationRepository $shiftConfigRepo,
    ) {}

    /* ==========================================================
     *  PARTIE 1 — UTILISÉE PAR LES TÂCHES / PLANNING (EXISTANT)
     * ========================================================== */

    /**
     * NE PAS MODIFIER : utilisée par le système de tâches
     */
    public function resolveShift(\DateTimeImmutable $scheduledAt): string
    {
        $tz = new \DateTimeZone($this->settings->getTimezone());
        $local = $scheduledAt->setTimezone($tz);

        // Utilise ShiftConfiguration de la BDD
        $this->shiftConfigRepo->initializeDefaults();
        $dayShift = $this->shiftConfigRepo->findDayShift();
        $nightShift = $this->shiftConfigRepo->findNightShift();

        if (!$dayShift || !$nightShift) {
            return Task::SHIFT_DAY; // fallback
        }

        $dayStart = $dayShift->getStartTime()->format('H:i');
        $nightStart = $nightShift->getStartTime()->format('H:i');

        [$dh, $dm] = array_map('intval', explode(':', $dayStart));
        [$nh, $nm] = array_map('intval', explode(':', $nightStart));

        $dayStartTime = $local->setTime($dh, $dm);
        $nightStartTime = $local->setTime($nh, $nm);

        // JOUR: [dayStart, nightStart)
        // NUIT: [nightStart, 24h) U [00h, dayStart)
        if ($nightStartTime > $dayStartTime) {
            return ($local >= $dayStartTime && $local < $nightStartTime)
                ? Task::SHIFT_DAY
                : Task::SHIFT_NIGHT;
        }

        // fallback de sécurité
        return Task::SHIFT_DAY;
    }

    /* ==========================================================
     *  PARTIE 2 — UTILISÉE PAR LA MAIN COURANTE
     * ========================================================== */

    /**
     * Retourne toutes les configurations de postes
     * @return array<string, ShiftConfiguration>
     */
    public function getAllShifts(): array
    {
        $this->shiftConfigRepo->initializeDefaults();
        return $this->shiftConfigRepo->findAllIndexedByType();
    }

    /**
     * Résout la fenêtre pour un poste spécifique (choisi par l'utilisateur)
     *
     * @return array{
     *   name:string,
     *   start:string,
     *   end:string,
     *   shiftStartAt:\DateTimeImmutable,
     *   shiftEndAt:\DateTimeImmutable
     * }
     */
    public function resolveWindowForShift(string $shiftType, \DateTimeImmutable $now): array
    {
        $this->shiftConfigRepo->initializeDefaults();
        $shiftConfig = $this->shiftConfigRepo->findByType($shiftType);

        if (!$shiftConfig) {
            throw new \RuntimeException("Configuration du poste '{$shiftType}' non trouvée.");
        }

        $tz = new \DateTimeZone($this->settings->getTimezone());
        $nowLocal = $now->setTimezone($tz);

        $shift = [
            'name' => $shiftConfig->getLabel(),
            'start' => $shiftConfig->getStartTimeFormatted(),
            'end' => $shiftConfig->getEndTimeFormatted(),
        ];

        return $this->computeWindow($nowLocal, $shift);
    }

    /**
     * Résout la fenêtre exacte du poste courant (automatique)
     * (nom + bornes horaires figées)
     *
     * @return array{
     *   name:string,
     *   start:string,
     *   end:string,
     *   shiftStartAt:\DateTimeImmutable,
     *   shiftEndAt:\DateTimeImmutable
     * }
     */
    public function resolveWindow(\DateTimeImmutable $now): array
    {
        // IMPORTANT : travailler dans le fuseau configuré
        $tz = new \DateTimeZone($this->settings->getTimezone());
        $nowLocal = $now->setTimezone($tz);

        $time = $nowLocal->format('H:i');

        // Récupère les shifts depuis la BDD
        $this->shiftConfigRepo->initializeDefaults();
        $shifts = $this->shiftConfigRepo->findAll();

        foreach ($shifts as $shiftConfig) {
            $start = $shiftConfig->getStartTimeFormatted();
            $end = $shiftConfig->getEndTimeFormatted();

            $shift = [
                'name' => $shiftConfig->getLabel(),
                'start' => $start,
                'end' => $end,
            ];

            // Poste qui traverse minuit (ex: 17:00 -> 05:00)
            if ($start > $end) {
                if ($time >= $start || $time < $end) {
                    return $this->computeWindow($nowLocal, $shift);
                }
            } else {
                // Poste standard (ex: 05:00 -> 17:00)
                if ($time >= $start && $time < $end) {
                    return $this->computeWindow($nowLocal, $shift);
                }
            }
        }

        throw new \RuntimeException('Aucun poste de main courante trouvé pour '.$time);
    }

    /**
     * @param array{name:string,start:string,end:string} $shift
     */
    private function computeWindow(\DateTimeImmutable $now, array $shift): array
    {
        // $now est déjà en timezone settings (voir resolveWindow)
        [$sh, $sm] = array_map('intval', explode(':', $shift['start']));
        [$eh, $em] = array_map('intval', explode(':', $shift['end']));

        $startToday = $now->setTime($sh, $sm, 0);
        $endToday   = $now->setTime($eh, $em, 0);

        // Cas nuit (traverse minuit)
        if ($shift['start'] > $shift['end']) {
            if ($now->format('H:i') < $shift['end']) {
                $shiftStartAt = $startToday->modify('-1 day');
                $shiftEndAt   = $endToday;
            } else {
                $shiftStartAt = $startToday;
                $shiftEndAt   = $endToday->modify('+1 day');
            }
        } else {
            // Cas jour
            $shiftStartAt = $startToday;
            $shiftEndAt   = $endToday;
        }

        return [
            'name' => $shift['name'],
            'start' => $shift['start'],
            'end' => $shift['end'],
            'shiftStartAt' => $shiftStartAt,
            'shiftEndAt' => $shiftEndAt,
        ];
    }
}
