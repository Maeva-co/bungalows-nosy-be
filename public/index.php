<?php
declare(strict_types=1);

// Lancer : php -S localhost:8000 -t public   (depuis le dossier du projet)
require __DIR__ . '/../vendor/autoload.php';

use Bungalows\Base;
use Bungalows\Reservation;

Flight::set('flight.views.path', __DIR__ . '/../app/views');

/**
 * Affiche la page. Variables transmises à la vue (toutes facultatives) :
 *   saisie    : tableau des champs du formulaire, pour les réafficher
 *   resultat  : ['erreurs' => [textes], 'lignes' => [[libellé, valeur], ...],
 *                'detail' => [[nuit, prix], ...], 'reservable' => true|false]
 *   message   : ['type' => 'ok' | 'erreur', 'texte' => '...']
 */
function page(array $extra = []): void
{
    $db = Base::ouvrir();
    Flight::render('accueil', $extra + [
        'bungalows' => $db->query('SELECT * FROM bungalow ORDER BY id')->fetchAll(),
        'reservations' => $db->query('SELECT r.*, b.nom AS bungalow FROM reservation r JOIN bungalow b ON b.id = r.id_bungalow ORDER BY r.arrivee, r.id')->fetchAll(),
        'jour' => jourDuFormulaire(),
        'saisie' => [],
        'resultat' => null,
        'message' => null,
    ]);
}

/** Lit les champs du formulaire de demande de séjour. */
function demande(): array
{
    $d = Flight::request()->data;
    return [
        'id_bungalow' => (int) $d->id_bungalow,
        'nom_client' => trim((string) $d->nom_client),
        'email' => trim((string) $d->email),
        'arrivee' => (string) $d->arrivee,
        'depart' => (string) $d->depart,
        'adultes' => (int) $d->adultes,
        'enfants' => (int) $d->enfants,
    ];
}

/** Date du jour du formulaire (simulation). Par défaut : la vraie date du jour. */
function jourDuFormulaire(): string
{
    $jour = (string) (Flight::request()->data->jour ?: Flight::request()->query->jour);
    return $jour !== '' ? $jour : date('Y-m-d');
}

function devis(): void
{
    $saisie = demande();
    $jour = jourDuFormulaire();

    $db = Base::ouvrir();
    // $requete = $db->prepare('SELECT capacite FROM bungalow WHERE id = ?');
    $requete = $db->prepare('SELECT capacite, prix_base FROM bungalow WHERE id = ?');
    $requete->execute([$saisie['id_bungalow']]);
    $bungalow = $requete->fetch();

    $erreurs = \Bungalows\Validation::verifierDates(
        $saisie['arrivee'],
        $saisie['depart'],
        $jour
    );

    if ($bungalow !== false) {
        $erreursCapacite = \Bungalows\Validation::verifierCapacite(
            $saisie['adultes'],
            $saisie['enfants'],
            (int) $bungalow['capacite']
        );
        $erreurs = array_merge($erreurs, $erreursCapacite);
    }

    $erreursDuree = \Bungalows\Validation::verifierDuree(
        $saisie['arrivee'],
        $saisie['depart'],
        $saisie['adultes']
    );
    $erreurs = array_merge($erreurs, $erreursDuree);

    // Vérifier la durée minimale du séjour
    if (empty($erreurs)) {
        $erreursSejour = \Bungalows\Validation::verifierSejourMinimal(
            $db,
            $saisie['arrivee'],
            $saisie['depart']
        );
        $erreurs = array_merge($erreurs, $erreursSejour);
    }


    // Préparer les informations du devis
    $detail = [];
    $lignes = [];

    // Calculer les prix uniquement si les validations sont réussies
    if (empty($erreurs) && $bungalow !== false) {
        // Calculer le prix de chaque nuit
        $detail = \Bungalows\Tarification::detailNuits(
            $db,
            $saisie['arrivee'],
            $saisie['depart'],
            (int) $bungalow['prix_base']
        );

        // Calculer le total du séjour
        $total = 0;
        foreach ($detail as [$nuit, $prix]) {
            $total += $prix;
        }

        $lignes[] = ['Total des nuits', $total];
    }

    $resultat = [
        'erreurs' => $erreurs,
        'lignes' => $lignes,
        'detail' => $detail,
        'reservable' => empty($erreurs)
    ];

    page([
        'saisie' => $saisie,
        'resultat' => $resultat,
        'message' => null
    ]);
}

function annuler(string $id): void
{
    $db = Base::ouvrir();

    // 1. Rechercher la réservation
    $requete = $db->prepare(
        "SELECT * FROM reservation WHERE id = ?"
    );

    $requete->execute([(int) $id]);

    $reservation = $requete->fetch();

    // 2. Vérifier que la réservation existe
    if ($reservation === false) {
        page([
            'message' => [
                'type' => 'erreur',
                'texte' => 'Réservation introuvable.'
            ]
        ]);
        return;
    }

    // 3. Vérifier que la réservation est encore confirmée
    if ($reservation['statut'] !== 'CONFIRMEE') {
        page([
            'message' => [
                'type' => 'erreur',
                'texte' => 'Cette réservation est déjà annulée.'
            ]
        ]);
        return;
    }

    // 4. Récupérer la date d'annulation
    $jour = jourDuFormulaire();

    // 5. Calculer la pénalité
    $calcul = \Bungalows\Annulation::calculerPenalite(
        $db,
        $jour,
        $reservation['arrivee'],
        (int) $reservation['net'],
        (int) $reservation['verse']
    );

    // 6. Enregistrer l'annulation
    $requete = $db->prepare(
        "UPDATE reservation
         SET statut = 'ANNULEE',
             penalite = :penalite,
             remboursement = :remboursement,
             annulee_le = :date
         WHERE id = :id
         AND statut = 'CONFIRMEE'"
    );

    $requete->execute([
        'penalite' => $calcul['penalite'],
        'remboursement' => $calcul['remboursement'],
        'date' => $jour,
        'id' => (int) $id
    ]);

    // 7. Afficher le résultat
    page([
        'message' => [
            'type' => 'ok',
            'texte' => 'Réservation annulée avec succès.'
        ]
    ]);
}


Flight::route('GET /', fn () => page());

// À AJOUTER PAR VOUS (voir tp-etudiant.md) :
//   POST /devis          calcule et affiche le devis, ou les refus
Flight::route('POST /devis', 'devis');

//   POST /reserver       enregistre la réservation
Flight::route('POST /reserver', [Reservation::class, 'index']);
//   POST /annuler/@id    annule une réservation

Flight::route('POST /annuler/@id', 'annuler');


Flight::start();
