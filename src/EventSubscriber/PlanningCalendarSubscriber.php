<?php

namespace App\EventSubscriber;

use App\Repository\PlanningShiftRepository;
use App\Service\AgentColorService;
use CalendarBundle\Entity\Event as CalendarEventEntity;
use CalendarBundle\Event\SetDataEvent;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class PlanningCalendarSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private PlanningShiftRepository $repo,
        private Security $security,
        private AgentColorService $colorService
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            SetDataEvent::class => 'onCalendarSetData',
        ];
    }

    public function onCalendarSetData(SetDataEvent $event): void
    {
        $start = $event->getStart();
        $end   = $event->getEnd();

        if ($this->security->isGranted('ROLE_ADMIN')) {
            $shifts = $this->repo->findBetween($start, $end);
        } else {
            $user = $this->security->getUser();
            if (!$user) {
                return;
            }
            $shifts = $this->repo->findForAgentBetween($user, $start, $end);
        }

        foreach ($shifts as $shift) {
            $agent = $shift->getAgent();

            /* =========================
             * TITRE
             * ========================= */
            $title = $shift->getPoste();
            if ($this->security->isGranted('ROLE_ADMIN') && $agent) {
                $title = sprintf(
                    '%s %s – %s',
                    $agent->getPrenom(),
                    $agent->getNom(),
                    $shift->getPoste()
                );
            }

            /* =========================
             * DATES
             * ========================= */
            $startAt = $shift->getStartAt();
            $endAt   = $shift->getEndAt();

            if ($startAt instanceof \DateTimeImmutable) {
                $startAt = \DateTime::createFromImmutable($startAt);
            }
            if ($endAt instanceof \DateTimeImmutable) {
                $endAt = \DateTime::createFromImmutable($endAt);
            }

            $eventEntity = new CalendarEventEntity($title, $startAt, $endAt);

            /* =========================
             * COULEUR (FULLCALENDAR OFFICIEL)
             * ========================= */
            if ($agent) {
                $bg = $this->colorService->getColorForAgent($agent);
                $fg = $this->colorService->getReadableTextColor($bg);

                // ⬅️ SEULE MÉTHODE FIABLE AVEC CalendarBundle
                $eventEntity->setOptions([
                    'backgroundColor' => $bg,
                    'borderColor'     => $bg,
                    'textColor'       => $fg,
                ]);
            }

            $event->addEvent($eventEntity);
        }
    }
}
