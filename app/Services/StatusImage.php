<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;

/**
 * Image de statut WhatsApp (1080 x 1920) pour un article : photo, nom, prix, promo et adresse du site.
 * Générée automatiquement avec GD, puis gardée en cache tant que le nom, le prix ou la photo ne changent pas.
 */
final class StatusImage
{
    private const W = 1080;
    private const H = 1920;

    public static function available(): bool
    {
        return function_exists('imagettftext') && function_exists('imagecreatefromwebp');
    }

    /** Chemin du fichier JPEG (créé s'il n'existe pas encore), ou null si impossible. */
    public static function path(array $p): ?string
    {
        if (!self::available()) {
            return null;
        }
        $photo = Database::value('SELECT fichier FROM product_images WHERE product_id = ? ORDER BY ordre LIMIT 1', [$p['id']]);
        $cle = substr(md5('v2|' . $p['nom'] . '|' . $p['prix'] . '|' . $p['prix_promo'] . '|' . $photo . '|' . setting('boutique_nom') . '|' . ($_SERVER['HTTP_HOST'] ?? '')), 0, 10);
        $dossier = ROOT . '/uploads/statuts';
        $fichier = $dossier . '/' . (int) $p['id'] . '-' . $cle . '.jpg';
        if (is_file($fichier)) {
            return $fichier;
        }
        if (!is_dir($dossier)) {
            mkdir($dossier, 0755, true);
        }
        foreach (glob($dossier . '/' . (int) $p['id'] . '-*.jpg') ?: [] as $ancien) {
            @unlink($ancien); // ancienne version (prix ou photo changés)
        }
        return self::draw($p, $photo ? ROOT . '/uploads/' . basename((string) $photo) : null, $fichier) ? $fichier : null;
    }

    private static function draw(array $p, ?string $photo, string $destination): bool
    {
        $im = imagecreatetruecolor(self::W, self::H);
        $vin = imagecolorallocate($im, 0x2A, 0x06, 0x0B);
        $vinClair = imagecolorallocate($im, 0x4A, 0x0D, 0x16);
        $rouge = imagecolorallocate($im, 0xC8, 0x10, 0x2E);
        $rose = imagecolorallocate($im, 0xFF, 0x8A, 0x96);
        $blanc = imagecolorallocate($im, 0xFF, 0xFF, 0xFF);
        imagefilledrectangle($im, 0, 0, self::W, self::H, $vin);
        imagefilledellipse($im, self::W, 0, 1100, 1100, $vinClair); // halo discret en haut à droite

        $black = ROOT . '/assets/fonts/Montserrat-Black.ttf';
        $bold = ROOT . '/assets/fonts/Montserrat-Bold.ttf';
        $semi = ROOT . '/assets/fonts/Montserrat-SemiBold.ttf';

        // Nom de la boutique : deuxième mot en rouge, comme le logo du site
        $mots = explode(' ', setting('boutique_nom'), 2);
        $x = 80;
        $x = self::text($im, 52, $x, 150, $blanc, $black, $mots[0]);
        if (isset($mots[1])) {
            self::text($im, 52, $x + 16, 150, $rouge, $black, $mots[1]);
        }

        // Photo 4:5 aux coins arrondis
        $px = 80; $py = 220; $pw = 920; $ph = 1150;
        if ($photo && is_file($photo)) {
            $src = @imagecreatefromstring((string) file_get_contents($photo));
            if ($src) {
                [$sw, $sh] = [imagesx($src), imagesy($src)];
                if (str_ends_with(strtolower($photo), '.png')) {
                    // Article détouré : posé entier sur une carte claire, avec une marge
                    imagealphablending($im, true);
                    imagefilledrectangle($im, $px, $py, $px + $pw, $py + $ph, imagecolorallocate($im, 0xF8, 0xF0, 0xF1));
                    $r = min(($pw * .84) / $sw, ($ph * .84) / $sh);
                    $dw = (int) ($sw * $r); $dh = (int) ($sh * $r);
                    imagecopyresampled($im, $src, $px + (int) (($pw - $dw) / 2), $py + (int) (($ph - $dh) / 2), 0, 0, $dw, $dh, $sw, $sh);
                } else {
                    $ratio = max($pw / $sw, $ph / $sh);
                    $cw = (int) round($pw / $ratio); $ch = (int) round($ph / $ratio);
                    imagecopyresampled($im, $src, $px, $py, (int) (($sw - $cw) / 2), (int) (($sh - $ch) * .3), $pw, $ph, $cw, $ch);
                }
                imagedestroy($src);
            }
        }
        self::roundCorners($im, $px, $py, $pw, $ph, 44, $vin);

        // Pastille promo
        if ($p['prix_promo']) {
            $pct = (int) round(100 - $p['prix_promo'] * 100 / $p['prix']);
            imagefilledellipse($im, $px + $pw - 110, $py + 110, 190, 190, $rouge);
            self::centered($im, 50, $px + $pw - 110, $py + 122, $blanc, $black, '-' . $pct . '%');
            self::centered($im, 20, $px + $pw - 110, $py + 160, $blanc, $bold, 'PROMO');
        }

        // Nom de l'article (2 lignes au plus)
        $y = $py + $ph + 110;
        foreach (array_slice(self::wrap((string) $p['nom'], $bold, 58, $pw), 0, 2) as $ligne) {
            self::text($im, 58, $px, $y, $blanc, $bold, $ligne);
            $y += 78;
        }

        // Prix dans une pastille rouge, ancien prix barré à côté
        $prix = number_format((int) ($p['prix_promo'] ?: $p['prix']), 0, ',', ' ') . ' F';
        $box = imagettfbbox(76, 0, $black, $prix);
        $largeur = $box[2] - $box[0] + 80;
        self::pill($im, $px, $y - 20, $largeur, 120, $rouge);
        self::text($im, 76, $px + 40, $y + 76, $blanc, $black, $prix);
        if ($p['prix_promo']) {
            $ancien = number_format((int) $p['prix'], 0, ',', ' ') . ' F';
            $fin = self::text($im, 44, $px + $largeur + 30, $y + 62, $rose, $semi, $ancien);
            imagesetthickness($im, 5);
            imageline($im, $px + $largeur + 28, $y + 50, $fin + 2, $y + 50, $rose);
        }

        // Pied : comment commander
        self::text($im, self::fit('Commande sur WhatsApp, paie à la livraison', $bold, 38, $pw), $px, self::H - 150, $rose, $bold, 'Commande sur WhatsApp, paie à la livraison');
        $lien = preg_replace('#^https?://#', '', absolute_url(url('produit/' . $p['id'])));
        self::text($im, self::fit($lien, $semi, 32, $pw), $px, self::H - 90, $blanc, $semi, $lien);

        $ok = imagejpeg($im, $destination, 86);
        imagedestroy($im);
        return $ok;
    }

    /** Écrit un texte et renvoie la position x de sa fin. */
    public static function text($im, int $taille, int $x, int $y, int $couleur, string $police, string $texte): int
    {
        $b = imagettftext($im, $taille, 0, $x, $y, $couleur, $police, $texte);
        return $b[2];
    }

    public static function centered($im, int $taille, int $cx, int $y, int $couleur, string $police, string $texte): void
    {
        $b = imagettfbbox($taille, 0, $police, $texte);
        imagettftext($im, $taille, 0, (int) ($cx - ($b[2] - $b[0]) / 2), $y, $couleur, $police, $texte);
    }

    /** Plus grande taille (au plus $taille) pour que le texte tienne dans $max pixels. */
    public static function fit(string $texte, string $police, int $taille, int $max): int
    {
        while ($taille > 16) {
            $b = imagettfbbox($taille, 0, $police, $texte);
            if ($b[2] - $b[0] <= $max) {
                break;
            }
            $taille -= 2;
        }
        return $taille;
    }

    public static function wrap(string $texte, string $police, int $taille, int $max): array
    {
        $lignes = [''];
        foreach (explode(' ', $texte) as $mot) {
            $essai = trim(end($lignes) . ' ' . $mot);
            $b = imagettfbbox($taille, 0, $police, $essai);
            if ($b[2] - $b[0] > $max && end($lignes) !== '') {
                $lignes[] = $mot;
            } else {
                $lignes[count($lignes) - 1] = $essai;
            }
        }
        return $lignes;
    }

    public static function pill($im, int $x, int $y, int $w, int $h, int $couleur): void
    {
        $r = (int) ($h / 2);
        imagefilledrectangle($im, $x + $r, $y, $x + $w - $r, $y + $h, $couleur);
        imagefilledellipse($im, $x + $r, $y + $r, $h, $h, $couleur);
        imagefilledellipse($im, $x + $w - $r, $y + $r, $h, $h, $couleur);
    }

    /** Arrondit les coins d'une zone en repeignant l'extérieur des arcs avec la couleur du fond. */
    public static function roundCorners($im, int $x, int $y, int $w, int $h, int $r, int $fond): void
    {
        foreach ([[$x, $y, 1, 1], [$x + $w - 1, $y, -1, 1], [$x, $y + $h - 1, 1, -1], [$x + $w - 1, $y + $h - 1, -1, -1]] as [$cx, $cy, $dx, $dy]) {
            for ($i = 0; $i < $r; $i++) {
                for ($j = 0; $j < $r; $j++) {
                    $ddx = $r - $i - .5; $ddy = $r - $j - .5;
                    if ($ddx * $ddx + $ddy * $ddy > $r * $r) {
                        imagesetpixel($im, $cx + $dx * $i, $cy + $dy * $j, $fond);
                    }
                }
            }
        }
    }

    /**
     * Sélection automatique du jour : les promos d'abord, puis les nouveautés, puis le reste,
     * avec une rotation qui change chaque jour. Seulement des articles en stock.
     */
    public static function dailyPicks(int $nombre = 4): array
    {
        $produits = Database::all(
            "SELECT p.*, (p.prix_promo IS NOT NULL) AS en_promo, (p.created_at >= NOW() - INTERVAL 15 DAY) AS nouveau
             FROM products p
             WHERE p.actif = 1 AND EXISTS (SELECT 1 FROM product_variants v WHERE v.product_id = p.id AND v.stock > 0)
               AND EXISTS (SELECT 1 FROM product_images i WHERE i.product_id = p.id)"
        );
        $jour = (int) date('z') + (int) date('Y') * 366;
        usort($produits, function ($a, $b) use ($jour) {
            $rang = fn($p) => ($p['en_promo'] ? 0 : ($p['nouveau'] ? 1 : 2));
            return [$rang($a), crc32($jour . '-' . $a['id'])] <=> [$rang($b), crc32($jour . '-' . $b['id'])];
        });
        // Pas que des promos : on garde au plus 2 promos dans la sélection
        $promos = array_slice(array_filter($produits, fn($p) => $p['en_promo']), 0, 2);
        $autres = array_filter($produits, fn($p) => !$p['en_promo']);
        return array_slice([...$promos, ...$autres], 0, $nombre);
    }

    public static function caption(array $p): string
    {
        $prix = prix((int) ($p['prix_promo'] ?: $p['prix']));
        return $p['nom'] . ' à ' . $prix . ($p['prix_promo'] ? ' au lieu de ' . prix((int) $p['prix']) : '')
            . ". Commande ici, livraison partout à Abidjan : " . absolute_url(url('produit/' . $p['id']));
    }
}
