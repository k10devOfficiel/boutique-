<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Upload;
use App\Models\Category;
use App\Models\Product;

/**
 * Gestion des produits, de leurs variantes (taille, couleur, stock) et photos (V2, V3).
 */
final class ProductController extends AdminController
{
    public function index(): void
    {
        $q = mb_substr($this->input('q'), 0, 60);
        $categorie = $this->inputInt('categorie');
        $etat = $this->input('etat');
        $this->admin('products/index', [
            'titre' => 'Produits',
            'produits' => Product::adminList($q, $categorie, $etat),
            'categories' => Category::all(),
            'q' => $q,
            'categorie' => $categorie,
            'etat' => $etat,
        ]);
    }

    public function create(): void
    {
        $this->form(null);
    }

    public function edit(int $id): void
    {
        $produit = Product::find($id, false);
        if (!$produit) {
            flash('Produit introuvable.', 'erreur');
            redirect(admin_url('produits'));
        }
        $this->form($produit);
    }

    private function form(?array $produit): void
    {
        $this->admin('products/form', [
            'titre' => $produit ? 'Modifier ' . $produit['nom'] : 'Nouveau produit',
            'produit' => $produit,
            'variantes' => $produit ? Product::variants((int) $produit['id']) : [],
            'images' => $produit ? Product::images((int) $produit['id']) : [],
            'categories' => Category::all(),
        ]);
        clear_old();
    }

    public function store(): void
    {
        $this->save(null);
    }

    public function update(int $id): void
    {
        if (!Product::find($id, false)) {
            redirect(admin_url('produits'));
        }
        $this->save($id);
    }

    private function save(?int $id): void
    {
        $this->requirePost();
        $retour = $id ? admin_url('produits/' . $id) : admin_url('produits/nouveau');

        $d = [
            'nom' => mb_substr($this->input('nom'), 0, 140),
            'category_id' => $this->inputInt('category_id'),
            'description' => mb_substr($this->input('description'), 0, 3000),
            'prix' => $this->input('prix'),
            'prix_promo' => $this->input('prix_promo'),
            'en_vedette' => isset($_POST['en_vedette']) ? 1 : 0,
            'actif' => isset($_POST['actif']) ? 1 : 0,
        ];

        // Variantes envoyées : taille[], couleur[], stock[]
        $variantes = [];
        $tailles = (array) ($_POST['v_taille'] ?? []);
        foreach ($tailles as $i => $taille) {
            $taille = mb_substr(trim((string) $taille), 0, 30);
            $couleur = mb_substr(trim((string) ($_POST['v_couleur'][$i] ?? '')), 0, 40);
            if ($taille === '') {
                continue;
            }
            $cle = mb_strtolower($taille . '|' . $couleur);
            $variantes[$cle] = ['taille' => $taille, 'couleur' => $couleur, 'stock' => max(0, (int) ($_POST['v_stock'][$i] ?? 0))];
        }
        $variantes = array_values($variantes);

        $erreurs = [];
        if ($d['nom'] === '') $erreurs[] = 'Le nom est obligatoire.';
        if (!Category::find($d['category_id'])) $erreurs[] = 'Choisis une catégorie.';
        if (!ctype_digit($d['prix']) || (int) $d['prix'] <= 0) $erreurs[] = 'Le prix doit être un nombre entier en FCFA, sans espace (RG8).';
        if ($d['prix_promo'] !== '' && (!ctype_digit($d['prix_promo']) || (int) $d['prix_promo'] >= (int) $d['prix'])) {
            $erreurs[] = 'Le prix promo doit être un nombre entier, inférieur au prix normal.';
        }
        if (!$variantes) $erreurs[] = 'Ajoute au moins une taille avec son stock.';

        $photos = Upload::files('photos');
        foreach ($photos as $f) {
            $e = Upload::check($f);
            if ($e && !in_array($e, $erreurs, true)) $erreurs[] = $e;
        }
        if (!$id && !$photos) $erreurs[] = 'Ajoute au moins une photo.';
        $vitrine = $_FILES['vitrine'] ?? null;
        if ($vitrine && $vitrine['error'] !== UPLOAD_ERR_NO_FILE) {
            $e = Upload::check($vitrine);
            if ($e) $erreurs[] = 'Vitrine : ' . $e;
        } else {
            $vitrine = null;
        }

        if ($erreurs) {
            foreach ($erreurs as $e) flash($e, 'erreur');
            keep_old($_POST);
            redirect($retour);
        }

        $d['prix'] = (int) $d['prix'];
        $d['prix_promo'] = $d['prix_promo'] === '' ? null : (int) $d['prix_promo'];
        $nouvelId = Product::save($id, $d, $variantes);

        // Vitrine de l'accueil : couleur (format #RRGGBB) et photo détourée
        $couleur = preg_match('/^#[0-9A-Fa-f]{6}$/', $this->input('vitrine_couleur')) ? strtoupper($this->input('vitrine_couleur')) : null;
        if (!empty($_POST['vitrine_retirer'])) {
            \App\Core\Database::query('UPDATE products SET vitrine_image = NULL WHERE id = ?', [$nouvelId]);
        } elseif ($vitrine && ($fichier = Upload::store($vitrine))) {
            \App\Core\Database::query('UPDATE products SET vitrine_image = ?, vitrine_couleur = ? WHERE id = ?', [$fichier, $couleur, $nouvelId]);
        } elseif ($couleur) {
            \App\Core\Database::query('UPDATE products SET vitrine_couleur = ? WHERE id = ?', [$couleur, $nouvelId]);
        }

        $echecs = 0;
        foreach ($photos as $f) {
            $fichier = Upload::store($f);
            $fichier ? Product::addImage($nouvelId, $fichier) : $echecs++;
        }

        flash($id ? 'Produit mis à jour.' : 'Produit ajouté à la boutique.');
        if ($echecs) flash($echecs . ' photo(s) n\'ont pas pu être enregistrées.', 'erreur');
        redirect(admin_url('produits/' . $nouvelId));
    }

    public function destroy(int $id): void
    {
        $this->requirePost();
        Product::delete($id);
        flash('Produit supprimé.');
        redirect(admin_url('produits'));
    }

    /** Active ou masque, met en vedette ou non. */
    public function toggle(int $id): void
    {
        $this->requirePost();
        Product::toggle($id, $this->input('champ'));
        $this->back(admin_url('produits'));
    }

    public function mainImage(int $imageId): void
    {
        $this->requirePost();
        $produitId = Product::setMainImage($imageId);
        flash('Photo principale changée.');
        redirect($produitId ? admin_url('produits/' . $produitId) : admin_url('produits'));
    }

    public function deleteImage(int $imageId): void
    {
        $this->requirePost();
        $produitId = Product::deleteImage($imageId);
        flash('Photo supprimée.');
        redirect($produitId ? admin_url('produits/' . $produitId) : admin_url('produits'));
    }
}
