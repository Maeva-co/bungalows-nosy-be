<?php

declare(strict_types=1);

namespace Bungalows;

final class Remise
{
    public function calculerRemiseLongueDuree(int $nuits, int $sousTotal): int {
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

        return intdiv($sousTotal * $pourcentage + 50, 100);
    }
}
