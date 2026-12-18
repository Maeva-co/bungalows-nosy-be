<?php

declare(strict_types=1);

namespace Bungalows;

use Bungalows\Base;
use Bungalows\Dates;

final class Reservation
{
    public function reserver()
    {
        // Vérifier la disponibilite
        // $erreurs = $this->checkDisponibilite($idBungalow, $arrivee, $depart);
        // if (!empty($erreurs)) {
            
        //     return;
        // }
        // Les dates sont disponibles : continuer la réservation

    }

    public function checkDisponibilite(int $idBungalow, string $arrivee, string $depart): array
    {
        $erreurs = [];

        // Vérifier les dates
        $dateArrivee = Dates::lire($arrivee);
        $dateDepart = Dates::lire($depart);

        if ($dateArrivee === null || $dateDepart === null || $dateDepart <= $dateArrivee) {
            return ["Les dates sont invalides."];
        }

        $db = Base::ouvrir();

        // Vérifier que le bungalow existe
        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM bungalow WHERE id = :idBungalow'
        );
        $stmt->execute(['idBungalow' => $idBungalow]);

        if ((int) $stmt->fetchColumn() === 0) {
            return ["Le bungalow n'existe pas."];
        }

        // Vérifier les réservations confirmées
        $stmt = $db->prepare(
            "SELECT COUNT(*) FROM reservation
            WHERE id_bungalow = :idBungalow
            AND statut = 'CONFIRMEE'
            AND arrivee < :depart
            AND depart > :arrivee"
        );

        $stmt->execute([
            'idBungalow' => $idBungalow,
            'arrivee' => $arrivee,
            'depart' => $depart,
        ]);

        if ((int) $stmt->fetchColumn() > 0) {
            $erreurs[] = "Le bungalow est déjà réservé pour ces dates.";
        }

        // Vérifier les périodes de fermeture
        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM fermeture
            WHERE id_bungalow = :idBungalow
            AND debut < :depart
            AND fin > :arrivee'
        );

        $stmt->execute([
            'idBungalow' => $idBungalow,
            'arrivee' => $arrivee,
            'depart' => $depart,
        ]);

        if ((int) $stmt->fetchColumn() > 0) {
            $erreurs[] = "Le bungalow est fermé pour ces dates.";
        }

        return $erreurs;
    }
}
