<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/**
 * Paramètres de la boutique, réglables dans l'espace vendeur.
 */
final class Setting
{
    private static ?array $cache = null;

    public const DEFAUTS = [
        'boutique_nom' => 'Ta Boutique',
        'slogan' => 'La mode qui te ressemble, livrée chez toi.',
        'whatsapp' => '225XXXXXXXXXX',
        'telephone' => '',
        'adresse' => 'Abidjan, Côte d\'Ivoire',
        'horaires' => 'Du lundi au samedi, 9h à 20h',
        'livraison_gratuite_des' => '0',
        'stock_alerte' => '3',
        'annonce' => '',
        'facebook' => '',
        'instagram' => '',
        'tiktok' => '',
    ];

    public static function all(): array
    {
        if (self::$cache === null) {
            self::$cache = self::DEFAUTS;
            foreach (Database::all('SELECT cle, valeur FROM settings') as $ligne) {
                self::$cache[$ligne['cle']] = (string) $ligne['valeur'];
            }
        }
        return self::$cache;
    }

    public static function get(string $cle, string $defaut = ''): string
    {
        return self::all()[$cle] ?? $defaut;
    }

    public static function save(array $valeurs): void
    {
        foreach ($valeurs as $cle => $valeur) {
            if (!array_key_exists($cle, self::DEFAUTS)) {
                continue;
            }
            Database::query(
                'INSERT INTO settings (cle, valeur) VALUES (?, ?) ON DUPLICATE KEY UPDATE valeur = VALUES(valeur)',
                [$cle, (string) $valeur]
            );
        }
        self::$cache = null;
    }
}
