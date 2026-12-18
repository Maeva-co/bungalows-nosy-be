<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Annulation
{
    /**
     * Récupère le pourcentage de pénalité selon le nombre de jours
     * avant l'arrivée (R13 : hors haute saison).
     */
    /**
 * Récupère le pourcentage de pénalité selon le nombre de jours
 * et le type de saison.
 */
    public static function pourcentagePenalite(PDO $db, int $joursAvant, bool $hauteSaison): int {
        $requete = $db->prepare(
            'SELECT pourcentage
            FROM penalite_annulation
            WHERE haute_saison = :haute_saison
            AND jours_min <= :jours
            AND (jours_max IS NULL OR jours_max >= :jours)
            LIMIT 1'
        );

        $requete->execute([
            'haute_saison' => $hauteSaison ? 1 : 0,
            'jours' => $joursAvant
        ]);

        $pourcentage = $requete->fetchColumn();

        if ($pourcentage === false) {
            throw new \RuntimeException(
                "Aucun barème trouvé pour $joursAvant jours."
            );
        }

        return (int) $pourcentage;
    }



    public static function calculerPenalite(PDO $db, string $dateAnnulation, string $arrivee, int $net, int $verse): array {
        // Vérifier que les dates sont valides
        if (
            Dates::lire($dateAnnulation) === null ||
            Dates::lire($arrivee) === null
        ) {
            throw new \InvalidArgumentException('Une date est invalide.');
        }

        // Calculer le nombre de jours avant l'arrivée
        $joursAvant = Dates::ecartJours(
            $dateAnnulation,
            $arrivee
        );

        // Si l'arrivée est déjà passée, appliquer la tranche 0-1 jour
        if ($joursAvant < 0) {
            $joursAvant = 0;
        }

        // Récupérer le pourcentage correspondant (R13)
        $hauteSaison = self::estHauteSaison(
            $db,
            $arrivee
        );

        // Récupérer le pourcentage correspondant
        $pourcentage = self::pourcentagePenalite(
            $db,
            $joursAvant,
            $hauteSaison
        );


        // Calculer la pénalité sur le montant net
        // Arrondi à l'ariary le plus proche (0,5 vers le haut)
        $penalite = intdiv(
            $net * $pourcentage + 50,
            100
        );

        // Calculer le remboursement
        $remboursement = max(0, $verse - $penalite);

        // Calculer le reste dû
        $resteDu = max(0, $penalite - $verse);

        return [
            'jours_avant' => $joursAvant,
            'pourcentage' => $pourcentage,
            'penalite' => $penalite,
            'remboursement' => $remboursement,
            'reste_du' => $resteDu
        ];
    }


    public static function estHauteSaison(PDO $db, string $arrivee): bool {
        $pourcentage = Tarification::pourcentageSaison(
            $db,
            $arrivee
        );

        return $pourcentage === 150;
    }

}
