<?php

namespace App\Service;

use App\Entity\PlanningShift;
use App\Entity\TimeOff;
use App\Entity\User;

/**
 * Service pour générer des fichiers iCalendar (.ics)
 * Format RFC 5545 compatible avec Google Calendar, Outlook, Apple Calendar, etc.
 */
class ICalendarService
{
    private const PRODID = '-//TWV Website//Planning//FR';
    private const VERSION = '2.0';

    /**
     * Génère un fichier iCalendar complet pour un utilisateur
     *
     * @param User $user L'utilisateur
     * @param PlanningShift[] $shifts Les postes planifiés
     * @param TimeOff[] $timeOffs Les congés
     * @return string Le contenu du fichier .ics
     */
    public function generateCalendar(User $user, array $shifts, array $timeOffs): string
    {
        $lines = [];

        // En-tête du calendrier
        $lines[] = 'BEGIN:VCALENDAR';
        $lines[] = 'VERSION:' . self::VERSION;
        $lines[] = 'PRODID:' . self::PRODID;
        $lines[] = 'CALSCALE:GREGORIAN';
        $lines[] = 'METHOD:PUBLISH';
        $lines[] = 'X-WR-CALNAME:Planning ' . $user->getPrenom() . ' ' . $user->getNom();
        $lines[] = 'X-WR-CALDESC:Planning professionnel TWV';
        $lines[] = 'X-WR-TIMEZONE:Europe/Paris';
        $lines[] = 'X-PUBLISHED-TTL:PT15M'; // Rafraîchir toutes les 15 minutes

        // Définition du fuseau horaire Europe/Paris
        $lines = array_merge($lines, $this->generateTimezone());

        // Ajout des postes planifiés
        foreach ($shifts as $shift) {
            $lines = array_merge($lines, $this->generateShiftEvent($shift));
        }

        // Ajout des congés
        foreach ($timeOffs as $timeOff) {
            $lines = array_merge($lines, $this->generateTimeOffEvent($timeOff));
        }

        // Fermeture du calendrier
        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", $lines);
    }

    /**
     * Génère un événement VEVENT pour un poste planifié
     *
     * @param PlanningShift $shift
     * @return array Les lignes de l'événement
     */
    private function generateShiftEvent(PlanningShift $shift): array
    {
        $lines = [];

        $lines[] = 'BEGIN:VEVENT';
        $lines[] = 'UID:shift-' . $shift->getId() . '@twvwebsite.fr';
        $lines[] = 'DTSTAMP:' . gmdate('Ymd\THis\Z', time());
        $lines[] = 'DTSTART;TZID=Europe/Paris:' . $this->formatDateTime($shift->getStartAt());
        $lines[] = 'DTEND;TZID=Europe/Paris:' . $this->formatDateTime($shift->getEndAt());
        $lines[] = 'SUMMARY:' . $this->escapeText($shift->getPoste() . ' - ' . $shift->getSite());

        $description = sprintf(
            'Poste: %s\\nSite: %s\\nStatut: %s',
            $shift->getPoste(),
            $shift->getSite(),
            $shift->getStatut()
        );

        if ($shift->getCommentaire()) {
            $description .= '\\nCommentaire: ' . $shift->getCommentaire();
        }

        if ($shift->getAgentCount() > 1) {
            $description .= '\\nÉquipe: ' . $shift->getAgentNames();
        }

        $lines[] = 'DESCRIPTION:' . $this->escapeText($description);
        $lines[] = 'LOCATION:' . $this->escapeText($shift->getSite());
        $lines[] = 'STATUS:' . $this->getIcalStatus($shift->getStatut());
        $lines[] = 'CATEGORIES:Travail,Planning';
        $lines[] = 'END:VEVENT';

        return $lines;
    }

    /**
     * Génère un événement VEVENT pour un congé
     *
     * @param TimeOff $timeOff
     * @return array Les lignes de l'événement
     */
    private function generateTimeOffEvent(TimeOff $timeOff): array
    {
        $lines = [];

        $lines[] = 'BEGIN:VEVENT';
        $lines[] = 'UID:timeoff-' . $timeOff->getId() . '@twvwebsite.fr';
        $lines[] = 'DTSTAMP:' . gmdate('Ymd\THis\Z', time());

        // Les congés sont des événements "all-day"
        $lines[] = 'DTSTART;VALUE=DATE:' . $this->formatDate($timeOff->getStartDate());

        // La date de fin en iCalendar est exclusive, donc on ajoute 1 jour
        $endDate = $timeOff->getEndDate()->modify('+1 day');
        $lines[] = 'DTEND;VALUE=DATE:' . $this->formatDate($endDate);

        $lines[] = 'SUMMARY:' . $this->escapeText($timeOff->getTypeLabel() . ' 🏖️');

        $description = sprintf(
            'Type: %s\\nStatut: %s\\nDurée: %d jour(s)',
            $timeOff->getTypeLabel(),
            $timeOff->getStatusLabel(),
            $timeOff->getDaysCount()
        );

        if ($timeOff->getReason()) {
            $description .= '\\nMotif: ' . $timeOff->getReason();
        }

        $lines[] = 'DESCRIPTION:' . $this->escapeText($description);
        $lines[] = 'STATUS:' . ($timeOff->isApproved() ? 'CONFIRMED' : 'TENTATIVE');
        $lines[] = 'CATEGORIES:Congé,Absence';
        $lines[] = 'TRANSP:TRANSPARENT';
        $lines[] = 'END:VEVENT';

        return $lines;
    }

    /**
     * Génère la définition du fuseau horaire Europe/Paris
     *
     * @return array
     */
    private function generateTimezone(): array
    {
        $lines = [];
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
        return $lines;
    }

    /**
     * Formate une date/heure au format iCalendar avec timezone Europe/Paris
     *
     * @param \DateTimeInterface $dateTime
     * @return string
     */
    private function formatDateTime(\DateTimeInterface $dateTime): string
    {
        // Convertir en Europe/Paris et formater
        $dt = $dateTime;
        if (!$dt instanceof \DateTime) {
            $dt = \DateTime::createFromInterface($dateTime);
        }
        $dt->setTimezone(new \DateTimeZone('Europe/Paris'));
        return $dt->format('Ymd\THis');
    }

    /**
     * Formate une date au format iCalendar pour événement all-day (AAAAMMJJ)
     *
     * @param \DateTimeInterface $date
     * @return string
     */
    private function formatDate(\DateTimeInterface $date): string
    {
        return $date->format('Ymd');
    }

    /**
     * Échappe le texte pour le format iCalendar
     *
     * @param string $text
     * @return string
     */
    private function escapeText(string $text): string
    {
        // Remplacer les retours à la ligne par \n
        $text = str_replace(["\r\n", "\n", "\r"], '\\n', $text);

        // Échapper les caractères spéciaux
        $text = str_replace(['\\', ',', ';'], ['\\\\', '\\,', '\\;'], $text);

        // Limiter la longueur des lignes à 75 caractères (RFC 5545)
        return $this->foldLine($text);
    }

    /**
     * Plie une ligne longue en plusieurs lignes de 75 caractères max
     *
     * @param string $text
     * @return string
     */
    private function foldLine(string $text): string
    {
        if (strlen($text) <= 75) {
            return $text;
        }

        $result = '';
        $lineLength = 0;

        for ($i = 0; $i < strlen($text); $i++) {
            if ($lineLength >= 75) {
                $result .= "\r\n ";
                $lineLength = 1;
            }
            $result .= $text[$i];
            $lineLength++;
        }

        return $result;
    }

    /**
     * Convertit le statut TWV en statut iCalendar
     *
     * @param string $status
     * @return string
     */
    private function getIcalStatus(string $status): string
    {
        return match (strtolower($status)) {
            'confirme', 'confirmed' => 'CONFIRMED',
            'annule', 'cancelled' => 'CANCELLED',
            default => 'TENTATIVE',
        };
    }
}
