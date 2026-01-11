<?php

namespace App\Service;

use App\Repository\ParkingSpotRepository;

class ParkingCounterService
{
    // CONSTANTES - CAPACITÉS MAXIMALES
    private const TOTAL_PLACES = 190;
    private const PLACES_FRIGO_MAX = 18;
    private const PLACES_GENERALES_MAX = self::TOTAL_PLACES - self::PLACES_FRIGO_MAX; // 172 (190 - 18)

    public function __construct(
        private readonly ParkingSpotRepository $parkingSpotRepo
    ) {
    }

    /**
     * Calcule tous les compteurs en fonction de l'occupation réelle
     */
    public function calculateCounters(): array
    {
        // Récupérer toutes les places occupées
        $allSpots = $this->parkingSpotRepo->findAll();

        $frigoOccupees = 0;
        $placesGeneralesOccupees = 0;
        $placesCalleesOccupees = 0; // Places d'urgence (bas-côté) utilisées

        foreach ($allSpots as $spot) {
            if ($spot->isOccupied()) {
                if ($spot->isRealFrigo()) {
                    // C'est un frigo (P2 + isFrigo = true)
                    $frigoOccupees++;
                } elseif ($spot->isCalle()) {
                    // C'est une place d'urgence (bas-côté) - ne compte PAS dans les places générales
                    $placesCalleesOccupees++;
                } else {
                    // C'est une place générale normale
                    $placesGeneralesOccupees++;
                }
            }
        }

        // CALCUL DES PLACES RESTANTES
        $frigoRestantes = max(0, self::PLACES_FRIGO_MAX - $frigoOccupees);
        $placesGeneralesRestantes = max(0, self::PLACES_GENERALES_MAX - $placesGeneralesOccupees);

        // TOTAL OCCUPÉ (inclut les places callées pour info)
        $totalOccupe = $placesGeneralesOccupees + $frigoOccupees + $placesCalleesOccupees;

        return [
            // CAPACITÉS MAX
            'capacite_totale' => self::TOTAL_PLACES,
            'capacite_frigo' => self::PLACES_FRIGO_MAX,
            'capacite_generales' => self::PLACES_GENERALES_MAX,

            // PLACES OCCUPÉES
            'frigo_occupees' => $frigoOccupees,
            'generales_occupees' => $placesGeneralesOccupees,
            'callees_occupees' => $placesCalleesOccupees, // Places d'urgence utilisées
            'total_occupe' => $totalOccupe,

            // PLACES RESTANTES (les callées ne sont pas comptées comme "disponibles")
            'frigo_restantes' => $frigoRestantes,
            'generales_restantes' => $placesGeneralesRestantes,
        ];
    }

    /**
     * Retourne les capacités maximales
     */
    public function getMaxCapacities(): array
    {
        return [
            'total' => self::TOTAL_PLACES,
            'frigo' => self::PLACES_FRIGO_MAX,
            'generales' => self::PLACES_GENERALES_MAX,
        ];
    }
}
