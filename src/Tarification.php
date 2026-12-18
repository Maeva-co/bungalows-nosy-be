<?php
declare(strict_types=1);

namespace Bungalows;

use PDO;

final class Tarification
{
    public static function pourcentageSaison(PDO $db, string $nuit): int
    {
        // Extraire le mois et le jour
        $moisJour = substr($nuit, 5, 5);

        // Rechercher le pourcentage dans la base de données
        $requete = $db->prepare(
            'SELECT t.pourcentage
             FROM saison s
             JOIN type_saison t ON t.id = s.id_type_saison
             WHERE
                (s.date_debut <= s.date_fin AND :date1 BETWEEN s.date_debut AND s.date_fin)
                OR
                (s.date_debut > s.date_fin
                AND (:date2 >= s.date_debut OR :date3 <= s.date_fin))
             LIMIT 1'
        );

        $requete->execute([
            'date1' => $moisJour,
            'date2' => $moisJour,
            'date3' => $moisJour
        ]);

        $pourcentage = $requete->fetchColumn();

        if ($pourcentage === false) {
            throw new \RuntimeException(
                "Aucune saison trouvée pour la date $nuit."
            );
        }

        return (int) $pourcentage;
    }


    public static function prixNuit(PDO $db, string $nuit, int $prixBase): int {
        // Récupérer le pourcentage de saison
        $pourcentageSaison = self::pourcentageSaison($db, $nuit);

        // Récupérer le pourcentage de majoration 
        $pourcentageMajoration = self::pourcentageMajoration($db, $nuit);

        // Calculer le prix final avec les deux coefficients
        $prix = $prixBase * $pourcentageSaison * $pourcentageMajoration;

        // Arrondir à l'ariary le plus proche (0,5 vers le haut)
        return intdiv($prix + 5000, 10000);
    }



    public static function detailNuits(PDO $db, string $arrivee, string $depart, int $prixBase): array {
        $detail = [];

        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $prix = self::prixNuit(
                $db,
                $nuit,
                $prixBase
            );

            $detail[] = [$nuit, $prix];
        }

        return $detail;
    }




    public static function pourcentageMajoration(PDO $db, string $nuit): int {
        // Lire la date
        $date = Dates::lire($nuit);

        if ($date === null) {
            throw new \InvalidArgumentException("Date invalide : $nuit");
        }

        // Récupérer le numéro du jour (1 = lundi, 7 = dimanche)
        $jourSemaine = (int) $date->format('N');

        // Chercher si ce jour possède une majoration
        $requete = $db->prepare(
            'SELECT pourcentage
            FROM majoration
            WHERE jour_semaine = ?'
        );

        $requete->execute([$jourSemaine]);

        $pourcentage = $requete->fetchColumn();

        // Si aucune majoration n'est définie, utiliser 100 %
        if ($pourcentage === false) {
            return 100;
        }

        return (int) $pourcentage;
    }


}