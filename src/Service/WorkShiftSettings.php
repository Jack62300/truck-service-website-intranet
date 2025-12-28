<?php

namespace App\Service;

use App\Repository\WorkShiftConfigRepository;

class WorkShiftSettings
{
    public function __construct(
        private WorkShiftConfigRepository $repo,
        private string $defaultTimezone,
        private string $defaultDayStart,
        private string $defaultNightStart,
        private int $defaultEarlyStartMinutes,
        private int $defaultLateStartMinutes,
    ) {}

    public function getTimezone(): string
    {
        return $this->repo->getSingleton()?->getTimezone() ?? $this->defaultTimezone;
    }

    public function getDayStart(): string
    {
        return $this->repo->getSingleton()?->getDayStart() ?? $this->defaultDayStart;
    }

    public function getNightStart(): string
    {
        return $this->repo->getSingleton()?->getNightStart() ?? $this->defaultNightStart;
    }

    public function getEarlyStartMinutes(): int
    {
        return $this->repo->getSingleton()?->getEarlyStartMinutes() ?? $this->defaultEarlyStartMinutes;
    }

    public function getLateStartMinutes(): int
    {
        return $this->repo->getSingleton()?->getLateStartMinutes() ?? $this->defaultLateStartMinutes;
    }
}
