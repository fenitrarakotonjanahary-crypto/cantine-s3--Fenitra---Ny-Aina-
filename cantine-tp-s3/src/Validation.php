<?php

declare(strict_types=1);

namespace App;

use DateTime;
use PDO;


final class Validation
{
    /** Nombre maximum de couverts par jour pour une réservation. */
    public const COUVERTS_MAX = 50;

    /** Durée maximum d'une réservation, en jours (premier et dernier compris). */
    public const DUREE_MAX = 5;

    /** R1 : nom, couverts et menu. */
    public static function saisies(string $client, string $couverts, string $menu, PDO $pdo): ?string
    {
        $client = trim($client);
        if ($client === '' || mb_strlen($client) > 40) {
            return 'R1 : le nom du client doit contenir de 1 à 40 caractères.';
        }

        // Chiffres uniquement : refuse "abc", "12,5", "-3", "1.5" ...
        $couverts = trim($couverts);
        if (!preg_match('/^[0-9]+$/', $couverts)
            || (int) $couverts < 1
            || (int) $couverts > self::COUVERTS_MAX) {
            return 'R1 : le nombre de couverts par jour doit être un entier de 1 à ' . self::COUVERTS_MAX . '.';
        }

        $stmt = $pdo->prepare('SELECT COUNT(*) FROM menus WHERE code = :code');
        $stmt->execute([':code' => $menu]);
        if ((int) $stmt->fetchColumn() === 0) {
            return 'R1 : ce menu n\'existe pas.';
        }

        return null;
    }

    /** R2 : dates réelles au format AAAA-MM-JJ, fin pas avant début, durée de 5 jours au plus. */
    public static function dates(string $debut, string $fin): ?string
    {
        $dDebut = self::lireDate($debut);
        $dFin = self::lireDate($fin);
        if ($dDebut === null || $dFin === null) {
            return 'R2 : les dates doivent être au format AAAA-MM-JJ et exister vraiment.';
        }

        $ecart = (int) $dDebut->diff($dFin)->format('%r%a');
        if ($ecart < 0) {
            return 'R2 : la date de fin ne peut pas être avant la date de début.';
        }

        $duree = $ecart + 1;   // premier et dernier jour compris
        if ($duree > self::DUREE_MAX) {
            return 'R2 : la durée est de ' . $duree . ' jours, le maximum est de ' . self::DUREE_MAX . ' jours.';
        }

        return null;
    }

    /** Transforme "AAAA-MM-JJ" en DateTime, ou null si le texte n'est pas une vraie date. */
    public static function lireDate(string $texte): ?DateTime
    {
        $d = DateTime::createFromFormat('!Y-m-d', $texte);

        return ($d !== false && $d->format('Y-m-d') === $texte) ? $d : null;
    }
}