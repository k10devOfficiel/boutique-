<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Zones de livraison (communes, quartiers) et leurs frais.
 */
final class DeliveryZone
{
    public static function active(): array
    {
        return Database::all('SELECT * FROM delivery_zones WHERE actif = 1 ORDER BY ordre, nom');
    }

    public static function all(): array
    {
        return Database::all(
            'SELECT z.*, (SELECT COUNT(*) FROM orders o WHERE o.zone_id = z.id) AS nb_commandes
             FROM delivery_zones z ORDER BY z.ordre, z.nom'
        );
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM delivery_zones WHERE id = ?', [$id]);
    }

    public static function save(?int $id, array $d): int
    {
        if ($id) {
            Database::update('delivery_zones', $id, $d);
            return $id;
        }
        return Database::insert('delivery_zones', $d);
    }

    public static function delete(int $id): void
    {
        Database::query('DELETE FROM delivery_zones WHERE id = ?', [$id]);
    }

    public static function toggle(int $id): void
    {
        Database::query('UPDATE delivery_zones SET actif = 1 - actif WHERE id = ?', [$id]);
    }
}
