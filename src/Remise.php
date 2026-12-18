<?php

declare(strict_types=1);

namespace Bungalows;

final class Remise
{
    public function calculerRemiseLongueDuree(int $nuits): int
    {
        $db = Base::ouvrir();

        $stmt = $db->prepare(
            'SELECT pourcentage FROM remise
            WHERE min_nuits <= :nuits
            ORDER BY min_nuits DESC
            LIMIT 1'
        );

        $stmt->execute(['nuits' => $nuits]);
        $result = $stmt->fetch(\PDO::FETCH_ASSOC);

        $pourcentage = $result ? (int) $result['pourcentage'] : 0;

        return $pourcentage;
    }


    public function calculerRemiseFidelite(string $email, string $arrivee, string $depart, string $aujourdHui): int
    {
        $db = Base::ouvrir();

        // Compter les séjours déjà effectués par ce client
        $stmt = $db->prepare(
            "SELECT COUNT(*) FROM reservation
            WHERE LOWER(TRIM(email)) = LOWER(TRIM(:email))
            AND statut = 'CONFIRMEE'
            AND depart <= :aujourdHui"
        );

        $stmt->execute([
            'email' => $email,
            'aujourdHui' => $aujourdHui
        ]);

        $nombreSejours = (int) $stmt->fetchColumn();

        // Déterminer le pourcentage de fidélité
        if ($nombreSejours >= 5) {
            $pourcentage = 8;
        } elseif ($nombreSejours >= 2) {
            $pourcentage = 5;
        } else {
            return 0;
        }

        // Vérifier chaque nuit du nouveau séjour
        foreach (Dates::nuits($arrivee, $depart) as $nuit) {
            $jourMois = substr($nuit, 5, 5);

            $stmt = $db->prepare(
                "SELECT COUNT(*) FROM saison s
                JOIN type_saison ts
                ON ts.id = s.id_type_saison
                WHERE ts.nom = 'Haute'
                AND (
                    (s.date_debut <= s.date_fin AND :jour1 BETWEEN s.date_debut AND s.date_fin)
                    OR
                    (s.date_debut > s.date_fin
                    AND (:jour2 >= s.date_debut OR :jour3 <= s.date_fin))
                    )"
            );

            $stmt->execute([
                'jour1' => $jourMois,
                'jour2' => $jourMois,
                'jour3' => $jourMois
            ]);

            if ((int) $stmt->fetchColumn() > 0) {
                // Une nuit en haute saison : aucune remise de fidélité
                return 0;
            }
        }

        return $pourcentage;
    }


    public function calculerMeilleurPourcentage(int $nuits, string $email, string $arrivee, string $depart, string $aujourdHui): int {
        $pourcentageLongueDuree = $this->calculerRemiseLongueDuree($nuits);

        $pourcentageFidelite = $this->calculerRemiseFidelite($email, $arrivee, $depart, $aujourdHui);

        // En cas d'égalité, la longue durée est prioritaire.
        return max($pourcentageLongueDuree, $pourcentageFidelite);
    }
}