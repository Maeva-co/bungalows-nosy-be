<?php

declare(strict_types=1);

namespace Bungalows;

final class Taxe
{
    public function calculerTaxeTouristique(int $adultes, int $nuits): int {
        $nuitsTaxees = min($nuits, 7);

        // 2 000 Ar par adulte et par nuit
        return $adultes * $nuitsTaxees * 2000;
    }
}
