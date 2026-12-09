<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Comptes clients : inscription et connexion par numéro de téléphone + mot de passe.
 * La session client est séparée de celle du vendeur ($_SESSION['customer_id']).
 */
final class Account
{
    /** Garde uniquement les chiffres d'un numéro : « 07 00 00 00 01 » devient « 0700000001 ». */
    public static function digits(string $telephone): string
    {
        return preg_replace('/\D/', '', $telephone);
    }

    public static function check(): bool
    {
        return !empty($_SESSION['customer_id']);
    }

    public static function id(): ?int
    {
        return isset($_SESSION['customer_id']) ? (int) $_SESSION['customer_id'] : null;
    }

    /** Le client connecté (sans le mot de passe), ou null. */
    public static function current(): ?array
    {
        static $client = false;
        if ($client === false) {
            $client = self::check() ? self::find(self::id()) : null;
            if (self::check() && !$client) {
                unset($_SESSION['customer_id']); // compte supprimé entre-temps
            }
        }
        return $client;
    }

    public static function find(int $id): ?array
    {
        return Database::one(
            'SELECT c.id, c.nom, c.telephone, c.zone_id, c.adresse, c.created_at, z.nom AS zone_nom
             FROM customers c LEFT JOIN delivery_zones z ON z.id = c.zone_id WHERE c.id = ?',
            [$id]
        );
    }

    public static function exists(string $telephone): bool
    {
        return (bool) Database::value('SELECT 1 FROM customers WHERE telephone = ?', [self::digits($telephone)]);
    }

    /** Crée le compte et connecte le client. Retourne l'id. */
    public static function register(string $nom, string $telephone, string $motDePasse): int
    {
        $id = Database::insert('customers', [
            'nom' => $nom,
            'telephone' => self::digits($telephone),
            'mot_de_passe' => password_hash($motDePasse, PASSWORD_DEFAULT),
        ]);
        self::login($id);
        return $id;
    }

    public static function attempt(string $telephone, string $motDePasse): bool
    {
        $c = Database::one('SELECT id, mot_de_passe FROM customers WHERE telephone = ?', [self::digits($telephone)]);
        if (!$c || !password_verify($motDePasse, $c['mot_de_passe'])) {
            return false;
        }
        self::login((int) $c['id']);
        return true;
    }

    private static function login(int $id): void
    {
        session_regenerate_id(true); // nouvelle session après connexion
        $_SESSION['customer_id'] = $id;
        Database::query('UPDATE customers SET derniere_connexion = NOW() WHERE id = ?', [$id]);
    }

    public static function logout(): void
    {
        unset($_SESSION['customer_id'], $_SESSION['mes_commandes']);
        session_regenerate_id(true);
    }

    /** Mémorise nom, zone et adresse pour pré-remplir la prochaine commande. */
    public static function updateProfile(int $id, string $nom, ?int $zoneId, ?string $adresse): void
    {
        Database::query('UPDATE customers SET nom = ?, zone_id = ?, adresse = ? WHERE id = ?', [$nom, $zoneId ?: null, $adresse ?: null, $id]);
    }

    public static function changePassword(int $id, string $actuel, string $nouveau): bool
    {
        $hash = (string) Database::value('SELECT mot_de_passe FROM customers WHERE id = ?', [$id]);
        if (!password_verify($actuel, $hash)) {
            return false;
        }
        Database::query('UPDATE customers SET mot_de_passe = ? WHERE id = ?', [password_hash($nouveau, PASSWORD_DEFAULT), $id]);
        return true;
    }

    /**
     * Programme de fidélité automatique : toutes les N commandes, la suivante a une remise.
     * Ex. N = 5 : après 4 commandes livrées, la 5e est à -10 %. Rien à gérer pour le vendeur.
     */
    public static function fidelite(int $id): array
    {
        $n = (int) Setting::get('fidelite_toutes', '5');
        $pct = max(0, min(50, (int) Setting::get('fidelite_remise', '10')));
        if ($n < 2 || $pct === 0) {
            return ['actif' => false, 'disponible' => false, 'tampons' => 0, 'cible' => 0, 'remise' => 0];
        }
        $cible = $n - 1;
        $c = Database::one(
            "SELECT COALESCE(SUM(statut = 'livree' AND (coupon_code IS NULL OR coupon_code <> 'FIDELITE')), 0) AS tampons,
                    COALESCE(SUM(coupon_code = 'FIDELITE' AND statut <> 'annulee'), 0) AS utilises
             FROM orders WHERE customer_id = ?",
            [$id]
        );
        $tampons = (int) $c['tampons'];
        $utilises = (int) $c['utilises'];
        $disponible = intdiv($tampons, $cible) > $utilises;
        return [
            'actif' => true,
            'disponible' => $disponible,
            'tampons' => $disponible ? $cible : max(0, min($cible - 1, $tampons - $utilises * $cible)),
            'cible' => $cible,
            'remise' => $pct,
        ];
    }

    /** Mot de passe défini par le vendeur (code provisoire). */
    public static function setPassword(int $id, string $motDePasse): void
    {
        Database::query('UPDATE customers SET mot_de_passe = ? WHERE id = ?', [password_hash($motDePasse, PASSWORD_DEFAULT), $id]);
    }

    /** Les commandes du client, la plus récente d'abord. */
    public static function orders(int $id): array
    {
        return Database::all(
            'SELECT o.*, (SELECT SUM(quantite) FROM order_items oi WHERE oi.order_id = o.id) AS nb_articles
             FROM orders o WHERE o.customer_id = ? ORDER BY o.created_at DESC, o.id DESC',
            [$id]
        );
    }

    /** Résumé pour l'espace vendeur : comptes, commandes et montant payé. */
    public static function adminList(string $q = ''): array
    {
        $where = '';
        $params = [];
        if ($q !== '') {
            // Recherche par nom, et par téléphone seulement si la saisie contient des chiffres
            // (sinon « %% » ferait remonter tous les clients).
            $where = ' WHERE c.nom LIKE ?';
            $params = ["%$q%"];
            $chiffres = self::digits($q);
            if ($chiffres !== '') {
                $where .= ' OR c.telephone LIKE ?';
                $params[] = "%$chiffres%";
            }
        }
        return Database::all(
            "SELECT c.id, c.nom, c.telephone, c.created_at, c.derniere_connexion, z.nom AS zone,
                    COUNT(o.id) AS commandes,
                    COALESCE(SUM(CASE WHEN o.statut IN ('confirmee','expediee','livree') THEN o.total END), 0) AS depense,
                    MAX(o.created_at) AS derniere
             FROM customers c
             LEFT JOIN delivery_zones z ON z.id = c.zone_id
             LEFT JOIN orders o ON o.customer_id = c.id" . $where . '
             GROUP BY c.id ORDER BY depense DESC, commandes DESC LIMIT 500',
            $params
        );
    }
}
