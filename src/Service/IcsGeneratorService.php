<?php

namespace App\Service;

use App\Entity\PlanningShift;
use App\Entity\User;

class IcsGeneratorService
{
    public function generateIcsForAgent(User $agent, array $shifts): string
    {
        $lines = [];

        // En-tête ICS
        $lines[] = 'BEGIN:VCALENDAR';
        $lines[] = 'VERSION:2.0';
        $lines[] = 'PRODID:-//TWV//Planning Agent//FR';
        $lines[] = 'CALSCALE:GREGORIAN';
        $lines[] = 'METHOD:PUBLISH';
        $lines[] = 'X-WR-CALNAME:Planning ' . $this->escape($agent->getPrenom() . ' ' . $agent->getNom());
        $lines[] = 'X-WR-TIMEZONE:Europe/Paris';
        $lines[] = 'X-WR-CALDESC:Planning de sécurité TWV';

        // Timezone
        $lines[] = 'BEGIN:VTIMEZONE';
        $lines[] = 'TZID:Europe/Paris';
        $lines[] = 'BEGIN:DAYLIGHT';
        $lines[] = 'TZOFFSETFROM:+0100';
        $lines[] = 'TZOFFSETTO:+0200';
        $lines[] = 'TZNAME:CEST';
        $lines[] = 'DTSTART:19700329T020000';
        $lines[] = 'RRULE:FREQ=YEARLY;BYMONTH=3;BYDAY=-1SU';
        $lines[] = 'END:DAYLIGHT';
        $lines[] = 'BEGIN:STANDARD';
        $lines[] = 'TZOFFSETFROM:+0200';
        $lines[] = 'TZOFFSETTO:+0100';
        $lines[] = 'TZNAME:CET';
        $lines[] = 'DTSTART:19701025T030000';
        $lines[] = 'RRULE:FREQ=YEARLY;BYMONTH=10;BYDAY=-1SU';
        $lines[] = 'END:STANDARD';
        $lines[] = 'END:VTIMEZONE';

        // Ajouter chaque shift comme événement
        /** @var PlanningShift $shift */
        foreach ($shifts as $shift) {
            $lines[] = 'BEGIN:VEVENT';

            // UID unique pour chaque événement
            $uid = 'shift-' . $shift->getId() . '@twvwebsite.osc-fr1.scalingo.io';
            $lines[] = 'UID:' . $uid;

            // Dates au format iCalendar (YYYYMMDDTHHMMSS)
            $dtstart = $shift->getStartAt()->format('Ymd\THis');
            $dtend = $shift->getEndAt()->format('Ymd\THis');
            $lines[] = 'DTSTART;TZID=Europe/Paris:' . $dtstart;
            $lines[] = 'DTEND;TZID=Europe/Paris:' . $dtend;

            // Timestamp de création
            $dtstamp = (new \DateTimeImmutable())->format('Ymd\THis\Z');
            $lines[] = 'DTSTAMP:' . $dtstamp;

            // Titre de l'événement
            $summary = $shift->getPoste() . ' - ' . $shift->getSite();
            $lines[] = 'SUMMARY:' . $this->escape($summary);

            // Description
            $description = sprintf(
                "Poste: %s\nSite: %s\nStatut: %s",
                $shift->getPoste(),
                $shift->getSite(),
                $shift->getStatut()
            );
            $lines[] = 'DESCRIPTION:' . $this->escape($description);

            // Localisation
            $lines[] = 'LOCATION:' . $this->escape($shift->getSite());

            // Statut
            $lines[] = 'STATUS:CONFIRMED';

            // Catégorie
            $lines[] = 'CATEGORIES:Travail,Planning';

            $lines[] = 'END:VEVENT';
        }

        // Fermeture du calendrier
        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", $lines);
    }

    /**
     * Échappe les caractères spéciaux pour le format ICS
     */
    private function escape(string $text): string
    {
        // Remplacer les caractères spéciaux selon RFC 5545
        $text = str_replace(['\\', ';', ',', "\n", "\r"], ['\\\\', '\\;', '\\,', '\\n', ''], $text);

        // Limiter la longueur des lignes à 75 caractères (RFC 5545)
        return $this->foldLine($text);
    }

    /**
     * Plie les lignes longues selon RFC 5545 (max 75 caractères)
     */
    private function foldLine(string $text, int $maxLength = 75): string
    {
        if (strlen($text) <= $maxLength) {
            return $text;
        }

        $result = [];
        $currentLine = '';
        $words = explode(' ', $text);

        foreach ($words as $word) {
            if (strlen($currentLine . ' ' . $word) > $maxLength) {
                if ($currentLine !== '') {
                    $result[] = $currentLine;
                    $currentLine = ' ' . $word; // Ligne suivante commence par un espace
                } else {
                    $result[] = $word;
                }
            } else {
                $currentLine .= ($currentLine === '' ? '' : ' ') . $word;
            }
        }

        if ($currentLine !== '') {
            $result[] = $currentLine;
        }

        return implode("\r\n", $result);
    }
}
