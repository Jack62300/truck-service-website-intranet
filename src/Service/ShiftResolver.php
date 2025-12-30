<?php

namespace App\Service;

use App\Entity\Tasks;

class ShiftResolver
{
    public function __construct(private WorkShiftSettings $settings, private readonly array $shifts) {}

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
            return ($local >= $dayStart && $local < $nightStart) ? Task::SHIFT_DAY : Task::SHIFT_NIGHT;
        }

        // fallback (peu probable)
        return Task::SHIFT_DAY;
    }

    /**
     * @return array{shiftName:string, shiftStart:\DateTimeImmutable, shiftEnd:\DateTimeImmutable}
     */
    public function resolve(\DateTimeImmutable $now): array
    {
        foreach ($this->shifts as $shift) {
            $start = $this->atTime($now, $shift['start']);
            $end   = $this->atTime($now, $shift['end']);

            // poste de nuit (end < start) => end le lendemain
            if ($end <= $start) {
                // si on est après start => end demain
                if ($now >= $start) {
                    $end = $end->modify('+1 day');
                } else {
                    // si on est avant end => start hier
                    $start = $start->modify('-1 day');
                }
            }

            if ($now >= $start && $now < $end) {
                return [
                    'shiftName' => $shift['name'],
                    'shiftStart' => $start,
                    'shiftEnd' => $end,
                ];
            }
        }

        // fallback: premier poste
        $first = $this->shifts[0];
        $start = $this->atTime($now, $first['start']);
        $end = $this->atTime($now, $first['end']);
        if ($end <= $start) $end = $end->modify('+1 day');

        return ['shiftName' => $first['name'], 'shiftStart' => $start, 'shiftEnd' => $end];
    }

    private function atTime(\DateTimeImmutable $base, string $hhmm): \DateTimeImmutable
    {
        [$h, $m] = array_map('intval', explode(':', $hhmm));
        return $base->setTime($h, $m, 0);
    }
}
