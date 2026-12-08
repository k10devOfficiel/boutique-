<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Clients : reconstitués à partir des commandes (un client = un numéro de téléphone).
 * Pas de compte client : on commande sans s'inscrire.
 */
final class Customer
{
    private static function ca(): string
    {
        return "('" . implode("','", Order::CA) . "')";
    }

    public static function all(string $q = '', string $tri = 'depense'): array
    {
        $where = '';
        $params = [];
        if ($q !== '') {
            $where = ' WHERE client_nom LIKE ? OR client_tel LIKE ?';
            $params = ["%$q%", "%$q%"];
        }
        $ordre = match ($tri) {
            'recent' => 'derniere DESC',
            'commandes' => 'commandes DESC, depense DESC',
            default => 'depense DESC, commandes DESC',
        };
        return Database::all(
            'SELECT client_tel AS telephone,
                    SUBSTRING_INDEX(GROUP_CONCAT(client_nom ORDER BY created_at DESC SEPARATOR \'|\'), \'|\', 1) AS nom,
                    SUBSTRING_INDEX(GROUP_CONCAT(COALESCE(zone_nom, \'\') ORDER BY created_at DESC SEPARATOR \'|\'), \'|\', 1) AS zone,
                    COUNT(*) AS commandes,
                    COALESCE(SUM(CASE WHEN statut IN ' . self::ca() . ' THEN total END), 0) AS depense,
                    MIN(created_at) AS premiere,
                    MAX(created_at) AS derniere
             FROM orders' . $where . '
             GROUP BY client_tel ORDER BY ' . $ordre . ' LIMIT 500',
            $params
        );
    }

    public static function orders(string $telephone): array
    {
        return Database::all('SELECT * FROM orders WHERE client_tel = ? ORDER BY created_at DESC', [$telephone]);
    }

    public static function stats(): array
    {
        return Database::one(
            'SELECT (SELECT COUNT(*) FROM customers) AS comptes, COUNT(*) AS clients, COALESCE(SUM(n > 1), 0) AS fideles
             FROM (SELECT customer_id, COUNT(*) AS n FROM orders WHERE customer_id IS NOT NULL AND statut IN ' . self::ca() . ' GROUP BY customer_id) t'
        ) ?? ['comptes' => 0, 'clients' => 0, 'fideles' => 0];
    }
}
