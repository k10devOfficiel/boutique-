<?php
declare(strict_types=1);

namespace App\Services;

use App\Services\StatusImage as G;

/**
 * Image récapitulative d'une commande (1080 px de large) : photos des articles, tailles, quantités,
 * montants et coordonnées de livraison. Le client la joint à son message WhatsApp, le vendeur peut
 * la transférer au livreur. Elle contient des données personnelles : elle est rangée hors du dossier
 * public et servie seulement avec la clé secrète de la commande.
 */
final class OrderImage
{
    private const W = 1080;
    private const PAD = 64;
    private const LIGNE = 190;      // hauteur d'une ligne article
    private const MAX_LIGNES = 6;

    /** Clé qui protège l'adresse de l'image (on ne devine pas l'image d'une autre commande). */
    public static function key(string $reference): string
    {
        return substr(hash_hmac('sha256', 'commande-image|' . $reference, APP_KEY), 0, 20);
    }

    /** Adresse du fichier image (JPEG). */
    public static function url(array $o): string
    {
        return absolute_url(url('commande/image/' . $o['reference'], ['k' => self::key($o['reference'])]));
    }

    /** Adresse de la page à envoyer sur WhatsApp : WhatsApp en affiche l'image en aperçu dans la discussion. */
    public static function pageUrl(array $o): string
    {
        return absolute_url(url('commande/photo/' . $o['reference'], ['k' => self::key($o['reference'])]));
    }

    /** Chemin du JPEG (créé au besoin), ou null si GD n'est pas disponible. */
    public static function path(array $o, array $items): ?string
    {
        if (!StatusImage::available()) {
            return null;
        }
        $empreinte = md5(json_encode(['v2', $o['reference'], $o['statut'] ?? '', $o['recu_numero'] ?? '', $o['paye_le'] ?? '', $o['mode_paiement'] ?? '', $o['total'], $o['remise'], $o['frais_livraison'], $o['client_nom'], $o['client_tel'],
            $o['adresse'], $o['note'], $o['zone_nom'], $o['mode_livraison'], array_map(fn($i) => [$i['nom'], $i['taille'], $i['couleur'], $i['quantite'], $i['total'], $i['image']], $items),
            setting('boutique_nom')]));
        $dossier = ROOT . '/database/cache/commandes';
        $nom = preg_replace('/[^A-Z0-9\-]/', '', strtoupper($o['reference']));
        $fichier = $dossier . '/' . $nom . '-' . substr($empreinte, 0, 10) . '.jpg';
        if (is_file($fichier)) {
            return $fichier;
        }
        if (!is_dir($dossier)) {
            mkdir($dossier, 0755, true);
        }
        foreach (glob($dossier . '/' . $nom . '-*.jpg') ?: [] as $ancien) {
            @unlink($ancien);
        }
        return self::draw($o, $items, $fichier) ? $fichier : null;
    }

    private static function draw(array $o, array $items, string $destination): bool
    {
        $black = ROOT . '/assets/fonts/Montserrat-Black.ttf';
        $bold = ROOT . '/assets/fonts/Montserrat-Bold.ttf';
        $semi = ROOT . '/assets/fonts/Montserrat-SemiBold.ttf';
        $W = self::W; $P = self::PAD; $largeur = $W - 2 * $P;

        $affiches = array_slice($items, 0, self::MAX_LIGNES);
        $reste = count($items) - count($affiches);

        // Bloc client : on prépare les lignes pour connaître la hauteur totale
        $infos = [['Nom', $o['client_nom']], ['Téléphone', tel_fr($o['client_tel'])]];
        if ($o['mode_livraison'] === 'retrait') {
            $infos[] = ['Livraison', 'Retrait en boutique'];
        } else {
            $infos[] = ['Zone', (string) $o['zone_nom']];
            if ($o['adresse']) {
                $infos[] = ['Adresse', $o['adresse']];
            }
        }
        if ($o['note']) {
            $infos[] = ['Note', $o['note']];
        }
        $blocsInfo = [];
        foreach ($infos as [$libelle, $valeur]) {
            $blocsInfo[] = [$libelle, G::wrap(trim((string) $valeur), $semi, 26, $largeur - 230)];
        }
        $hInfos = array_sum(array_map(fn($b) => 20 + 40 * count($b[1]), $blocsInfo));

        $nbMontants = 3 + ($o['remise'] > 0 ? 1 : 0) + (($o['statut'] ?? '') === 'livree' && !empty($o['recu_numero']) ? 200 / 54 : 0);
        $H = (int) (250 + 70 + count($affiches) * self::LIGNE + ($reste > 0 ? 60 : 0) + 40 + $nbMontants * 54 + 60
            + 90 + $hInfos + 150);

        $im = imagecreatetruecolor($W, $H);
        imagealphablending($im, true);
        $vin = imagecolorallocate($im, 0x2A, 0x06, 0x0B);
        $rouge = imagecolorallocate($im, 0xC8, 0x10, 0x2E);
        $rose = imagecolorallocate($im, 0xFF, 0x8A, 0x96);
        $blanc = imagecolorallocate($im, 0xFF, 0xFF, 0xFF);
        $encre = imagecolorallocate($im, 0x2A, 0x06, 0x0B);
        $gris = imagecolorallocate($im, 0x8A, 0x6E, 0x72);
        $trait = imagecolorallocate($im, 0xEF, 0xE2, 0xE4);
        $doux = imagecolorallocate($im, 0xF8, 0xF0, 0xF1);
        imagefilledrectangle($im, 0, 0, $W, $H, $blanc);

        // En-tête vin : boutique, référence, date
        imagefilledrectangle($im, 0, 0, $W, 250, $vin);
        $mots = explode(' ', setting('boutique_nom'), 2);
        $x = G::text($im, 40, $P, 98, $blanc, $black, $mots[0]);
        if (isset($mots[1])) {
            G::text($im, 40, $x + 12, 98, $rouge, $black, $mots[1]);
        }
        $statut = (string) ($o['statut'] ?? 'nouvelle');
        $paye = $statut === 'livree' && !empty($o['recu_numero']);
        $titre = match (true) {
            $paye => 'REÇU DE PAIEMENT',
            $statut === 'confirmee' => 'COMMANDE CONFIRMÉE',
            $statut === 'expediee' => 'COMMANDE EN LIVRAISON',
            $statut === 'annulee' => 'COMMANDE ANNULÉE',
            default => 'BON DE COMMANDE',
        };
        G::text($im, 22, $P, 160, $rose, $bold, $titre);
        G::text($im, 44, $P, 220, $blanc, $black, $paye ? $o['recu_numero'] : $o['reference']);
        self::right($im, 24, $W - $P, 220, $rose, $semi, $paye ? 'Commande ' . $o['reference'] : date_fr($o['created_at']));

        // Articles
        $y = 250 + 70;
        G::text($im, 22, $P, $y - 14, $gris, $bold, 'ARTICLES (' . array_sum(array_column($items, 'quantite')) . ')');
        foreach ($affiches as $n => $i) {
            $top = $y + $n * self::LIGNE + 14;
            $vignette = 150;
            imagefilledrectangle($im, $P, $top, $P + $vignette, $top + $vignette, $doux);
            self::photo($im, $i['image'] ?? null, $P, $top, $vignette, $doux);
            G::roundCorners($im, $P, $top, $vignette, $vignette, 22, $blanc);
            // quantité en pastille rouge sur la vignette
            G::pill($im, $P + $vignette - 46, $top - 8, 54, 40, $rouge);
            G::centered($im, 20, $P + $vignette - 19, $top + 22, $blanc, $black, (string) (int) $i['quantite']);

            $tx = $P + $vignette + 32;
            $max = $W - $P - $tx - 200;
            $nomLignes = array_slice(G::wrap($i['nom'], $bold, 28, $max), 0, 2);
            $ty = $top + 40;
            foreach ($nomLignes as $l) {
                G::text($im, 28, $tx, $ty, $encre, $bold, $l);
                $ty += 40;
            }
            $detail = 'Taille ' . $i['taille'] . ($i['couleur'] !== '' ? ', ' . mb_strtolower($i['couleur'], 'UTF-8') : '');
            G::text($im, 22, $tx, $ty + 2, $gris, $semi, $detail);
            G::text($im, 22, $tx, $ty + 42, $gris, $semi, (int) $i['quantite'] . ' x ' . prix($i['prix_unitaire'], 'F'));
            self::right($im, 28, $W - $P, $top + 40, $encre, $black, prix($i['total'], 'F'));
            if ($n < count($affiches) - 1) {
                imageline($im, $tx, $top + self::LIGNE - 20, $W - $P, $top + self::LIGNE - 20, $trait);
            }
        }
        $y += count($affiches) * self::LIGNE;
        if ($reste > 0) {
            G::text($im, 22, $P, $y + 30, $gris, $semi, '+ ' . $reste . ' autre' . ($reste > 1 ? 's' : '') . ' article' . ($reste > 1 ? 's' : '') . ' (détail dans le message)');
            $y += 60;
        }

        // Montants
        $y += 30;
        imagefilledrectangle($im, $P, $y, $W - $P, $y + 2, $trait);
        $y += 56;
        $montants = [['Sous-total', prix($o['sous_total'])]];
        if ($o['remise'] > 0) {
            $montants[] = [$o['coupon_code'] === 'FIDELITE' ? 'Cadeau fidélité' : 'Remise ' . $o['coupon_code'], '-' . prix($o['remise'])];
        }
        $montants[] = [$o['mode_livraison'] === 'retrait' ? 'Retrait en boutique' : 'Livraison ' . $o['zone_nom'],
            $o['frais_livraison'] > 0 ? prix($o['frais_livraison']) : 'Offerte'];
        foreach ($montants as [$l, $v]) {
            G::text($im, 24, $P, $y, $gris, $semi, $l);
            self::right($im, 24, $W - $P, $y, $encre, $bold, $v);
            $y += 54;
        }
        // Total dans un bandeau
        $y += 6;
        imagefilledrectangle($im, $P, $y - 44, $W - $P, $y + 36, $doux);
        G::roundCorners($im, $P, $y - 44, $largeur, 80, 18, $blanc);
        G::text($im, 26, $P + 28, $y + 8, $encre, $black, $paye ? 'Total payé' : 'Total à payer');
        self::right($im, 36, $W - $P - 28, $y + 14, $rouge, $black, prix($o['total']));
        $y += 90;
        if ($paye) {
            // Bande du tampon : rien d'autre dessous, il reste lisible
            self::stamp($im, (int) ($W / 2 - 175), $y - 30, 'PAYÉ', date_fr($o['paye_le'], false), $black, $bold);
            $y += 200;
        }

        // Client et livraison
        G::text($im, 22, $P, $y, $gris, $bold, 'LIVRAISON');
        $y += 50;
        foreach ($blocsInfo as [$libelle, $lignes]) {
            G::text($im, 24, $P, $y, $gris, $semi, $libelle);
            foreach ($lignes as $k => $l) {
                G::text($im, 26, $P + 230, $y + $k * 40, $encre, $bold, $l);
            }
            $y += 20 + 40 * count($lignes);
        }

        // Pied : paiement et site
        imagefilledrectangle($im, 0, $H - 110, $W, $H, $vin);
        $pied = match (true) {
            $paye => 'Payé le ' . date_fr($o['paye_le']) . ($o['mode_paiement'] ? ', ' . $o['mode_paiement'] : ''),
            $statut === 'annulee' => 'Commande annulée',
            default => 'Paiement à la livraison',
        };
        G::text($im, G::fit($pied, $bold, 24, 640), $P, $H - 46, $blanc, $bold, $pied);
        $hote = preg_replace('/^www\./', '', (string) ($_SERVER['HTTP_HOST'] ?? ''));
        if ($hote !== '') {
            self::right($im, 22, $W - $P, $H - 46, $rose, $semi, $hote);
        }

        $ok = imagejpeg($im, $destination, 88);
        imagedestroy($im);
        return $ok;
    }

    /** Tampon rouge incliné « PAYÉ » avec la date, posé en transparence. */
    private static function stamp($im, int $x, int $y, string $mot, string $date, string $black, string $bold): void
    {
        $w = 300; $h = 150;
        $t = imagecreatetruecolor($w, $h);
        imagesavealpha($t, true);
        imagealphablending($t, false);
        imagefill($t, 0, 0, imagecolorallocatealpha($t, 0, 0, 0, 127));
        imagealphablending($t, true);
        $rouge = imagecolorallocatealpha($t, 0xC8, 0x10, 0x2E, 18);
        for ($i = 0; $i < 6; $i++) { // cadre épais
            imagerectangle($t, 4 + $i, 4 + $i, $w - 5 - $i, $h - 5 - $i, $rouge);
        }
        $b = imagettfbbox(54, 0, $black, $mot);
        imagettftext($t, 54, 0, (int) (($w - ($b[2] - $b[0])) / 2), 88, $rouge, $black, $mot);
        $b = imagettfbbox(18, 0, $bold, $date);
        imagettftext($t, 18, 0, (int) (($w - ($b[2] - $b[0])) / 2), 124, $rouge, $bold, $date);
        $r = imagerotate($t, 12, imagecolorallocatealpha($t, 0, 0, 0, 127));
        imagesavealpha($r, true);
        imagealphablending($im, true);
        imagecopy($im, $r, $x, $y, 0, 0, imagesx($r), imagesy($r));
        imagedestroy($t);
        imagedestroy($r);
    }

    /** Texte aligné à droite sur $xDroite. */
    private static function right($im, int $taille, int $xDroite, int $y, int $couleur, string $police, string $texte): void
    {
        $b = imagettfbbox($taille, 0, $police, $texte);
        imagettftext($im, $taille, 0, $xDroite - ($b[2] - $b[0]), $y, $couleur, $police, $texte);
    }

    /** Photo de l'article dans un carré : PNG détourés entiers avec une marge, photos recadrées. */
    private static function photo($im, ?string $fichier, int $x, int $y, int $taille, int $fond): void
    {
        $chemin = $fichier ? ROOT . '/uploads/' . basename($fichier) : '';
        if (!$chemin || !is_file($chemin)) {
            return;
        }
        $src = @imagecreatefromstring((string) file_get_contents($chemin));
        if (!$src) {
            return;
        }
        [$sw, $sh] = [imagesx($src), imagesy($src)];
        if (str_ends_with(strtolower($chemin), '.png')) {
            $marge = (int) ($taille * .1);
            $r = min(($taille - 2 * $marge) / $sw, ($taille - 2 * $marge) / $sh);
            $dw = (int) ($sw * $r); $dh = (int) ($sh * $r);
            imagecopyresampled($im, $src, $x + (int) (($taille - $dw) / 2), $y + (int) (($taille - $dh) / 2), 0, 0, $dw, $dh, $sw, $sh);
        } else {
            $r = max($taille / $sw, $taille / $sh);
            $cw = (int) round($taille / $r); $ch = (int) round($taille / $r);
            imagecopyresampled($im, $src, $x, $y, (int) (($sw - $cw) / 2), (int) (($sh - $ch) * .25), $taille, $taille, $cw, $ch);
        }
        imagedestroy($src);
    }
}
