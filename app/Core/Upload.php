<?php
declare(strict_types=1);

namespace App\Core;

use finfo;

/**
 * Envoi de photos : vérification du vrai type de fichier, de la taille,
 * nom aléatoire et redimensionnement pour un chargement rapide sur téléphone.
 */
final class Upload
{
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** Regroupe un champ <input type="file" multiple> en liste de fichiers. */
    public static function files(string $champ): array
    {
        $f = $_FILES[$champ] ?? null;
        if (!$f || !is_array($f['name'])) {
            return [];
        }
        $liste = [];
        foreach ($f['name'] as $i => $nom) {
            if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $liste[] = ['name' => $nom, 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
        }
        return $liste;
    }

    /** Renvoie un message d'erreur, ou '' si la photo est acceptable. */
    public static function check(array $f): string
    {
        if ($f['error'] !== UPLOAD_ERR_OK) {
            return 'Une photo n\'a pas pu être envoyée.';
        }
        if ($f['size'] > UPLOAD_MAX_SIZE) {
            return 'Une photo dépasse ' . (UPLOAD_MAX_SIZE / 1024 / 1024) . ' Mo.';
        }
        $type = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset(self::TYPES[$type]) || !@getimagesize($f['tmp_name'])) {
            return 'Seules les images jpg, png et webp sont acceptées.';
        }
        return '';
    }

    /** Enregistre une photo déjà vérifiée dans uploads/ et renvoie son nom. */
    public static function store(array $f): ?string
    {
        $type = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        $nom = bin2hex(random_bytes(12)) . '.' . self::TYPES[$type];
        $destination = ROOT . '/uploads/' . $nom;

        [$largeur, $hauteur] = getimagesize($f['tmp_name']);
        if (extension_loaded('gd') && $largeur > UPLOAD_MAX_WIDTH) {
            $source = match ($type) {
                'image/jpeg' => imagecreatefromjpeg($f['tmp_name']),
                'image/png' => imagecreatefrompng($f['tmp_name']),
                'image/webp' => imagecreatefromwebp($f['tmp_name']),
            };
            imagealphablending($source, false);
            imagesavealpha($source, true);
            $image = imagescale($source, UPLOAD_MAX_WIDTH, (int) round($hauteur * UPLOAD_MAX_WIDTH / $largeur));
            imagealphablending($image, false);
            imagesavealpha($image, true); // garde la transparence des photos détourées
            $ok = match ($type) {
                'image/jpeg' => imagejpeg($image, $destination, 82),
                'image/png' => imagepng($image, $destination, 8),
                'image/webp' => imagewebp($image, $destination, 82),
            };
            return $ok ? $nom : null;
        }

        if (is_uploaded_file($f['tmp_name'])) {
            return move_uploaded_file($f['tmp_name'], $destination) ? $nom : null;
        }
        return null;
    }

    /** Supprime une photo (sauf les photos de démonstration). */
    public static function delete(string $fichier): void
    {
        $chemin = ROOT . '/uploads/' . basename($fichier);
        if (is_file($chemin) && !str_starts_with(basename($fichier), 'demo-')) {
            unlink($chemin);
        }
    }
}
