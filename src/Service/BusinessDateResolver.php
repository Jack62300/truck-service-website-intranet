<?php

namespace App\Service;

final class BusinessDateResolver
{
    public function __construct(private WorkShiftSettings $settings) {}

    public function resolve(\DateTimeImmutable $now): \DateTimeImmutable
    {
        $tz = new \DateTimeZone($this->settings->getTimezone());
        $local = $now->setTimezone($tz);

        // Avant 05:00 => business day = veille
        if ((int) $local->format('H') < 5) {
            return $local->modify('-1 day')->setTime(0, 0, 0);
        }

        return $local->setTime(0, 0, 0);
    }
}
