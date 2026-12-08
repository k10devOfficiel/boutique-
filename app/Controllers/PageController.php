<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\DeliveryZone;
use App\Models\Product;

final class PageController extends Controller
{
    public function delivery(): void
    {
        $this->view('shop/delivery', ['titre' => 'Livraison et retrait', 'zones' => DeliveryZone::active()]);
    }

    public function contact(): void
    {
        $this->view('shop/contact', ['titre' => 'Contact']);
    }

    public function notFound(string $message = 'La page que tu cherches n\'existe pas ou a été déplacée.'): void
    {
        // Une adresse inconnue dans l'espace vendeur ne révèle pas son existence
        $this->view('shop/404', [
            'titre' => 'Page introuvable',
            'message' => $message,
            'suggestions' => Product::bestSellers(4),
        ]);
    }
}
