<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Annulation;
use App\Database;
use App\Disponibilite;
use App\Tarification;
use App\Validation;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        // texte affiché en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
});

// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).

// T1 : réservation. Contrôles R1, R2, R3, R4 dans cet ordre ; le premier refus s'affiche seul.
Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();
    $donnees = Flight::request()->data->getData();

    // Lecture du formulaire (un champ absent ou non textuel devient '').
    $lire = static fn (string $nom): string => is_string($donnees[$nom] ?? null) ? $donnees[$nom] : '';
    $client = trim($lire('client'));
    $menu = $lire('menu');
    $couverts = trim($lire('couverts'));
    $debut = trim($lire('date_debut'));
    $fin = trim($lire('date_fin'));
    $dateJour = trim($lire('date_jour'));

    $erreur = Validation::saisies($client, $couverts, $menu, $pdo)         // R1
        ?? Validation::dates($debut, $fin)                                 // R2
        ?? Disponibilite::delai($dateJour, $debut)                         // R3
        ?? Disponibilite::verifier($pdo, $debut, $fin, (int) $couverts);   // R4

    if ($erreur === null) {
        // R5, R6, R7 : calcul du montant (src/Tarification.php).
        $stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
        $stmt->execute([':code' => $menu]);
        $prix = (int) $stmt->fetchColumn();

        $jours = (int) Validation::lireDate($debut)->diff(Validation::lireDate($fin))->format('%a') + 1;
        $ecart = (int) Validation::lireDate($dateJour)->diff(Validation::lireDate($debut))->format('%r%a');
        $montant = Tarification::montant($prix, (int) $couverts, $jours, $ecart);

        $stmt = $pdo->prepare(
            "INSERT INTO reservations
                (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
             VALUES (:client, :menu, :couverts, :debut, :fin, :montant, 'confirmee', :jour)"
        );
        $stmt->execute([
            ':client' => $client,
            ':menu' => $menu,
            ':couverts' => (int) $couverts,
            ':debut' => $debut,
            ':fin' => $fin,
            ':montant' => $montant,
            ':jour' => $dateJour,
        ]);
        $message = 'Réservation n° ' . $pdo->lastInsertId() . ' enregistrée pour ' . $client
            . ', du ' . $debut . ' au ' . $fin . ' (montant : ' . number_format($montant, 0, '', ' ') . ' Ar).';
    }

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $erreur ?? $message,
        'type' => $erreur === null ? 'succes' : 'erreur',
        'saisie' => $erreur === null ? [] : [   // en cas de refus, on remet la saisie dans le formulaire
            'client' => $client, 'menu' => $menu, 'couverts' => $couverts,
            'date_debut' => $debut, 'date_fin' => $fin,
        ],
        'dateJour' => $dateJour !== '' ? $dateJour : '2026-03-02',
    ]);
});


// T6 : annulation avec remboursement (R8).
Flight::route('POST /annuler/@id', function (string $id) {
    $pdo = Database::connexion();
    $donnees = Flight::request()->data->getData();
    $dateJour = trim(is_string($donnees['date_jour'] ?? null) ? $donnees['date_jour'] : '');

    [$erreur, $remboursement, $pct] = Annulation::annuler($pdo, $id, $dateJour);

    $message = $erreur ?? 'Réservation n° ' . $id . ' annulée : remboursement de '
        . number_format($remboursement, 0, '', ' ') . ' Ar (' . $pct . ' %).';

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $erreur === null ? 'succes' : 'erreur',
        'saisie' => [],
        'dateJour' => $dateJour !== '' ? $dateJour : '2026-03-02',
    ]);
});


Flight::start();