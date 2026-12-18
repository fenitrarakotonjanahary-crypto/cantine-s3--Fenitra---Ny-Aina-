<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * Règles R3 et R4 : délai de préparation et disponibilité (T3).
 * Chaque méthode renvoie null si tout est correct, sinon le message d'erreur.
 */
final class Disponibilite
{
    /** Capacité de la cuisine, en couverts par jour. */
    public const CAPACITE = 120;

    /** Délai minimum entre la date du jour et le premier jour, en jours. */
    public const DELAI_MIN = 2;

    /** R3 : le premier jour doit tomber au moins 2 jours après la date du jour. */
    public static function delai(string $dateJour, string $debut): ?string
    {
        $dJour = Validation::lireDate($dateJour);
        $dDebut = Validation::lireDate($debut);
        if ($dJour === null || $dDebut === null) {
            return 'R3 : la date du jour doit être au format AAAA-MM-JJ et exister vraiment.';
        }

        $ecart = (int) $dJour->diff($dDebut)->format('%r%a');
        if ($ecart < self::DELAI_MIN) {
            return 'R3 : il faut réserver au moins ' . self::DELAI_MIN . ' jours à l\'avance.';
        }

        return null;
    }

    /** Couverts déjà réservés un jour donné : seulement les réservations confirmées. */
    public static function couvertsReserves(PDO $pdo, string $jour): int
    {
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0)
               FROM reservations
              WHERE statut = 'confirmee'
                AND date_debut <= :jour
                AND date_fin   >= :jour"
        );
        $stmt->execute([':jour' => $jour]);

        return (int) $stmt->fetchColumn();
    }

    /** R4 : pour chaque jour de la période, déjà réservés + demandés <= 120. */
    public static function verifier(PDO $pdo, string $debut, string $fin, int $couverts): ?string
    {
        $jour = Validation::lireDate($debut);
        $dernier = Validation::lireDate($fin);
        if ($jour === null || $dernier === null) {
            return 'R4 : dates invalides.';
        }

        while ($jour <= $dernier) {
            $texte = $jour->format('Y-m-d');
            $deja = self::couvertsReserves($pdo, $texte);
            if ($deja + $couverts > self::CAPACITE) {
                return 'R4 : le ' . $texte . ', il reste ' . max(0, self::CAPACITE - $deja)
                    . ' couverts disponibles (' . $deja . ' déjà réservés sur ' . self::CAPACITE . ').';
            }
            $jour->modify('+1 day');
        }

        return null;
    }
}