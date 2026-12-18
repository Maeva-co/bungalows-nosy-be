<?php

declare(strict_types=1);

namespace Bungalows;

use Bungalows\Base;
use Bungalows\Dates;

final class Reservation
{
    public function reserver(): void
    {
        $saisie = \demande();
        $jour = \jourDuFormulaire();

        $db = Base::ouvrir();
        $transactionOuverte = false;

        try {
            // R15 : verrouiller la base dès le début.
            $db->exec('BEGIN IMMEDIATE');
            $transactionOuverte = true;

            // 1. Vérifier que le bungalow existe.
            $stmt = $db->prepare(
                'SELECT capacite, prix_base FROM bungalow
                WHERE id = :id'
            );
            $stmt->execute(['id' => $saisie['id_bungalow']]);
            $bungalow = $stmt->fetch(\PDO::FETCH_ASSOC);

            // 2. Vérifier les dates.
            $erreurs = Validation::verifierDates($saisie['arrivee'], $saisie['depart'], $jour);

            if ($bungalow === false) {
                $erreurs[] = 'Le bungalow sélectionné n’existe pas.';
            } else {
                $erreurs = array_merge(
                    $erreurs,
                    Validation::verifierCapacite(
                        $saisie['adultes'],
                        $saisie['enfants'],
                        (int) $bungalow['capacite']
                    )
                );
            }

            $erreurs = array_merge(
                $erreurs,
                Validation::verifierDuree(
                    $saisie['arrivee'],
                    $saisie['depart'],
                    $saisie['adultes']
                )
            );

            if (empty($erreurs)) {
                $erreurs = array_merge(
                    $erreurs,
                    Validation::verifierSejourMinimal(
                        $db,
                        $saisie['arrivee'],
                        $saisie['depart']
                    )
                );
            }

            // 3. Vérifier la disponibilité sur la même connexion.
            if (empty($erreurs)) {
                $erreurs = array_merge(
                    $erreurs,
                    $this->checkDisponibilite(
                        $saisie['id_bungalow'],
                        $saisie['arrivee'],
                        $saisie['depart'],
                        $db
                    )
                );
            }

            // En cas d'erreur, ne rien enregistrer.
            if (!empty($erreurs)) {
                $db->exec('ROLLBACK');
                $transactionOuverte = false;

                \page([
                    'saisie' => $saisie,
                    'resultat' => [
                        'erreurs' => $erreurs,
                        'lignes' => [],
                        'detail' => [],
                        'reservable' => false,
                    ],
                    'message' => null,
                ]);
                return;
            }

            // 4. Calculer le prix des nuits.
            $detail = Tarification::detailNuits(
                $db,
                $saisie['arrivee'],
                $saisie['depart'],
                (int) $bungalow['prix_base']
            );

            $nuits = count($detail);
            $sousTotal = 0;

            foreach ($detail as [$nuit, $prix]) {
                $sousTotal += (int) $prix;
            }

            // 5. Calculer la meilleure remise.
            $serviceRemise = new Remise();

            $pourcentage = $serviceRemise->calculerMeilleurPourcentage(
                $nuits,
                $saisie['email'],
                $saisie['arrivee'],
                $saisie['depart'],
                $jour
            );

            $montantRemise = intdiv(
                $sousTotal * $pourcentage + 50,
                100
            );

            $net = $sousTotal - $montantRemise;

            // 6. Calculer la taxe touristique.
            $serviceTaxe = new Taxe();

            $taxe = $serviceTaxe->calculerTaxeTouristique(
                $saisie['adultes'],
                $nuits
            );

            // 7. Calculer l'acompte.
            $serviceAcompte = new Acompte();

            $acompte = $serviceAcompte->calculerAcompte(
                $net,
                $saisie['arrivee'],
                $jour
            );

            // 8. Enregistrer la réservation dans la transaction.
            $stmt = $db->prepare(
                "INSERT INTO reservation (
                    id_bungalow,
                    nom_client,
                    email,
                    arrivee,
                    depart,
                    adultes,
                    enfants,
                    statut,
                    net,
                    taxe,
                    verse,
                    cree_le
                ) VALUES (
                    :id_bungalow,
                    :nom_client,
                    :email,
                    :arrivee,
                    :depart,
                    :adultes,
                    :enfants,
                    'CONFIRMEE',
                    :net,
                    :taxe,
                    :verse,
                    :cree_le
                )"
            );

            $stmt->execute([
                'id_bungalow' => $saisie['id_bungalow'],
                'nom_client' => $saisie['nom_client'],
                'email' => $saisie['email'],
                'arrivee' => $saisie['arrivee'],
                'depart' => $saisie['depart'],
                'adultes' => $saisie['adultes'],
                'enfants' => $saisie['enfants'],
                'net' => $net,
                'taxe' => $taxe,
                'verse' => $acompte,
                'cree_le' => date('Y-m-d H:i:s'),
            ]);

            // 9. Tout est réussi : valider la transaction.
            $db->exec('COMMIT');
            $transactionOuverte = false;

            // Afficher la confirmation après le COMMIT.
            \page([
                'saisie' => $saisie,
                'resultat' => [
                    'erreurs' => [],
                    'lignes' => [
                        ['Nombre de nuits', $nuits],
                        ['Sous-total des nuits', $sousTotal],
                        ['Pourcentage de remise', $pourcentage . ' %'],
                        ['Montant de la remise', $montantRemise],
                        ['Montant net après remise', $net],
                        ['Taxe touristique', $taxe],
                        ['Total du séjour, taxe incluse', $net + $taxe],
                        ['Acompte à payer', $acompte],
                    ],
                    'detail' => $detail,
                    'reservable' => true,
                ],
                'message' => [
                    'type' => 'ok',
                    'texte' => 'La réservation a été enregistrée avec succès.',
                ],
            ]);
        } catch (\Throwable $e) {
            // Toute erreur avant le COMMIT annule l'opération.
            if ($transactionOuverte) {
                $db->exec('ROLLBACK');
            }

            throw $e;
        }
    }

    public function checkDisponibilite(
        int $idBungalow,
        string $arrivee,
        string $depart,
        ?\PDO $db = null
    ): array {
        $erreurs = [];

        // Vérifier les dates.
        $dateArrivee = Dates::lire($arrivee);
        $dateDepart = Dates::lire($depart);

        if (
            $dateArrivee === null
            || $dateDepart === null
            || $dateDepart <= $dateArrivee
        ) {
            return ['Les dates sont invalides.'];
        }

        // Réutiliser la connexion fournie si elle existe.
        $db ??= Base::ouvrir();

        // Vérifier que le bungalow existe.
        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM bungalow
            WHERE id = :idBungalow'
        );
        $stmt->execute(['idBungalow' => $idBungalow]);

        if ((int) $stmt->fetchColumn() === 0) {
            return ["Le bungalow n'existe pas."];
        }

        // Vérifier les réservations confirmées qui se chevauchent.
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
            $erreurs[] =
                'Le bungalow est déjà réservé pour ces dates.';
        }

        // Vérifier les périodes de fermeture.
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
            $erreurs[] =
                'Le bungalow est fermé pour ces dates.';
        }

        return $erreurs;
    }
}
