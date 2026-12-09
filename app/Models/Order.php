<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use RuntimeException;

/**
 * Commandes : création, suivi des statuts, stock.
 *
 * Le stock est réservé dès la commande (diminué), et rendu si la commande est annulée.
 * Le chiffre d'affaires ne compte que les commandes confirmées, expédiées ou livrées.
 */
final class Order
{
    /** Statuts qui comptent dans le chiffre d'affaires. */
    public const CA = ['confirmee', 'expediee', 'livree'];

    /** Étapes possibles depuis chaque statut. */
    public const SUIVANTS = [
        'nouvelle' => ['confirmee', 'annulee'],
        'confirmee' => ['expediee', 'annulee'],
        'expediee' => ['livree', 'annulee'],
        'livree' => [],
        'annulee' => [],
    ];

    /**
     * Crée la commande à partir du panier calculé.
     * Tout se fait dans une transaction : si une taille vient d'être épuisée, rien n'est enregistré.
     */
    public static function create(array $panier, array $client, ?int $customerId = null): array
    {
        return Database::transaction(function () use ($panier, $client, $customerId) {
            // On verrouille les variantes pour éviter de vendre deux fois la dernière pièce
            foreach ($panier['lignes'] as $l) {
                $stock = (int) Database::value('SELECT stock FROM product_variants WHERE id = ? FOR UPDATE', [$l['id']]);
                if ($stock < $l['quantite']) {
                    throw new RuntimeException($l['nom'] . ' (' . $l['taille'] . ') vient d\'être épuisé. Vérifie ton panier.');
                }
            }

            $orderId = Database::insert('orders', [
                'reference' => 'TMP-' . bin2hex(random_bytes(6)),
                'customer_id' => $customerId,
                'client_nom' => $client['nom'],
                'client_tel' => $client['telephone'],
                'mode_livraison' => $panier['mode'],
                'zone_id' => $panier['mode'] === 'livraison' ? ($panier['zone']['id'] ?? null) : null,
                'zone_nom' => $panier['mode'] === 'livraison' ? ($panier['zone']['nom'] ?? null) : 'Retrait en boutique',
                'adresse' => $client['adresse'] ?: null,
                'note' => $client['note'] ?: null,
                'sous_total' => $panier['sous_total'],
                'remise' => $panier['remise'],
                'frais_livraison' => $panier['frais'],
                'total' => $panier['total'],
                'coupon_code' => !empty($panier['fidelite']) ? 'FIDELITE' : ($panier['coupon']['code'] ?? null),
            ]);

            // Référence lisible : TB-00042
            $reference = 'TB-' . str_pad((string) $orderId, 5, '0', STR_PAD_LEFT);
            Database::query('UPDATE orders SET reference = ? WHERE id = ?', [$reference, $orderId]);

            foreach ($panier['lignes'] as $l) {
                Database::insert('order_items', [
                    'order_id' => $orderId,
                    'product_id' => $l['product_id'],
                    'variant_id' => $l['id'],
                    'nom' => $l['nom'],
                    'taille' => $l['taille'],
                    'couleur' => $l['couleur'],
                    'prix_unitaire' => $l['prix_effectif'],
                    'quantite' => $l['quantite'],
                    'total' => $l['total'],
                ]);
                Database::query('UPDATE product_variants SET stock = stock - ? WHERE id = ?', [$l['quantite'], $l['id']]);
            }

            if (!empty($panier['coupon'])) {
                // Revérifié sous verrou : deux clients ne peuvent pas prendre la dernière utilisation en même temps
                $c = Database::one('SELECT utilisations, max_utilisations, actif FROM coupons WHERE id = ? FOR UPDATE', [$panier['coupon']['id']]);
                if (!$c || !$c['actif'] || ($c['max_utilisations'] !== null && $c['utilisations'] >= $c['max_utilisations'])) {
                    throw new RuntimeException('Le code promo ' . $panier['coupon']['code'] . ' n\'est plus valable. Retire-le de ton panier.');
                }
                Database::query('UPDATE coupons SET utilisations = utilisations + 1 WHERE id = ?', [$panier['coupon']['id']]);
            }

            Database::insert('order_status_history', ['order_id' => $orderId, 'statut' => 'nouvelle']);

            return self::find($orderId);
        });
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM orders WHERE id = ?', [$id]);
    }

    public static function findByReference(string $reference): ?array
    {
        return Database::one('SELECT * FROM orders WHERE reference = ?', [strtoupper(trim($reference))]);
    }

    /** Suivi de commande : la référence ET le téléphone doivent correspondre. */
    public static function track(string $reference, string $telephone): ?array
    {
        $o = self::findByReference($reference);
        if (!$o) {
            return null;
        }
        $chiffres = fn($t) => substr(preg_replace('/\D/', '', $t), -8);
        return $chiffres($o['client_tel']) === $chiffres($telephone) && strlen($chiffres($telephone)) >= 8 ? $o : null;
    }

    public static function items(int $id): array
    {
        return Database::all(
            'SELECT oi.*, (SELECT pi.fichier FROM product_images pi WHERE pi.product_id = oi.product_id ORDER BY pi.ordre LIMIT 1) AS image
             FROM order_items oi WHERE oi.order_id = ? ORDER BY oi.id',
            [$id]
        );
    }

    public static function history(int $id): array
    {
        return Database::all('SELECT * FROM order_status_history WHERE order_id = ? ORDER BY created_at, id', [$id]);
    }

    /**
     * Change le statut. Une annulation rend le stock.
     * « Livrée » = payée : on enregistre le mode de paiement et on attribue le numéro de reçu.
     */
    public static function changeStatus(int $id, string $statut, string $modePaiement = ''): string
    {
        $o = self::find($id);
        if (!$o) {
            return 'Commande introuvable.';
        }
        if (!in_array($statut, self::SUIVANTS[$o['statut']] ?? [], true)) {
            return 'Passage de « ' . statut_label($o['statut']) . ' » à « ' . statut_label($statut) . ' » impossible.';
        }
        if ($statut === 'livree' && !in_array($modePaiement, Receipt::MODES_PAIEMENT, true)) {
            return 'Indique comment le client a payé.';
        }
        Database::transaction(function () use ($o, $statut, $modePaiement) {
            Database::query('UPDATE orders SET statut = ? WHERE id = ?', [$statut, $o['id']]);
            if ($statut === 'expediee' && empty($o['livreur_token'])) {
                // Lien secret pour le livreur, créé automatiquement au départ de la commande
                Database::query('UPDATE orders SET livreur_token = ? WHERE id = ?', [bin2hex(random_bytes(16)), $o['id']]);
            }
            if ($statut === 'livree') {
                // Numéro de reçu suivi par année : REC-2026-00001, REC-2026-00002...
                $annee = date('Y');
                $dernier = (string) Database::value(
                    'SELECT recu_numero FROM orders WHERE recu_numero LIKE ? ORDER BY recu_numero DESC LIMIT 1 FOR UPDATE',
                    ["REC-$annee-%"]
                );
                $suivant = $dernier !== '' ? (int) substr($dernier, -5) + 1 : 1;
                Database::query(
                    'UPDATE orders SET recu_numero = ?, mode_paiement = ?, paye_le = NOW() WHERE id = ?',
                    ["REC-$annee-" . str_pad((string) $suivant, 5, '0', STR_PAD_LEFT), $modePaiement, $o['id']]
                );
            }
            Database::insert('order_status_history', ['order_id' => $o['id'], 'statut' => $statut]);
            if ($statut === 'annulee') {
                foreach (self::items((int) $o['id']) as $item) {
                    if ($item['variant_id']) {
                        Database::query('UPDATE product_variants SET stock = stock + ? WHERE id = ?', [$item['quantite'], $item['variant_id']]);
                    }
                }
                if ($o['coupon_code']) {
                    Database::query('UPDATE coupons SET utilisations = GREATEST(utilisations - 1, 0) WHERE code = ?', [$o['coupon_code']]);
                }
            }
        });
        return '';
    }

    /** Liste paginée pour l'espace vendeur. */
    public static function search(string $statut = '', string $q = '', string $periode = '', int $page = 1, int $parPage = 20): array
    {
        $where = [];
        $params = [];
        if ($statut !== '' && isset(statuts()[$statut])) {
            $where[] = 'o.statut = ?';
            $params[] = $statut;
        }
        if ($q !== '') {
            $where[] = '(o.reference LIKE ? OR o.client_nom LIKE ? OR o.client_tel LIKE ?)';
            array_push($params, "%$q%", "%$q%", "%$q%");
        }
        if ($periode === 'jour') {
            $where[] = 'DATE(o.created_at) = CURDATE()';
        } elseif ($periode === 'semaine') {
            $where[] = 'o.created_at >= CURDATE() - INTERVAL 6 DAY';
        } elseif ($periode === 'mois') {
            $where[] = 'o.created_at >= DATE_FORMAT(CURDATE(), \'%Y-%m-01\')';
        }
        $clause = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $total = (int) Database::value('SELECT COUNT(*) FROM orders o' . $clause, $params);
        $pages = max(1, (int) ceil($total / $parPage));
        $page = min(max(1, $page), $pages);
        $items = Database::all(
            'SELECT o.*, (SELECT SUM(quantite) FROM order_items oi WHERE oi.order_id = o.id) AS nb_articles
             FROM orders o' . $clause . ' ORDER BY o.created_at DESC, o.id DESC LIMIT ' . $parPage . ' OFFSET ' . (($page - 1) * $parPage),
            $params
        );
        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    public static function countByStatus(): array
    {
        $compte = array_fill_keys(array_keys(statuts()), 0);
        foreach (Database::all('SELECT statut, COUNT(*) AS n FROM orders GROUP BY statut') as $l) {
            $compte[$l['statut']] = (int) $l['n'];
        }
        return $compte;
    }

    /** Message WhatsApp de la commande, déjà rempli. */
    public static function findByToken(string $token): ?array
    {
        return strlen($token) === 32 ? Database::one('SELECT * FROM orders WHERE livreur_token = ?', [$token]) : null;
    }

    /** Message prêt à envoyer au client quand sa commande passe à $statut. */
    public static function clientMessage(array $o, string $statut): string
    {
        $prenom = explode(' ', trim($o['client_nom']))[0];
        $boutique = setting('boutique_nom');
        $compte = absolute_url(url('compte'));
        $ref = '*' . $o['reference'] . '*';
        // La photo suit le statut : commande confirmée, puis reçu tamponné PAYÉ après la livraison
        $photo = \App\Services\StatusImage::available() ? \App\Services\OrderImage::pageUrl($o) : '';
        $message = match ($statut) {
            'confirmee' => "Bonjour $prenom, c'est $boutique. Ta commande $ref est confirmée.\n"
                . ($o['mode_livraison'] === 'retrait'
                    ? "Elle t'attend en boutique. "
                    : 'Nous te prévenons dès qu\'elle part en livraison (' . $o['zone_nom'] . '). ')
                . 'Montant à payer : ' . prix($o['total']) . ".\nSuis-la ici : $compte",
            'expediee' => "Bonjour $prenom, ta commande $ref est en route ! Le livreur va t'appeler.\n"
                . 'Prépare ' . prix($o['total']) . ' (espèces, Orange Money, MTN MoMo, Moov Money ou Wave).',
            'livree' => "Merci $prenom ! Ta commande $ref est livrée et payée.\n"
                . "Ton reçu est dans ton compte : $compte\nÉchange possible sous 48 h avec ce reçu. À très vite chez $boutique !",
            'annulee' => "Bonjour $prenom, ta commande $ref a été annulée.\nSi c'est une erreur, réponds simplement à ce message.",
            default => "Bonjour $prenom, c'est $boutique. Nous avons bien reçu ta commande $ref (" . prix($o['total']) . '). Nous la confirmons très vite !',
        };
        // WhatsApp affiche en grand l'image du PREMIER lien du message : la photo passe donc juste après la première ligne
        if ($photo !== '' && in_array($statut, ['confirmee', 'livree'], true)) {
            [$debut, $suite] = array_pad(explode("\n", $message, 2), 2, '');
            $bloc = $statut === 'livree' ? "*Ton reçu PAYÉ :*\n$photo" : "*Ta commande en photo :*\n$photo";
            $message = $debut . "\n\n" . $bloc . "\n\n" . $suite;
        }
        return $message;
    }

    /** Message pour le livreur : tout ce qu'il lui faut, avec son lien. */
    public static function livreurMessage(array $o): string
    {
        return 'Livraison ' . $o['reference'] . ' : ' . $o['client_nom'] . ', ' . $o['client_tel'] . "\n"
            . (\App\Services\StatusImage::available() ? 'Photo de la commande : ' . \App\Services\OrderImage::pageUrl($o) . "\n" : '')
            . ($o['zone_nom'] ?? '') . ($o['adresse'] ? ', ' . $o['adresse'] : '') . "\n"
            . 'À encaisser : ' . prix($o['total']) . "\n"
            . 'Quand c\'est livré, ouvre ce lien et appuie sur « Livrée » : ' . absolute_url(url('livreur/' . $o['livreur_token']));
    }

    public static function whatsappMessage(array $o, array $items): string
    {
        $m = 'Bonjour ' . setting('boutique_nom') . ", je viens de passer une commande.\n\n"
            . '*COMMANDE ' . $o['reference'] . "*\n"
            . date_fr($o['created_at']) . "\n\n"
            . '*ARTICLES (' . array_sum(array_column($items, 'quantite')) . ")*\n";
        foreach ($items as $n => $i) {
            $m .= ($n + 1) . '. *' . $i['nom'] . "*\n"
                . '   Taille ' . $i['taille'] . ($i['couleur'] ? ', ' . mb_strtolower($i['couleur'], 'UTF-8') : '') . "\n"
                . '   ' . $i['quantite'] . ' x ' . prix($i['prix_unitaire'], 'F') . ' = ' . prix($i['total'], 'F') . "\n";
        }
        $m .= "\n*MONTANT*\n"
            . 'Sous-total : ' . prix($o['sous_total']) . "\n";
        if ($o['remise'] > 0) {
            $m .= ($o['coupon_code'] === 'FIDELITE' ? 'Cadeau fidélité' : 'Remise (' . $o['coupon_code'] . ')') . ' : -' . prix($o['remise']) . "\n";
        }
        $m .= ($o['mode_livraison'] === 'retrait'
                ? "Retrait en boutique\n"
                : 'Livraison ' . $o['zone_nom'] . ' : ' . ($o['frais_livraison'] > 0 ? prix($o['frais_livraison']) : 'offerte') . "\n")
            . '*Total à payer : ' . prix($o['total']) . "*\n"
            . "Paiement à la livraison\n\n"
            . "*LIVRAISON*\n"
            . 'Nom : ' . $o['client_nom'] . "\n"
            . 'Téléphone : ' . tel_fr($o['client_tel']);
        if ($o['mode_livraison'] !== 'retrait') {
            $m .= "\nZone : " . $o['zone_nom'];
        }
        if ($o['adresse']) {
            $m .= "\nAdresse : " . $o['adresse'];
        }
        if ($o['note']) {
            $m .= "\nNote : " . $o['note'];
        }
        if (\App\Services\StatusImage::available()) {
            $m .= "\n\n*PHOTO DE LA COMMANDE*\n" . \App\Services\OrderImage::pageUrl($o);
        }
        return $m;
    }
}
