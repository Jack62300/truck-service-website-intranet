<?php

namespace App\Service;

use App\Entity\PlanningAgentColor;
use App\Entity\User;
use App\Repository\PlanningAgentColorRepository;
use Doctrine\ORM\EntityManagerInterface;

class AgentColorService
{
    public function __construct(
        private PlanningAgentColorRepository $repo,
        private EntityManagerInterface $em
    ) {}

    /**
     * Retourne une couleur stable et unique pour un agent
     */
    public function getColorForAgent(User $user): string
    {
        $existing = $this->repo->findOneBy(['user' => $user]);
        if ($existing) {
            return $existing->getColorHex();
        }

        // Génération DÉTERMINISTE basée sur l'id user
        $hash = md5('agent-color-' . $user->getId());

        $r = ($this->hex($hash, 0) % 128) + 64;
        $g = ($this->hex($hash, 2) % 128) + 64;
        $b = ($this->hex($hash, 4) % 128) + 64;

        $color = sprintf('#%02X%02X%02X', $r, $g, $b);

        $entity = (new PlanningAgentColor())
            ->setUser($user)
            ->setColorHex($color);

        $this->em->persist($entity);
        $this->em->flush();

        return $color;
    }

    public function getReadableTextColor(string $backgroundHex): string
    {
        $hex = ltrim($backgroundHex, '#');
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        $luminance = 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;

        return $luminance > 150 ? '#000000' : '#FFFFFF';
    }

    private function hex(string $hash, int $start): int
    {
        return hexdec(substr($hash, $start, 2));
    }
}
