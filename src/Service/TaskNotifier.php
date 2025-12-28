<?php

namespace App\Service;

use App\Entity\Tasks;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class TaskNotifier
{
    public function __construct(
        private MailerInterface $mailer,
        private string $taskAlertTo,
    ) {}

    public function sendReminder(Task $task, int $minutesBefore): void
    {
        $email = (new Email())
            ->to($this->taskAlertTo)
            ->subject(sprintf('[TWV] Rappel tâche: %s (T-%d min)', $task->getTitle(), $minutesBefore))
            ->text(sprintf(
                "Tâche: %s\nPoste: %s\nPrévue: %s\n",
                $task->getTitle(),
                $task->getShift(),
                $task->getScheduledAt()->format('Y-m-d H:i')
            ));

        $this->mailer->send($email);
    }
}
