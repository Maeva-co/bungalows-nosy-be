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

    }

    public function checkDisponibilite(int $idBungalow, string $arrivee, string $depart): bool {
        $db = Base::ouvrir();

        // Vérifier les dates
        $dateArrivee = Dates::lire($arrivee);
        $dateDepart = Dates::lire($depart);

        if ($dateArrivee === null || $dateDepart === null || $dateDepart <= $dateArrivee) {
            return false;
        }

        // Vérifier que le bungalow existe
        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM bungalow WHERE id = :idBungalow'
        );
        $stmt->execute(['idBungalow' => $idBungalow]);

        if ((int) $stmt->fetchColumn() === 0) {
            return false;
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
            return false;
        }

        // Vérifier les périodes de fermeture
        $stmt = $db->prepare(
            'SELECT COUNT(*)
            FROM fermeture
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
            return false;
        }

        return true;
    }
}
