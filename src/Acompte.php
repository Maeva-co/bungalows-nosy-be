<?php

declare(strict_types=1);

namespace Bungalows;

final class Acompte
{
    public function calculerAcompte(int $net, string $arrivee, string $aujourdHui): int {
        // Calculer le nombre de jours avant l'arrivée.
        $joursAvantArrivee = Dates::ecartJours($aujourdHui, $arrivee);

        // Si l'arrivée est dans moins de 7 jours,
        // le client doit payer la totalité du net.
        if ($joursAvantArrivee < 7) {
            return $net;
        }

        // Calculer 30 % du net.
        $trentePourCent = $net * 30;

        // Arrondir au millier d'ariary supérieur.
        $acompte = intdiv($trentePourCent + 99999, 100000) * 1000;
        // L'acompte ne dépasse jamais le montant net.
        return min($acompte, $net);
    }
}
