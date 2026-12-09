<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Account;

use App\Core\Database;
use App\Models\Coupon;
use App\Models\DeliveryZone;
use App\Models\Setting;

/**
 * Panier stocké dans la session : [identifiant de variante => quantité].
 * Une variante = un produit dans une taille et une couleur (RG5 : deux tailles = deux lignes).
 * Les prix sont toujours relus dans la base (RG6).
 */
final class Cart
{
    public const MAX_PAR_LIGNE = 20;

    public static function raw(): array
    {
        return $_SESSION['cart'] ?? [];
    }

    public static function count(): int
    {
        return array_sum(self::raw());
    }

    /** Ajoute une variante. Renvoie un message d'erreur ou ''. */
    public static function add(int $variantId, int $quantite = 1): string
    {
        $v = \App\Models\Product::variant($variantId);
        if (!$v || !$v['actif']) {
            return 'Cet article n\'est plus disponible.';
        }
        $dejaDansPanier = self::raw()[$variantId] ?? 0;
        $voulu = $dejaDansPanier + max(1, $quantite);
        if ($v['stock'] <= 0) {
            return 'Cette taille est épuisée.'; // RG3
        }
        if ($voulu > $v['stock']) {
            $_SESSION['cart'][$variantId] = (int) $v['stock'];
            return 'Il ne reste que ' . $v['stock'] . ' pièce(s) dans cette taille : ton panier a été ajusté.';
        }
        $_SESSION['cart'][$variantId] = min(self::MAX_PAR_LIGNE, $voulu);
        return '';
    }

    public static function update(int $variantId, int $quantite): void
    {
        if ($quantite <= 0) {
            self::remove($variantId);
            return;
        }
        if (isset($_SESSION['cart'][$variantId])) {
            $_SESSION['cart'][$variantId] = min(self::MAX_PAR_LIGNE, $quantite);
        }
    }

    public static function remove(int $variantId): void
    {
        unset($_SESSION['cart'][$variantId]);
    }

    public static function clear(): void
    {
        unset($_SESSION['cart'], $_SESSION['coupon']);
    }

    public static function setCoupon(?string $code): void
    {
        if ($code === null) {
            unset($_SESSION['coupon']);
        } else {
            $_SESSION['coupon'] = strtoupper($code);
        }
    }

    /**
     * Calcule tout le panier : lignes, sous-total, remise, livraison, total.
     * Les quantités sont ajustées au stock réel.
     */
    public static function summary(?int $zoneId = null, string $mode = 'livraison'): array
    {
        $brut = self::raw();
        $lignes = [];
        $alertes = [];
        $sousTotal = 0;

        if ($brut) {
            $ids = array_keys($brut);
            $variantes = Database::all(
                'SELECT v.id, v.product_id, v.taille, v.couleur, v.stock, p.nom, p.slug, p.actif, p.prix, p.prix_promo,
                        COALESCE(p.prix_promo, p.prix) AS prix_effectif,
                        (SELECT pi.fichier FROM product_images pi WHERE pi.product_id = p.id ORDER BY pi.ordre LIMIT 1) AS image
                 FROM product_variants v JOIN products p ON p.id = v.product_id
                 WHERE v.id IN (' . Database::marks(count($ids)) . ')',
                $ids
            );
            $parId = array_column($variantes, null, 'id');

            foreach ($brut as $vid => $qte) {
                $v = $parId[$vid] ?? null;
                if (!$v || !$v['actif'] || $v['stock'] <= 0) {
                    $alertes[] = ($v['nom'] ?? 'Un article') . ($v ? ' (' . $v['taille'] . ')' : '') . ' n\'est plus disponible et a été retiré.';
                    self::remove((int) $vid);
                    continue;
                }
                if ($qte > $v['stock']) {
                    $alertes[] = 'Il ne reste que ' . $v['stock'] . ' ' . $v['nom'] . ' en ' . $v['taille'] . ' : quantité ajustée.';
                    $qte = (int) $v['stock'];
                    $_SESSION['cart'][$vid] = $qte;
                }
                $ligneTotal = (int) $v['prix_effectif'] * $qte;
                $sousTotal += $ligneTotal;
                $lignes[] = $v + ['quantite' => (int) $qte, 'total' => $ligneTotal];
            }
        }

        // Code promo
        $coupon = null;
        $remise = 0;
        $erreurCoupon = '';
        if (!empty($_SESSION['coupon']) && $sousTotal > 0) {
            [$coupon, $erreurCoupon] = Coupon::validate($_SESSION['coupon'], $sousTotal);
            if ($coupon) {
                $remise = Coupon::discount($coupon, $sousTotal);
            }
        }

        // Fidélité : appliquée toute seule si le client y a droit (et si elle vaut plus que son code promo)
        $fidelite = null;
        $infoFidelite = null;
        if (Account::check() && $sousTotal > 0) {
            $infoFidelite = Account::fidelite((int) Account::id());
            if ($infoFidelite['disponible']) {
                $remiseFidelite = intdiv($sousTotal * $infoFidelite['remise'], 100);
                if ($remiseFidelite > $remise) {
                    $remise = $remiseFidelite;
                    $fidelite = $infoFidelite;
                    $coupon = null;
                }
            }
        }

        // Livraison
        $zone = $zoneId ? DeliveryZone::find($zoneId) : null;
        $seuilGratuit = (int) Setting::get('livraison_gratuite_des', '0');
        $livraisonOfferte = $seuilGratuit > 0 && ($sousTotal - $remise) >= $seuilGratuit;
        $frais = 0;
        if ($mode === 'livraison' && $zone && $zone['actif'] && !$livraisonOfferte) {
            $frais = (int) $zone['frais'];
        }

        return [
            'lignes' => $lignes,
            'alertes' => $alertes,
            'nombre' => array_sum(array_column($lignes, 'quantite')),
            'sous_total' => $sousTotal,
            'coupon' => $coupon,
            'erreur_coupon' => $erreurCoupon,
            'remise' => $remise,
            'fidelite' => $fidelite,
            'info_fidelite' => $infoFidelite,
            'libelle_remise' => $fidelite ? 'Cadeau fidélité -' . $fidelite['remise'] . ' %' : ($coupon['code'] ?? ''),
            'zone' => $zone,
            'mode' => $mode,
            'frais' => $frais,
            'livraison_offerte' => $livraisonOfferte,
            'seuil_gratuit' => $seuilGratuit,
            'total' => max(0, $sousTotal - $remise) + $frais,
        ];
    }
}
