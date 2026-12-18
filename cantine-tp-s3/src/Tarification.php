<?php

declare(strict_types=1);

namespace App;

final class Tarification
{
    /** R5 : majoration express (en %) quand l'écart est de 2 à 4 jours. */
    public const MAJORATION_EXPRESS = 10;
    public const ECART_EXPRESS_MIN = 2;
    public const ECART_EXPRESS_MAX = 4;

    /** R6 : remise grand groupe (en %) à partir de 100 repas. */
    public const REMISE_GRAND_GROUPE = 10;
    public const REPAS_GRAND_GROUPE = 100;

    /** R7 : arrondi à la centaine d'Ariary supérieure. */
    public const ARRONDI = 100;

    /**
     * Calcule le montant, dans l'ordre : base, majoration, remise, arrondi.
     *
     * @param int $prixCouvert prix d'un couvert (table menus)
     * @param int $couverts    couverts par jour
     * @param int $jours       nombre de jours (premier et dernier compris)
     * @param int $ecart       jours entre la date du jour et le premier jour
     */
    public static function montant(int $prixCouvert, int $couverts, int $jours, int $ecart): int
    {
        $repas = $couverts * $jours;

        // R5 : prix de base, puis majoration express de 10 % si l'écart est de 2 à 4 jours.
        $montant = $repas * $prixCouvert;
        if ($ecart >= self::ECART_EXPRESS_MIN && $ecart <= self::ECART_EXPRESS_MAX) {
            $montant += intdiv($montant * self::MAJORATION_EXPRESS, 100);
        }

        // R6 : remise de 10 % du montant obtenu après majoration, si 100 repas ou plus.
        if ($repas >= self::REPAS_GRAND_GROUPE) {
            $montant -= intdiv($montant * self::REMISE_GRAND_GROUPE, 100);
        }

        // R7 : centaine supérieure (4 950 -> 5 000, 5 000 -> 5 000, 5 001 -> 5 100).
        return intdiv($montant + self::ARRONDI - 1, self::ARRONDI) * self::ARRONDI;
    }
}