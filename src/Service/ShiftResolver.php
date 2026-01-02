<?php

namespace App\Service;

use App\Entity\Task;

/**
 * Service central de résolution des postes (Jour / Nuit)
 * Utilisé par :
 *  - les tâches / planning (resolveShift)
 *  - la main courante (resolveWindow)
 */
final class ShiftResolver
{
    /**
     * @param array<int, array{name:string,start:string,end:string}> $mainLogShifts
     */
    public function __construct(
        private readonly WorkShiftSettings $settings,
        private readonly array $mainLogShifts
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

        [$dh, $dm] = array_map('intval', explode(':', $this->settings->getDayStart()));
        [$nh, $nm] = array_map('intval', explode(':', $this->settings->getNightStart()));

        $dayStart = $local->setTime($dh, $dm);
        $nightStart = $local->setTime($nh, $nm);

        // JOUR: [dayStart, nightStart)
        // NUIT: [nightStart, 24h) U [00h, dayStart)
        if ($nightStart > $dayStart) {
            return ($local >= $dayStart && $local < $nightStart)
                ? Task::SHIFT_DAY
                : Task::SHIFT_NIGHT;
        }

        // fallback de sécurité
        return Task::SHIFT_DAY;
    }

    /* ==========================================================
     *  PARTIE 2 — UTILISÉE PAR LA MAIN COURANTE (NOUVEAU)
     * ========================================================== */

    /**
     * Résout la fenêtre exacte du poste courant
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

        foreach ($this->mainLogShifts as $shift) {
            $start = $shift['start'];
            $end   = $shift['end'];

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
