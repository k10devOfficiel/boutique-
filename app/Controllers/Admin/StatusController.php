<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\Product;
use App\Services\StatusImage;

/** Statut WhatsApp du jour : la sélection et les images se font toutes seules. */
final class StatusController extends AdminController
{
    public function index(): void
    {
        $choisi = $this->inputInt('id');
        $produits = StatusImage::dailyPicks(4);
        if ($choisi && ($p = Product::find($choisi))) {
            $produits = [$p, ...array_filter($produits, fn($x) => (int) $x['id'] !== $choisi)];
        }
        $this->admin('statuses', [
            'titre' => 'Statut WhatsApp',
            'produits' => array_slice($produits, 0, $choisi ? 5 : 4),
            'tous' => Product::adminList('', 0, ''),
            'gd' => StatusImage::available(),
        ]);
    }
}
