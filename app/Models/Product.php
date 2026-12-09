<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Produits, variantes (taille + couleur + stock) et photos.
 */
final class Product
{
    /** Colonnes calculées communes : photo principale, stock total, prix effectif, ventes. */
    private const SELECT = '
        SELECT p.*, c.nom AS categorie, c.slug AS categorie_slug,
               COALESCE(p.prix_promo, p.prix) AS prix_effectif,
               (SELECT pi.fichier FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.ordre, pi.id LIMIT 1) AS image,
               (SELECT pi.fichier FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.ordre, pi.id LIMIT 1 OFFSET 1) AS image2,
               (SELECT COALESCE(SUM(v.stock), 0) FROM product_variants v WHERE v.product_id = p.id) AS stock_total,
               (SELECT COALESCE(SUM(oi.quantite), 0) FROM order_items oi JOIN orders o ON o.id = oi.order_id
                 WHERE oi.product_id = p.id AND o.statut <> \'annulee\') AS ventes
        FROM products p
        JOIN categories c ON c.id = p.category_id';

    public const TRIS = [
        'nouveautes' => 'Nouveautés',
        'populaires' => 'Les plus vendus',
        'prix_asc' => 'Prix croissant',
        'prix_desc' => 'Prix décroissant',
        'promo' => 'Promotions d\'abord',
    ];

    // ------------------------------------------------------------------
    // Boutique
    // ------------------------------------------------------------------

    /**
     * Recherche avec filtres, tri et pagination.
     * $f : categorie_id, q, taille, couleur, prix_min, prix_max, promo, dispo, actif
     */
    public static function search(array $f, string $tri = 'nouveautes', int $page = 1, int $parPage = 12): array
    {
        $where = [];
        $params = [];

        if (($f['actif'] ?? true) === true) {
            $where[] = 'p.actif = 1';
        }
        if (!empty($f['categorie_id'])) {
            $where[] = 'p.category_id = ?';
            $params[] = (int) $f['categorie_id'];
        }
        if (($f['q'] ?? '') !== '') {
            $where[] = '(p.nom LIKE ? OR p.description LIKE ? OR c.nom LIKE ?)';
            $mot = '%' . $f['q'] . '%';
            array_push($params, $mot, $mot, $mot);
        }
        if (($f['taille'] ?? '') !== '') {
            $where[] = 'EXISTS (SELECT 1 FROM product_variants v WHERE v.product_id = p.id AND v.taille = ? AND v.stock > 0)';
            $params[] = $f['taille'];
        }
        if (($f['couleur'] ?? '') !== '') {
            $where[] = 'EXISTS (SELECT 1 FROM product_variants v WHERE v.product_id = p.id AND v.couleur = ? AND v.stock > 0)';
            $params[] = $f['couleur'];
        }
        if (!empty($f['prix_min'])) {
            $where[] = 'COALESCE(p.prix_promo, p.prix) >= ?';
            $params[] = (int) $f['prix_min'];
        }
        if (!empty($f['prix_max'])) {
            $where[] = 'COALESCE(p.prix_promo, p.prix) <= ?';
            $params[] = (int) $f['prix_max'];
        }
        if (!empty($f['promo'])) {
            $where[] = 'p.prix_promo IS NOT NULL';
        }
        if (!empty($f['dispo'])) {
            $where[] = 'EXISTS (SELECT 1 FROM product_variants v WHERE v.product_id = p.id AND v.stock > 0)';
        }

        $clause = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $total = (int) Database::value('SELECT COUNT(*) FROM products p JOIN categories c ON c.id = p.category_id' . $clause, $params);

        $ordre = match ($tri) {
            'prix_asc' => 'prix_effectif ASC, p.id DESC',
            'prix_desc' => 'prix_effectif DESC, p.id DESC',
            'populaires' => 'ventes DESC, p.vues DESC, p.id DESC',
            'promo' => '(p.prix_promo IS NULL), (p.prix - COALESCE(p.prix_promo, p.prix)) DESC, p.id DESC',
            default => 'p.created_at DESC, p.id DESC',
        };

        $pages = max(1, (int) ceil($total / $parPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $parPage;

        $items = Database::all(
            self::SELECT . $clause . ' ORDER BY (stock_total > 0) DESC, ' . $ordre . ' LIMIT ' . $parPage . ' OFFSET ' . $offset,
            $params
        );

        return ['items' => $items, 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    /**
     * Articles de la vitrine animée de l'accueil : ceux qui ont une photo détourée et du stock.
     * S'il n'y en a aucun, on prend les articles en vedette avec leur photo normale.
     */
    public static function showcase(int $limite = 6): array
    {
        $produits = Database::all(
            self::SELECT . " WHERE p.actif = 1 AND p.vitrine_image IS NOT NULL
               AND EXISTS (SELECT 1 FROM product_variants v WHERE v.product_id = p.id AND v.stock > 0)
             ORDER BY (p.prix_promo IS NOT NULL) DESC, p.en_vedette DESC, p.id LIMIT " . max(1, $limite)
        );
        if (!$produits) {
            $produits = self::featured($limite);
        }
        return $produits;
    }

    public static function find(int $id, bool $actifSeulement = true): ?array
    {
        return Database::one(self::SELECT . ' WHERE p.id = ?' . ($actifSeulement ? ' AND p.actif = 1' : ''), [$id]);
    }

    public static function featured(int $limite = 8): array
    {
        return Database::all(self::SELECT . ' WHERE p.actif = 1 AND p.en_vedette = 1 ORDER BY (stock_total > 0) DESC, p.created_at DESC LIMIT ' . $limite);
    }

    public static function newest(int $limite = 8): array
    {
        return Database::all(self::SELECT . ' WHERE p.actif = 1 ORDER BY (stock_total > 0) DESC, p.created_at DESC, p.id DESC LIMIT ' . $limite);
    }

    public static function onSale(int $limite = 8): array
    {
        return Database::all(self::SELECT . ' WHERE p.actif = 1 AND p.prix_promo IS NOT NULL ORDER BY (stock_total > 0) DESC, (p.prix - p.prix_promo) DESC LIMIT ' . $limite);
    }

    public static function bestSellers(int $limite = 8): array
    {
        return Database::all(self::SELECT . ' WHERE p.actif = 1 ORDER BY (stock_total > 0) DESC, ventes DESC, p.vues DESC LIMIT ' . $limite);
    }

    /** Produits de la même catégorie. */
    public static function related(array $produit, int $limite = 4): array
    {
        return Database::all(
            self::SELECT . ' WHERE p.actif = 1 AND p.category_id = ? AND p.id <> ? ORDER BY (stock_total > 0) DESC, ventes DESC LIMIT ' . $limite,
            [$produit['category_id'], $produit['id']]
        );
    }

    /** Plusieurs produits par leurs identifiants (favoris). */
    public static function findMany(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        if (!$ids) {
            return [];
        }
        return Database::all(self::SELECT . ' WHERE p.actif = 1 AND p.id IN (' . Database::marks(count($ids)) . ')', $ids);
    }

    public static function images(int $id): array
    {
        return Database::all('SELECT * FROM product_images WHERE product_id = ? ORDER BY ordre, id', [$id]);
    }

    public static function variants(int $id): array
    {
        return Database::all('SELECT * FROM product_variants WHERE product_id = ? ORDER BY id', [$id]);
    }

    public static function variant(int $id): ?array
    {
        return Database::one(
            'SELECT v.*, p.nom, p.actif, p.prix, p.prix_promo, COALESCE(p.prix_promo, p.prix) AS prix_effectif
             FROM product_variants v JOIN products p ON p.id = v.product_id WHERE v.id = ?',
            [$id]
        );
    }

    public static function addView(int $id): void
    {
        Database::query('UPDATE products SET vues = vues + 1 WHERE id = ?', [$id]);
    }

    /** Tailles et couleurs disponibles, pour les filtres du catalogue. */
    public static function filterOptions(): array
    {
        $tailles = array_column(Database::all(
            'SELECT DISTINCT v.taille FROM product_variants v JOIN products p ON p.id = v.product_id WHERE p.actif = 1 AND v.stock > 0'
        ), 'taille');
        $ordre = ['XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL', 'Unique'];
        usort($tailles, function ($a, $b) use ($ordre) {
            $ia = array_search($a, $ordre, true);
            $ib = array_search($b, $ordre, true);
            if ($ia !== false && $ib !== false) return $ia <=> $ib;
            if ($ia !== false) return -1;
            if ($ib !== false) return 1;
            return strnatcmp($a, $b);
        });
        $couleurs = array_column(Database::all(
            "SELECT DISTINCT v.couleur FROM product_variants v JOIN products p ON p.id = v.product_id WHERE p.actif = 1 AND v.stock > 0 AND v.couleur <> '' ORDER BY v.couleur"
        ), 'couleur');
        $prix = Database::one('SELECT MIN(COALESCE(prix_promo, prix)) AS min, MAX(COALESCE(prix_promo, prix)) AS max FROM products WHERE actif = 1');
        return ['tailles' => $tailles, 'couleurs' => $couleurs, 'prix' => $prix];
    }

    // ------------------------------------------------------------------
    // Espace vendeur
    // ------------------------------------------------------------------

    public static function adminList(string $q = '', int $categorie = 0, string $etat = ''): array
    {
        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = 'p.nom LIKE ?';
            $params[] = '%' . $q . '%';
        }
        if ($categorie > 0) {
            $where[] = 'p.category_id = ?';
            $params[] = $categorie;
        }
        $having = match ($etat) {
            'rupture' => ' HAVING stock_total = 0',
            'faible' => ' HAVING stock_total > 0 AND stock_total <= ' . (int) Setting::get('stock_alerte', '3'),
            'masques' => '',
            default => '',
        };
        if ($etat === 'masques') {
            $where[] = 'p.actif = 0';
        }
        if ($etat === 'promo') {
            $where[] = 'p.prix_promo IS NOT NULL';
        }
        $clause = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        return Database::all(self::SELECT . $clause . $having . ' ORDER BY p.created_at DESC, p.id DESC', $params);
    }

    /** Enregistre un produit et ses variantes. Renvoie l'identifiant. */
    public static function save(?int $id, array $d, array $variantes): int
    {
        return Database::transaction(function () use ($id, $d, $variantes) {
            $slug = slugify($d['nom']);
            $base = $slug;
            $n = 2;
            while (Database::value('SELECT id FROM products WHERE slug = ? AND id <> ?', [$slug, $id ?? 0])) {
                $slug = $base . '-' . $n++;
            }
            $donnees = [
                'category_id' => $d['category_id'],
                'nom' => $d['nom'],
                'slug' => $slug,
                'description' => $d['description'],
                'prix' => $d['prix'],
                'prix_promo' => $d['prix_promo'],
                'en_vedette' => $d['en_vedette'],
                'actif' => $d['actif'],
            ];
            if ($id) {
                Database::update('products', $id, $donnees);
            } else {
                $id = Database::insert('products', $donnees);
            }

            // Variantes : mise à jour, ajout, suppression de celles retirées du formulaire
            $gardees = [];
            foreach ($variantes as $v) {
                $existante = Database::one(
                    'SELECT id FROM product_variants WHERE product_id = ? AND taille = ? AND couleur = ?',
                    [$id, $v['taille'], $v['couleur']]
                );
                if ($existante) {
                    Database::query('UPDATE product_variants SET stock = ? WHERE id = ?', [$v['stock'], $existante['id']]);
                    $gardees[] = (int) $existante['id'];
                } else {
                    $gardees[] = Database::insert('product_variants', [
                        'product_id' => $id, 'taille' => $v['taille'], 'couleur' => $v['couleur'], 'stock' => $v['stock'],
                    ]);
                }
            }
            Database::query(
                'DELETE FROM product_variants WHERE product_id = ? AND id NOT IN (' . Database::marks(count($gardees)) . ')',
                [$id, ...($gardees ?: [0])]
            );

            return $id;
        });
    }

    public static function addImage(int $id, string $fichier): void
    {
        $ordre = (int) Database::value('SELECT COALESCE(MAX(ordre) + 1, 0) FROM product_images WHERE product_id = ?', [$id]);
        Database::insert('product_images', ['product_id' => $id, 'fichier' => $fichier, 'ordre' => $ordre]);
    }

    /** Met une photo en premier : elle devient la photo principale (RG2). */
    public static function setMainImage(int $imageId): ?int
    {
        $img = Database::one('SELECT * FROM product_images WHERE id = ?', [$imageId]);
        if (!$img) {
            return null;
        }
        Database::query('UPDATE product_images SET ordre = ordre + 1 WHERE product_id = ?', [$img['product_id']]);
        Database::query('UPDATE product_images SET ordre = 0 WHERE id = ?', [$imageId]);
        return (int) $img['product_id'];
    }

    public static function deleteImage(int $imageId): ?int
    {
        $img = Database::one('SELECT * FROM product_images WHERE id = ?', [$imageId]);
        if (!$img) {
            return null;
        }
        \App\Core\Upload::delete($img['fichier']);
        Database::query('DELETE FROM product_images WHERE id = ?', [$imageId]);
        return (int) $img['product_id'];
    }

    public static function delete(int $id): void
    {
        foreach (self::images($id) as $img) {
            \App\Core\Upload::delete($img['fichier']);
        }
        Database::query('DELETE FROM products WHERE id = ?', [$id]);
    }

    public static function toggle(int $id, string $champ): void
    {
        if (in_array($champ, ['actif', 'en_vedette'], true)) {
            Database::query("UPDATE products SET $champ = 1 - $champ WHERE id = ?", [$id]);
        }
    }

    /** Variantes en rupture ou presque, pour les alertes du tableau de bord. */
    public static function lowStock(int $limite = 8): array
    {
        $seuil = (int) Setting::get('stock_alerte', '3');
        return Database::all(
            'SELECT v.*, p.nom, p.id AS product_id,
                    (SELECT pi.fichier FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.ordre LIMIT 1) AS image
             FROM product_variants v JOIN products p ON p.id = v.product_id
             WHERE p.actif = 1 AND v.stock <= ?
             ORDER BY v.stock ASC, p.nom LIMIT ' . $limite,
            [$seuil]
        );
    }
}
