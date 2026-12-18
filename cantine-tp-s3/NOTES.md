# NOTES du binôme

## Le binôme

| | Nom et prénom | Numéro d'étudiant | Identifiant GitHub ou GitLab |
|---|---|---|---|
| Étudiant A | RAKOTONJANAHARY Fenitra Nomena| ETU004967 | fenitrarakotonjanahary-crypto|
| Étudiant B | RAZAFINDRAVAHY Andry Ny Aina| ETU004668 | razafynewt-design|

Adresse du dépôt public : https://github.com/fenitrarakotonjanahary-crypto/cantine-s3--Fenitra---Ny-Aina-.git

---

## Aide-mémoire

### Flight : lire un formulaire et réafficher la page

```php
Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();   // tableau : nom du champ => valeur
    $client = $donnees['client'] ?? '';              // '' si le champ est absent

    // ... contrôles, enregistrement ...

    Flight::render('accueil', [
        // mêmes clés que dans la route GET / : reservations, menus, message, type, saisie, dateJour
    ]);
});

Flight::route('POST /annuler/@id', function (string $id) {
    // $id vient de l'adresse : /annuler/6 donne '6'
});
```

### PDO : requête préparée

```php
$pdo = Database::connexion();

$stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
$stmt->execute([':code' => $menu]);
$prix = $stmt->fetchColumn();        // false si aucune ligne

$stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
$stmt->execute([':id' => $id]);
$ligne = $stmt->fetch();             // tableau, ou false si aucune ligne
```

- `INSERT` et `UPDATE` : même principe, avec `execute([...])`. `$pdo->lastInsertId()` donne le numéro créé.
- `SUM(colonne)` additionne, `COALESCE(SUM(colonne), 0)` donne 0 quand il n'y a aucune ligne.
- Les dates `AAAA-MM-JJ` se comparent comme du texte : `'2026-03-10' <= '2026-03-12'` est vrai, en PHP comme en SQL.

### Dates en PHP

```php
// Écart en jours entre deux dates (négatif si la seconde est avant la première)
$a = new DateTime('2026-03-02');
$b = new DateTime('2026-03-10');
$ecart = (int) $a->diff($b)->format('%r%a');      // 8

// Vérifier qu'une date existe vraiment
$d = DateTime::createFromFormat('!Y-m-d', $texte);
$valide = $d !== false && $d->format('Y-m-d') === $texte;   // 2026-02-30 : faux

// Passer au jour suivant
$jour = new DateTime('2026-03-10');
$jour->modify('+1 day');                           // 2026-03-11
```

### Argent : entiers seulement

```php
$dixPourCent = intdiv($montant * 10, 100);   // division entière : pas de virgule
```

Pour l'arrondi à la centaine supérieure, les résultats à obtenir sont : 4 950 → 5 000, 5 000 → 5 000, 5 001 → 5 100.
Cherchez une méthode avec `intdiv` ou avec `%` (le reste de la division), puis vérifiez-la sur ces trois valeurs.

---

## Nos décisions

(Écrivez ici les choix du binôme : où se trouve chaque règle, pourquoi, les difficultés.)

---

## Réponses aux questions de réflexion

### Niveau 1

1. Les contrôles du navigateur (champ « nombre », champ « date ») ne protègent pas vraiment le serveur : l'utilisateur peut les contourner (outils de développement, curl, formulaire modifié, ancien navigateur) et envoyer n'importe quelle valeur directement à POST /reserver. Le navigateur sert seulement à aider l'utilisateur ; la vraie sécurité est dans le code PHP, qui ne doit jamais faire confiance à ce qui vient du client. C'est aussi pour cela que les champs sont en texte libre dans ce TP : on peut tester « abc » ou « 10/04/2026 » et voir que le serveur les refuse
2. La règle est appliquée dans la requête SQL de Disponibilite::couvertsReserves() (fichier src/Disponibilite.php), avec la condition statut = 'confirmee' dans le WHERE du SUM(couverts). Comme tout passe par cette seule méthode, les réservations annulées ne sont jamais comptées. Si on l'oubliait, Mme Hanta verrait des jours « complets » alors que des clients ont annulé : des demandes valides seraient refusées à tort en R4 et la cuisine resterait à moitié vide (par exemple le 2026-03-10, 50 couverts de la réservation n° 4, annulée, seraient comptés en trop, et le cas N1-22 serait refusé au lieu d'être accepté)
3. Quand une saisie viole plusieurs règles, un ordre fixe garantit qu'un seul message s'affiche et toujours le même : le résultat est prévisible, les tests sont reproductibles et l'utilisateur corrige les erreurs une par une. L'ordre sert aussi à ne faire les contrôles coûteux ou dépendants qu'après les précédents : R4 lit la base et suppose des dates valides, donc elle ne doit venir qu'après R1 et R2. Exemple : du « 2026-03-02 » au « 2026-03-01 » (date du jour 2026-03-02) viole R2 (la fin est avant le début) et R3 (le début n'est pas 2 jours après la date du jour) ; c'est R2 qui s'affiche, car R2 est contrôlée avant R3

### Niveau 2

1. 
2. 
3. 
