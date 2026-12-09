<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Category;
use App\Models\Product;

final class HomeController extends Controller
{
    /** Page d'accueil : bannière, catégories, nouveautés, promos, comment commander. */
    public function index(): void
    {
        $this->view('shop/home', [
            'titre' => '',
            'categories' => Category::all(),
            'vitrine' => Product::showcase(6),
            // Le look animé (habillage) : les articles du catalogue que porte le modèle
            'look' => array_values(array_filter([
                'haut' => Product::find(10),
                'jean' => Product::find(7),
                'baskets' => Product::find(22),
            ])),
            'nouveautes' => Product::newest(8),
            'promos' => Product::onSale(4),
            'chiffres' => [
                'articles' => (int) \App\Core\Database::value('SELECT COUNT(*) FROM products WHERE actif = 1'),
                'zones' => count(\App\Models\DeliveryZone::active()),
                'clients' => (int) \App\Core\Database::value('SELECT COUNT(*) FROM customers'),
            ],
        ]);
    }
}
