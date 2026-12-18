<?php

declare(strict_types=1);

namespace App;

use PDO;

/**
 * Règle R8 : annulation avec remboursement (T6).
 */
final class Annulation
{
    /** Pourcentage remboursé selon l'écart ; null = annulation refusée (déjà commencée). */
    public static function pourcentage(int $ecart): ?int
    {
        if ($ecart < 0) {
            return null;
        }
        if ($ecart >= 7) {
            return 100;
        }
        if ($ecart >= 3) {
            return 50;
        }

        return 0;
    }

    /**
     * Annule la réservation $id à la date du jour $dateJour.
     * Renvoie [message d'erreur ou null, remboursement, pourcentage].
     * Un refus ne modifie rien dans la base.
     *
     * @return array{0: ?string, 1: int, 2: int}
     */
    public static function annuler(PDO $pdo, string $id, string $dateJour): array
    {
        $jour = Validation::lireDate($dateJour);
        if ($jour === null) {
            return ['R8 : la date du jour doit être au format AAAA-MM-JJ et exister vraiment.', 0, 0];
        }

        $stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $reservation = preg_match('/^[0-9]+$/', $id) ? $stmt->fetch() : false;
        if ($reservation === false) {
            return ['R8 : la réservation n° ' . $id . ' n\'existe pas.', 0, 0];
        }
        if ($reservation['statut'] === 'annulee') {
            return ['R8 : la réservation n° ' . $id . ' est déjà annulée.', 0, 0];
        }

        $debut = Validation::lireDate((string) $reservation['date_debut']);
        $ecart = (int) $jour->diff($debut)->format('%r%a');
        $pct = self::pourcentage($ecart);
        if ($pct === null) {
            return ['R8 : la réservation n° ' . $id . ' a déjà commencé, on ne peut plus l\'annuler.', 0, 0];
        }

        $remboursement = intdiv((int) $reservation['montant'] * $pct, 100);

        // Le statut change, la ligne reste ; le montant d'origine n'est pas touché.
        $maj = $pdo->prepare(
            "UPDATE reservations
                SET statut = 'annulee', date_annulation = :jour, remboursement = :remb
              WHERE id = :id AND statut = 'confirmee'"
        );
        $maj->execute([':jour' => $dateJour, ':remb' => $remboursement, ':id' => $id]);

        return [null, $remboursement, $pct];
    }
}