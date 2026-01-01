<?php

namespace App\Service;

use App\Entity\Notification;
use Doctrine\ORM\EntityManagerInterface;

class LocalAlertNotifier implements AlertNotifierInterface
{
    public function __construct(
        private EntityManagerInterface $em
    ) {}

    public function notify(string $message): void
    {
        $notification = new Notification();
        $notification
            ->setMessage($message)
            ->setCreatedAt(new \DateTime());

        $this->em->persist($notification);
        $this->em->flush();
    }
}
