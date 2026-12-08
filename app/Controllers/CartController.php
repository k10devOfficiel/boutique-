<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Coupon;
use App\Models\DeliveryZone;
use App\Models\Product;
use App\Services\Cart;

final class CartController extends Controller
{
    /** Page panier (C4). */
    public function index(): void
    {
        $zoneId = (int) ($_SESSION['zone_id'] ?? 0);
        $panier = Cart::summary($zoneId ?: null, $_SESSION['mode'] ?? 'livraison');
        foreach ($panier['alertes'] as $a) {
            flash($a, 'erreur');
        }
        $this->view('shop/cart', [
            'titre' => 'Mon panier',
            'panier' => $panier,
            'zones' => DeliveryZone::active(),
            'suggestions' => $panier['lignes'] ? [] : Product::bestSellers(4),
        ]);
    }

    /** Ajout au panier : une variante = taille + couleur (RG3, RG4, RG5). */
    public function add(): void
    {
        $this->requirePost();
        $produitId = $this->inputInt('produit_id');
        $taille = $this->input('taille');
        $couleur = $this->input('couleur');
        $quantite = max(1, min(Cart::MAX_PAR_LIGNE, $this->inputInt('quantite', 1)));

        if ($taille === '') {
            $erreur = 'Choisis une taille avant d\'ajouter l\'article.'; // RG4
        } else {
            $variante = \App\Core\Database::one(
                'SELECT id FROM product_variants WHERE product_id = ? AND taille = ? AND couleur = ?',
                [$produitId, $taille, $couleur]
            );
            $erreur = $variante ? Cart::add((int) $variante['id'], $quantite) : 'Cette combinaison taille et couleur n\'existe pas.';
        }

        if ($this->isAjax()) {
            $this->json(['ok' => $erreur === '', 'message' => $erreur ?: 'Article ajouté au panier.', 'count' => Cart::count()], $erreur ? 422 : 200);
        }
        if ($erreur !== '') {
            flash($erreur, 'erreur');
            redirect(url('produit/' . $produitId));
        }
        flash('Article ajouté au panier.');
        redirect(url('panier'));
    }

    public function update(): void
    {
        $this->requirePost();
        Cart::update($this->inputInt('variante_id'), $this->inputInt('quantite'));
        redirect(url('panier'));
    }

    public function remove(): void
    {
        $this->requirePost();
        Cart::remove($this->inputInt('variante_id'));
        flash('Article retiré du panier.');
        redirect(url('panier'));
    }

    public function coupon(): void
    {
        $this->requirePost();
        $code = strtoupper($this->input('code'));
        $sousTotal = Cart::summary()['sous_total'];
        [$coupon, $erreur] = Coupon::validate($code, $sousTotal);
        if ($coupon) {
            Cart::setCoupon($coupon['code']);
            flash('Code ' . $coupon['code'] . ' appliqué : ' . Coupon::label($coupon) . '.');
        } else {
            flash($erreur, 'erreur');
        }
        $this->back(url('panier'));
    }

    public function removeCoupon(): void
    {
        $this->requirePost();
        Cart::setCoupon(null);
        $this->back(url('panier'));
    }

    private function isAjax(): bool
    {
        return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
    }
}
