<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Order;
use App\Models\Receipt;

/**
 * Page du livreur, ouverte depuis le lien secret reçu sur WhatsApp (sans compte).
 * Il voit l'adresse et le montant, puis appuie sur « Livrée » : statut, reçu et stock se mettent à jour tout seuls.
 */
final class CourierController extends Controller
{
    private function order(int|string $token): array
    {
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store');
        $token = (string) $token;
        $commande = Order::findByToken($token);
        if (!$commande) {
            http_response_code(404);
            exit('Ce lien de livraison n\'existe pas ou a expiré.');
        }
        return $commande;
    }

    public function show(int|string $token): void
    {
        $token = (string) $token;
        $commande = $this->order($token);
        $this->view('courier', [
            'titre' => 'Livraison ' . $commande['reference'],
            'sousTitre' => 'Livraison',
            'commande' => $commande,
            'items' => Order::items((int) $commande['id']),
            'token' => $token,
        ], 'auth');
    }

    public function deliver(int|string $token): void
    {
        $this->requirePost();
        $token = (string) $token;
        $commande = $this->order($token);
        $erreur = Order::changeStatus((int) $commande['id'], 'livree', $this->input('mode_paiement'));
        if ($erreur !== '') {
            flash($erreur, 'erreur');
        } else {
            flash('Merci ! La commande est marquée livrée et le reçu est envoyé dans le compte du client.');
        }
        redirect(url('livreur/' . $token));
    }
}
