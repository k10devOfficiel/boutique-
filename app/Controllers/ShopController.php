<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Category;
use App\Models\Product;

final class ShopController extends Controller
{
    /** Catalogue complet avec filtres, tri et pagination (C1, C2, C7). */
    public function index(): void
    {
        $this->catalogue(null);
    }

    /** Catalogue d'une catégorie. */
    public function category(string $slug): void
    {
        $categorie = Category::findBySlug($slug);
        if (!$categorie) {
            http_response_code(404);
            (new PageController())->notFound();
            return;
        }
        $this->catalogue($categorie);
    }

    private function catalogue(?array $categorie): void
    {
        $filtres = [
            'categorie_id' => $categorie['id'] ?? 0,
            'q' => mb_substr($this->input('q'), 0, 80),
            'taille' => $this->input('taille'),
            'couleur' => $this->input('couleur'),
            'prix_min' => $this->inputInt('prix_min'),
            'prix_max' => $this->inputInt('prix_max'),
            'promo' => $this->input('promo') === '1',
            'dispo' => $this->input('dispo') === '1',
        ];
        $tri = array_key_exists($this->input('tri'), Product::TRIS) ? $this->input('tri') : 'nouveautes';
        $resultat = Product::search($filtres, $tri, max(1, $this->inputInt('page', 1)), 12);

        $this->view('shop/catalog', [
            'titre' => $categorie['nom'] ?? ($filtres['q'] !== '' ? 'Recherche' : 'Boutique'),
            'categorie' => $categorie,
            'categories' => Category::all(),
            'filtres' => $filtres,
            'tri' => $tri,
            'resultat' => $resultat,
            'options' => Product::filterOptions(),
        ]);
    }

    /** Fiche produit (C3). */
    public function show(int $id, string $slug = ''): void
    {
        $produit = Product::find($id);
        if (!$produit) {
            http_response_code(404);
            (new PageController())->notFound('Ce produit n\'existe pas ou n\'est plus en vente.');
            return;
        }
        // Compte une vue par produit et par session
        if (empty($_SESSION['vus'][$id])) {
            Product::addView($id);
            $_SESSION['vus'][$id] = true;
        }
        // Derniers produits consultés
        $_SESSION['recents'] = array_slice(array_values(array_unique([$id, ...($_SESSION['recents'] ?? [])])), 0, 8);

        $variantes = Product::variants($id);
        $tailles = [];
        $couleurs = [];
        foreach ($variantes as $v) {
            $tailles[$v['taille']] = ($tailles[$v['taille']] ?? 0) + $v['stock'];
            if ($v['couleur'] !== '') {
                $couleurs[$v['couleur']] = ($couleurs[$v['couleur']] ?? 0) + $v['stock'];
            }
        }

        $this->view('shop/product', [
            'titre' => $produit['nom'],
            'og' => [
                'titre' => $produit['nom'] . ' à ' . prix((int) ($produit['prix_promo'] ?: $produit['prix'])),
                'description' => 'Commande sur WhatsApp, paiement à la livraison. ' . mb_substr((string) $produit['description'], 0, 120),
                'image' => \App\Services\StatusImage::available() ? absolute_url(url('statut/' . $produit['id'])) : null,
                'largeur' => 1080, 'hauteur' => 1920,
            ],
            'produit' => $produit,
            'images' => Product::images($id),
            'variantes' => $variantes,
            'tailles' => $tailles,
            'couleurs' => $couleurs,
            'similaires' => Product::related($produit, 4),
        ]);
    }

    /** Image de statut WhatsApp d'un article (générée et mise en cache automatiquement). */
    public function statusImage(int $id): void
    {
        $produit = Product::find($id);
        $fichier = $produit ? \App\Services\StatusImage::path($produit) : null;
        if (!$fichier) {
            http_response_code(404);
            exit('Image indisponible.');
        }
        header('Content-Type: image/jpeg');
        header('Content-Length: ' . filesize($fichier));
        header('Cache-Control: public, max-age=3600');
        header('Content-Disposition: inline; filename="statut-' . $id . '.jpg"');
        readfile($fichier);
    }

    /** « Préviens-moi au retour » sur une taille épuisée (client connecté). */
    public function alert(): void
    {
        $this->requirePost();
        $produitId = $this->inputInt('produit_id');
        if (!\App\Models\Account::check()) {
            flash('Connecte-toi pour être prévenu du retour de cet article.');
            redirect(url('connexion', ['retour' => 'produit-' . $produitId]));
        }
        $variante = null;
        foreach (Product::variants($produitId) as $v) {
            if ((int) $v['id'] === $this->inputInt('variante_id') && $v['stock'] <= 0) {
                $variante = $v;
            }
        }
        if ($variante) {
            \App\Models\StockAlert::add((int) $variante['id'], (int) \App\Models\Account::id());
            flash('C\'est noté ! On t\'écrit sur WhatsApp dès que la taille ' . $variante['taille'] . ' revient.');
        }
        redirect(url('produit/' . $produitId));
    }
}
