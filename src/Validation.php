<?php
declare(strict_types=1);

namespace Bungalows;

final class Validation
{
    public static function verifierDates(string $arrivee, string $depart, string $dateDuJour): array {
        $erreurs = [];

        // Vérifier que les deux dates sont de vraies dates au format AAAA-MM-JJ
        $dateArrivee = Dates::lire($arrivee);
        $dateDepart = Dates::lire($depart);
        $dateActuelle = Dates::lire($dateDuJour);

        if ($dateArrivee === null) {
            $erreurs[] = "La date d'arrivée est invalide.";
        }

        if ($dateDepart === null) {
            $erreurs[] = "La date de départ est invalide.";
        }

        if ($dateActuelle === null) {
            $erreurs[] = "La date du jour est invalide.";
        }

        // Vérifier que l'arrivée n'est pas dans le passé
        if ($dateArrivee !== null && $dateActuelle !== null) {

            if ($arrivee < $dateDuJour) {
                $erreurs[] = "La date d'arrivée ne peut pas être dans le passé.";
            }
        }

        // 3. Vérifier que le départ est strictement après l'arrivée
        if ($dateArrivee !== null && $dateDepart !== null) {

            if ($depart <= $arrivee) {
                $erreurs[] = "La date de départ doit être après la date d'arrivée.";
            }
        }

        return $erreurs;
    }


    public static function verifierCapacite(int $adultes, int $enfants, int $capacite): array {
        $erreurs = [];

        $placesOccupees = $adultes + intdiv($enfants + 1, 2);

        // Vérifier si la capacité est dépassée
        if ($placesOccupees > $capacite) {
            $erreurs[] = "La capacité du bungalow est dépassée. "
                . "Il peut accueillir $capacite personnes, "
                . "mais votre demande nécessite $placesOccupees places.";
        }

        return $erreurs;
    }


    public static function verifierDuree(string $arrivee, string $depart, int $adultes): array {
        $erreurs = [];

        if ($adultes < 1) {
            $erreurs[] = "Le séjour doit comporter au moins un adulte.";
        }

        $a = Dates::lire($arrivee);
        $d = Dates::lire($depart);

        // Calculer la durée seulement si les deux dates sont valides
        if ($a !== null && $d !== null && $depart > $arrivee) {
            $nuits = Dates::ecartJours($arrivee, $depart);
            if ($nuits > 30) {
                $erreurs[] = "La durée du séjour ne peut pas dépasser 30 nuits.";
            }
        }

        return $erreurs;
    }


}
