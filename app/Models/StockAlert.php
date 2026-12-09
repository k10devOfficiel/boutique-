<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Alertes « Préviens-moi au retour » sur une taille épuisée. */
final class StockAlert
{
    public static function add(int $variantId, int $customerId): void
    {
        Database::query(
            'INSERT INTO stock_alerts (variant_id, customer_id) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE notified_at = NULL, created_at = NOW()',
            [$variantId, $customerId]
        );
    }

    /** Alertes dont le stock est revenu et que le vendeur n'a pas encore envoyées. */
    public static function ready(int $limite = 50): array
    {
        return Database::all(
            'SELECT a.id, a.created_at, c.nom AS client_nom, c.telephone, v.taille, v.couleur, v.stock,
                    p.id AS product_id, p.nom AS produit, p.slug
             FROM stock_alerts a
             JOIN product_variants v ON v.id = a.variant_id
             JOIN products p ON p.id = v.product_id AND p.actif = 1
             JOIN customers c ON c.id = a.customer_id
             WHERE a.notified_at IS NULL AND v.stock > 0
             ORDER BY a.created_at LIMIT ' . max(1, $limite)
        );
    }

    public static function waiting(): int
    {
        return (int) Database::value(
            'SELECT COUNT(*) FROM stock_alerts a JOIN product_variants v ON v.id = a.variant_id WHERE a.notified_at IS NULL AND v.stock <= 0'
        );
    }

    public static function find(int $id): ?array
    {
        foreach (self::ready(500) as $a) {
            if ((int) $a['id'] === $id) {
                return $a;
            }
        }
        return null;
    }

    public static function markNotified(int $id): void
    {
        Database::query('UPDATE stock_alerts SET notified_at = NOW() WHERE id = ?', [$id]);
    }

    public static function message(array $a): string
    {
        $prenom = explode(' ', trim($a['client_nom']))[0];
        return "Bonne nouvelle $prenom ! " . $a['produit'] . ' en taille ' . $a['taille']
            . ($a['couleur'] !== '' ? ' (' . mb_strtolower($a['couleur'], 'UTF-8') . ')' : '')
            . ' est de retour chez ' . setting('boutique_nom') . ".\nIl en reste " . $a['stock'] . ', réserve-le ici : '
            . absolute_url(url('produit/' . $a['product_id'] . '/' . $a['slug']));
    }
}
