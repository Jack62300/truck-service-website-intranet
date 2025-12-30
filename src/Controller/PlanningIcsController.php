<?php

namespace App\Controller;

use App\Repository\PlanningCalendarTokenRepository;
use App\Repository\PlanningShiftRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PlanningIcsController extends AbstractController
{
    #[Route('/planning/ics/{token}', name: 'planning_ics_feed', methods: ['GET'])]
    public function feed(
        string $token,
        PlanningCalendarTokenRepository $tokenRepo,
        PlanningShiftRepository $shiftRepo
    ): Response {
        $tokenEntity = $tokenRepo->findOneBy(['token' => $token, 'enabled' => true]);
        if (!$tokenEntity) {
            return new Response('Not found', 404);
        }

        $agent = $tokenEntity->getUser();
        $start = new \DateTimeImmutable('today 00:00:00');
        $end   = $start->modify('+6 months');

        $shifts = method_exists($shiftRepo, 'findForAgentBetween')
            ? $shiftRepo->findForAgentBetween($agent, $start, $end)
            : $shiftRepo->findForUserBetween($agent, $start, $end);

        $ics = $this->buildIcs($agent->getPrenom().' '.$agent->getNom(), $shifts);

        return new Response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="planning.ics"',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
        ]);
    }

    private function buildIcs(string $calName, iterable $shifts): string
    {
        $lines = [];

        $lines[] = 'BEGIN:VCALENDAR';
        $lines[] = 'VERSION:2.0';
        $lines[] = 'PRODID:-//TWV//Planning//FR';
        $lines[] = 'CALSCALE:GREGORIAN';
        $lines[] = 'METHOD:PUBLISH';
        $lines[] = 'X-WR-CALNAME:' . $this->icsEscape($calName);
        $lines[] = 'X-WR-TIMEZONE:Europe/Paris';

        foreach ($shifts as $shift) {
            $uid = 'shift-'.$shift->getId().'@twv.local';

            $start = $shift->getStartAt();
            $end   = $shift->getEndAt();

            if ($start instanceof \DateTime) {
                $start = \DateTimeImmutable::createFromMutable($start);
            }
            if ($end instanceof \DateTime) {
                $end = \DateTimeImmutable::createFromMutable($end);
            }

            // ⚠️ OUTLOOK EXIGE UTC DANS LES ICS
            $startUtc = $start->setTimezone(new \DateTimeZone('UTC'));
            $endUtc   = $end->setTimezone(new \DateTimeZone('UTC'));

            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:' . $uid;
            $lines[] = 'DTSTAMP:' . gmdate('Ymd\THis\Z');
            $lines[] = 'DTSTART:' . $startUtc->format('Ymd\THis\Z');
            $lines[] = 'DTEND:' . $endUtc->format('Ymd\THis\Z');
            $lines[] = 'SUMMARY:' . $this->icsEscape($shift->getPoste());
            $lines[] = 'END:VEVENT';
        }

        $lines[] = 'END:VCALENDAR';

        // IMPORTANT : Outlook exige CRLF
        return implode("\r\n", $lines) . "\r\n";
    }


   private function icsEscape(string $value): string
    {
        $value = str_replace('\\', '\\\\', $value);
        $value = str_replace(["\r\n", "\n", "\r"], '\\n', $value);
        $value = str_replace(',', '\\,', $value);
        $value = str_replace(';', '\\;', $value);
        return $value;
    }
}
