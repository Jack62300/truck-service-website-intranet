<?php

namespace App\Service;

use App\Entity\Tasks;

class ShiftResolver
{
    public function __construct(private WorkShiftSettings $settings) {}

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
}
