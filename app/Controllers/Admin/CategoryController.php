<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\Category;

final class CategoryController extends AdminController
{
    public function index(): void
    {
        $this->admin('categories', ['titre' => 'Catégories', 'categories' => Category::all()]);
    }

    public function store(): void
    {
        $this->save(null);
    }

    public function update(int $id): void
    {
        $this->save($id);
    }

    private function save(?int $id): void
    {
        $this->requirePost();
        $nom = mb_substr($this->input('nom'), 0, 80);
        if ($nom === '') {
            flash('Le nom de la catégorie est obligatoire.', 'erreur');
            redirect(admin_url('categories'));
        }
        Category::save($id, $nom, mb_substr($this->input('description'), 0, 255), $this->inputInt('ordre'));
        flash($id ? 'Catégorie mise à jour.' : 'Catégorie ajoutée.');
        redirect(admin_url('categories'));
    }

    public function destroy(int $id): void
    {
        $this->requirePost();
        $n = Category::countProducts($id);
        if ($n > 0) {
            flash('Impossible : ' . $n . ' produit(s) sont dans cette catégorie. Déplace-les d\'abord.', 'erreur');
        } else {
            Category::delete($id);
            flash('Catégorie supprimée.');
        }
        redirect(admin_url('categories'));
    }
}
