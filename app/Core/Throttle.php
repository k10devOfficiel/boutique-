<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Freine les essais répétés (connexion, inscription) en les comptant en base.
 * Contrairement à un compteur en session, effacer ses cookies ne remet pas le compteur à zéro.
 */
final class Throttle
{
    public static function ip(): string
    {
        return substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'inconnue'), 0, 45);
    }

    /** Vrai si $cle a déjà atteint $max essais pendant les $minutes dernières minutes. */
    public static function tooMany(string $cle, int $max, int $minutes): bool
    {
        return (int) Database::value(
            'SELECT COUNT(*) FROM login_attempts WHERE cle = ? AND created_at > NOW() - INTERVAL ? MINUTE',
            [mb_substr($cle, 0, 140), $minutes]
        ) >= $max;
    }

    public static function hit(string $cle): void
    {
        Database::query('INSERT INTO login_attempts (cle) VALUES (?)', [mb_substr($cle, 0, 140)]);
        // Ménage : on ne garde qu'une journée d'historique
        if (random_int(1, 50) === 1) {
            Database::query('DELETE FROM login_attempts WHERE created_at < NOW() - INTERVAL 1 DAY');
        }
    }

    public static function clear(string $cle): void
    {
        Database::query('DELETE FROM login_attempts WHERE cle = ?', [mb_substr($cle, 0, 140)]);
    }
}
