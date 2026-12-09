<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Statistiques du tableau de bord : chiffre d'affaires, commandes, panier moyen,
 * meilleures ventes, répartition par catégorie et par zone.
 *
 * Le chiffre d'affaires (CA) = somme des totaux des commandes confirmées, expédiées ou livrées.
 */
final class Stats
{
    public const PERIODES = [
        '7j' => '7 derniers jours',
        '30j' => '30 derniers jours',
        '90j' => '90 derniers jours',
        '12m' => '12 derniers mois',
    ];

    private static function ca(): string
    {
        return "('" . implode("','", Order::CA) . "')";
    }

    /** Début et fin de la période, et de la période précédente (pour comparer). */
    public static function range(string $periode): array
    {
        $jours = match ($periode) {
            '7j' => 7,
            '90j' => 90,
            '12m' => 365,
            default => 30,
        };
        $debut = date('Y-m-d 00:00:00', strtotime('-' . ($jours - 1) . ' days'));
        $fin = date('Y-m-d 23:59:59');
        $debutPrec = date('Y-m-d 00:00:00', strtotime($debut . ' -' . $jours . ' days'));
        $finPrec = date('Y-m-d 23:59:59', strtotime($debut . ' -1 day'));
        return compact('jours', 'debut', 'fin', 'debutPrec', 'finPrec');
    }

    /** Chiffres clés d'une période. */
    public static function kpis(string $debut, string $fin): array
    {
        $l = Database::one(
            'SELECT
                COALESCE(SUM(CASE WHEN statut IN ' . self::ca() . ' THEN total END), 0) AS ca,
                COUNT(CASE WHEN statut IN ' . self::ca() . ' THEN 1 END) AS ventes,
                COUNT(*) AS commandes,
                COUNT(CASE WHEN statut = \'annulee\' THEN 1 END) AS annulees,
                COUNT(CASE WHEN statut = \'nouvelle\' THEN 1 END) AS en_attente,
                COALESCE(SUM(CASE WHEN statut IN ' . self::ca() . ' THEN remise END), 0) AS remises
             FROM orders WHERE created_at BETWEEN ? AND ?',
            [$debut, $fin]
        );
        $articles = (int) Database::value(
            'SELECT COALESCE(SUM(oi.quantite), 0) FROM order_items oi JOIN orders o ON o.id = oi.order_id
             WHERE o.statut IN ' . self::ca() . ' AND o.created_at BETWEEN ? AND ?',
            [$debut, $fin]
        );
        $nouveauxClients = (int) Database::value(
            'SELECT COUNT(*) FROM (SELECT client_tel, MIN(created_at) AS premiere FROM orders GROUP BY client_tel) t
             WHERE t.premiere BETWEEN ? AND ?',
            [$debut, $fin]
        );
        $ca = (int) $l['ca'];
        $ventes = (int) $l['ventes'];
        return [
            'ca' => $ca,
            'ventes' => $ventes,
            'commandes' => (int) $l['commandes'],
            'annulees' => (int) $l['annulees'],
            'en_attente' => (int) $l['en_attente'],
            'remises' => (int) $l['remises'],
            'articles' => $articles,
            'panier_moyen' => $ventes > 0 ? (int) round($ca / $ventes) : 0,
            'taux_annulation' => $l['commandes'] > 0 ? round($l['annulees'] * 100 / $l['commandes'], 1) : 0,
            'nouveaux_clients' => $nouveauxClients,
        ];
    }

    /** Variation en % entre deux valeurs. */
    public static function variation(int|float $actuel, int|float $precedent): ?float
    {
        if ($precedent == 0) {
            return $actuel > 0 ? 100.0 : null;
        }
        return round(($actuel - $precedent) * 100 / $precedent, 1);
    }

    /** CA d'aujourd'hui, de la semaine, du mois et total. */
    public static function quick(): array
    {
        $req = fn(string $condition) => (int) Database::value(
            'SELECT COALESCE(SUM(total), 0) FROM orders WHERE statut IN ' . self::ca() . ($condition ? ' AND ' . $condition : '')
        );
        return [
            'jour' => $req('DATE(created_at) = CURDATE()'),
            'semaine' => $req('created_at >= CURDATE() - INTERVAL 6 DAY'),
            'mois' => $req("created_at >= DATE_FORMAT(CURDATE(), '%Y-%m-01')"),
            'total' => $req(''),
        ];
    }

    /** Bilan du jour, prêt à envoyer sur WhatsApp. */
    public static function dailyReport(): array
    {
        $o = Database::one(
            "SELECT COUNT(*) AS recues,
                    COALESCE(SUM(CASE WHEN statut IN ('confirmee','expediee','livree') THEN total END), 0) AS ca
             FROM orders WHERE DATE(created_at) = CURDATE()"
        );
        $encaisse = Database::one(
            "SELECT COUNT(*) AS nb, COALESCE(SUM(total), 0) AS montant FROM orders WHERE statut = 'livree' AND DATE(paye_le) = CURDATE()"
        );
        $modes = Database::all(
            "SELECT mode_paiement, SUM(total) AS montant FROM orders WHERE statut = 'livree' AND DATE(paye_le) = CURDATE() GROUP BY mode_paiement ORDER BY montant DESC"
        );
        $top = Database::one(
            "SELECT oi.nom, SUM(oi.quantite) AS qte FROM order_items oi JOIN orders o ON o.id = oi.order_id
             WHERE DATE(o.created_at) = CURDATE() AND o.statut <> 'annulee' GROUP BY oi.nom ORDER BY qte DESC LIMIT 1"
        );
        $c = Order::countByStatus();
        return [
            'recues' => (int) $o['recues'],
            'ca' => (int) $o['ca'],
            'livrees' => (int) $encaisse['nb'],
            'encaisse' => (int) $encaisse['montant'],
            'modes' => $modes,
            'top' => $top,
            'a_confirmer' => (int) $c['nouvelle'],
            'en_route' => (int) $c['expediee'],
            'ruptures' => (int) Database::value('SELECT COUNT(*) FROM product_variants v JOIN products p ON p.id = v.product_id WHERE p.actif = 1 AND v.stock <= 0'),
        ];
    }

    public static function dailyMessage(array $b): string
    {
        $m = 'Bilan du ' . date('d/m/Y') . ' (' . setting('boutique_nom') . ")\n\n"
            . 'Commandes reçues : ' . $b['recues'] . "\n"
            . "Chiffre d'affaires du jour : " . prix($b['ca']) . "\n"
            . 'Encaissé (' . $b['livrees'] . ' livraison' . ($b['livrees'] > 1 ? 's' : '') . ') : ' . prix($b['encaisse']) . "\n";
        foreach ($b['modes'] as $mode) {
            $m .= '  ' . $mode['mode_paiement'] . ' : ' . prix($mode['montant']) . "\n";
        }
        if ($b['top']) {
            $m .= 'Article du jour : ' . $b['top']['nom'] . ' (' . $b['top']['qte'] . ")\n";
        }
        return $m . "\nÀ confirmer : " . $b['a_confirmer'] . "\nEn livraison : " . $b['en_route'] . "\nTailles épuisées : " . $b['ruptures'];
    }

    /** Courbe du CA : par jour (ou par mois sur 12 mois), avec les jours vides à 0. */
    public static function series(string $periode): array
    {
        $r = self::range($periode);
        $parMois = $periode === '12m';
        $format = $parMois ? '%Y-%m' : '%Y-%m-%d';
        $lignes = Database::all(
            "SELECT DATE_FORMAT(created_at, '$format') AS jour,
                    COALESCE(SUM(CASE WHEN statut IN " . self::ca() . ' THEN total END), 0) AS ca,
                    COUNT(CASE WHEN statut <> \'annulee\' THEN 1 END) AS commandes
             FROM orders WHERE created_at BETWEEN ? AND ? GROUP BY jour ORDER BY jour',
            [$r['debut'], $r['fin']]
        );
        $parJour = array_column($lignes, null, 'jour');
        $serie = [];
        if ($parMois) {
            for ($i = 11; $i >= 0; $i--) {
                $cle = date('Y-m', strtotime("first day of -$i month"));
                $serie[] = ['cle' => $cle, 'label' => self::mois((int) substr($cle, 5, 2)), 'ca' => (int) ($parJour[$cle]['ca'] ?? 0), 'commandes' => (int) ($parJour[$cle]['commandes'] ?? 0)];
            }
        } else {
            for ($i = $r['jours'] - 1; $i >= 0; $i--) {
                $cle = date('Y-m-d', strtotime("-$i days"));
                $serie[] = ['cle' => $cle, 'label' => date('d/m', strtotime($cle)), 'ca' => (int) ($parJour[$cle]['ca'] ?? 0), 'commandes' => (int) ($parJour[$cle]['commandes'] ?? 0)];
            }
        }
        return $serie;
    }

    private static function mois(int $m): string
    {
        return ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'][$m - 1];
    }

    public static function topProducts(string $debut, string $fin, int $limite = 5): array
    {
        return Database::all(
            'SELECT oi.product_id, oi.nom, SUM(oi.quantite) AS quantite, SUM(oi.total) AS ca,
                    (SELECT pi.fichier FROM product_images pi WHERE pi.product_id = oi.product_id ORDER BY pi.ordre LIMIT 1) AS image
             FROM order_items oi JOIN orders o ON o.id = oi.order_id
             WHERE o.statut IN ' . self::ca() . ' AND o.created_at BETWEEN ? AND ?
             GROUP BY oi.product_id, oi.nom ORDER BY ca DESC LIMIT ' . $limite,
            [$debut, $fin]
        );
    }

    public static function byCategory(string $debut, string $fin): array
    {
        return Database::all(
            'SELECT c.nom, SUM(oi.total) AS ca, SUM(oi.quantite) AS quantite
             FROM order_items oi
             JOIN orders o ON o.id = oi.order_id
             JOIN products p ON p.id = oi.product_id
             JOIN categories c ON c.id = p.category_id
             WHERE o.statut IN ' . self::ca() . ' AND o.created_at BETWEEN ? AND ?
             GROUP BY c.id, c.nom ORDER BY ca DESC',
            [$debut, $fin]
        );
    }

    public static function byZone(string $debut, string $fin, int $limite = 6): array
    {
        return Database::all(
            'SELECT COALESCE(zone_nom, \'Retrait en boutique\') AS nom, COUNT(*) AS commandes, SUM(total) AS ca
             FROM orders WHERE statut IN ' . self::ca() . ' AND created_at BETWEEN ? AND ?
             GROUP BY nom ORDER BY ca DESC LIMIT ' . $limite,
            [$debut, $fin]
        );
    }

    public static function statusCounts(string $debut, string $fin): array
    {
        $compte = array_fill_keys(array_keys(statuts()), 0);
        foreach (Database::all('SELECT statut, COUNT(*) AS n FROM orders WHERE created_at BETWEEN ? AND ? GROUP BY statut', [$debut, $fin]) as $l) {
            $compte[$l['statut']] = (int) $l['n'];
        }
        return $compte;
    }

    /** Heures de la journée où les clients commandent le plus. */
    public static function byHour(string $debut, string $fin): array
    {
        $heures = array_fill(0, 24, 0);
        foreach (Database::all('SELECT HOUR(created_at) AS h, COUNT(*) AS n FROM orders WHERE created_at BETWEEN ? AND ? GROUP BY h', [$debut, $fin]) as $l) {
            $heures[(int) $l['h']] = (int) $l['n'];
        }
        return $heures;
    }

    public static function recentOrders(int $limite = 6): array
    {
        return Database::all('SELECT * FROM orders ORDER BY created_at DESC, id DESC LIMIT ' . $limite);
    }
}
