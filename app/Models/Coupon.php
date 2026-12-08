<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Codes promo : pourcentage ou montant fixe, avec minimum d'achat,
 * date de fin et nombre d'utilisations maximum.
 */
final class Coupon
{
    public static function all(): array
    {
        return Database::all('SELECT * FROM coupons ORDER BY actif DESC, created_at DESC');
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM coupons WHERE id = ?', [$id]);
    }

    public static function findByCode(string $code): ?array
    {
        return Database::one('SELECT * FROM coupons WHERE code = ?', [strtoupper(trim($code))]);
    }

    /**
     * Vérifie qu'un code est utilisable pour ce sous-total.
     * Renvoie [coupon, ''] ou [null, message d'erreur].
     */
    public static function validate(string $code, int $sousTotal): array
    {
        $c = self::findByCode($code);
        if (!$c || !$c['actif']) {
            return [null, 'Ce code promo n\'existe pas.'];
        }
        if ($c['date_fin'] && $c['date_fin'] < date('Y-m-d')) {
            return [null, 'Ce code promo a expiré.'];
        }
        if ($c['max_utilisations'] !== null && $c['utilisations'] >= $c['max_utilisations']) {
            return [null, 'Ce code promo a déjà été utilisé le nombre de fois prévu.'];
        }
        if ($sousTotal < $c['minimum']) {
            return [null, 'Ce code demande un minimum d\'achat de ' . prix($c['minimum']) . '.'];
        }
        return [$c, ''];
    }

    /** Montant de la remise, jamais plus que le sous-total. */
    public static function discount(array $c, int $sousTotal): int
    {
        $remise = $c['type'] === 'pourcentage'
            ? (int) floor($sousTotal * min(100, (int) $c['valeur']) / 100)
            : (int) $c['valeur'];
        return min($remise, $sousTotal);
    }

    public static function label(array $c): string
    {
        return $c['type'] === 'pourcentage' ? '-' . $c['valeur'] . ' %' : '-' . prix($c['valeur']);
    }

    public static function save(?int $id, array $d): int
    {
        if ($id) {
            Database::update('coupons', $id, $d);
            return $id;
        }
        return Database::insert('coupons', $d);
    }

    public static function delete(int $id): void
    {
        Database::query('DELETE FROM coupons WHERE id = ?', [$id]);
    }

    public static function toggle(int $id): void
    {
        Database::query('UPDATE coupons SET actif = 1 - actif WHERE id = ?', [$id]);
    }
}
