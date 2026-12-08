<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

final class Category
{
    /** Toutes les catégories avec leur nombre de produits visibles. */
    public static function all(): array
    {
        return Database::all(
            'SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id AND p.actif = 1) AS nb_produits,
                    (SELECT pi.fichier FROM products p JOIN product_images pi ON pi.product_id = p.id
                     WHERE p.category_id = c.id AND p.actif = 1 ORDER BY p.en_vedette DESC, pi.ordre LIMIT 1) AS image
             FROM categories c ORDER BY c.ordre, c.nom'
        );
    }

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM categories WHERE id = ?', [$id]);
    }

    public static function findBySlug(string $slug): ?array
    {
        return Database::one('SELECT * FROM categories WHERE slug = ?', [$slug]);
    }

    public static function save(?int $id, string $nom, string $description, int $ordre): int
    {
        $slug = slugify($nom);
        // Slug unique
        $base = $slug;
        $n = 2;
        while (Database::value('SELECT id FROM categories WHERE slug = ? AND id <> ?', [$slug, $id ?? 0])) {
            $slug = $base . '-' . $n++;
        }
        $donnees = ['nom' => $nom, 'slug' => $slug, 'description' => $description, 'ordre' => $ordre];
        if ($id) {
            Database::update('categories', $id, $donnees);
            return $id;
        }
        return Database::insert('categories', $donnees);
    }

    public static function countProducts(int $id): int
    {
        return (int) Database::value('SELECT COUNT(*) FROM products WHERE category_id = ?', [$id]);
    }

    public static function delete(int $id): void
    {
        Database::query('DELETE FROM categories WHERE id = ?', [$id]);
    }
}
