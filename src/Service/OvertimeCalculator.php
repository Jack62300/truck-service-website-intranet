<?php

namespace App\Service;

class OvertimeCalculator
{
    public function calculate(float $worked, float $contract): array
    {
        $overtime = max(0, $worked - $contract);
        $hours25 = min($overtime, 8);
        $hours50 = max(0, $overtime - 8);
        $cost25 = $hours25 * 1.25;
        $cost50 = $hours50 * 1.50;

        return [
            'overtime' => $overtime,
            'hours25' => $hours25,
            'hours50' => $hours50,
            'equivalent25' => $cost25,
            'equivalent50' => $cost50,
            'totalEquivalent' => $cost25 + $cost50,
        ];
    }
}
