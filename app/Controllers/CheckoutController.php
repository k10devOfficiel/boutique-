<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Models\Account;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Services\Cart;
use RuntimeException;

final class CheckoutController extends Controller
{
    /** Pour commander, il faut être connecté : on retrouve ainsi le client quand il revient. */
    private function requireCustomer(): array
    {
        $client = Account::current();
        if (!$client) {
            flash('Connecte-toi ou crée ton compte pour finaliser ta commande. Ton panier est gardé.');
            redirect(url('connexion', ['retour' => 'commande']));
        }
        return $client;
    }

    /** Formulaire de commande (C5), pré-rempli avec le compte du client. */
    public function index(): void
    {
        $compte = $this->requireCustomer();
        $zoneId = (int) old('zone_id', $_SESSION['zone_id'] ?? ($compte['zone_id'] ?? 0));
        $mode = old('mode', $_SESSION['mode'] ?? 'livraison');
        $panier = Cart::summary($zoneId ?: null, $mode);
        if (!$panier['lignes']) {
            flash('Ton panier est vide.', 'erreur');
            redirect(url('panier'));
        }
        $this->view('shop/checkout', [
            'titre' => 'Finaliser ma commande',
            'panier' => $panier,
            'zones' => DeliveryZone::active(),
            'client' => [
                'nom' => $compte['nom'],
                'telephone' => $compte['telephone'],
                'adresse' => $compte['adresse'] ?? '',
            ],
        ]);
        clear_old();
    }

    /** Enregistre la commande puis renvoie vers WhatsApp (C6). */
    public function store(): void
    {
        $this->requirePost();
        $compte = $this->requireCustomer();

        $client = [
            'nom' => mb_substr($this->input('nom'), 0, 120),
            'telephone' => mb_substr($this->input('telephone'), 0, 30),
            'adresse' => mb_substr($this->input('adresse'), 0, 255),
            'note' => mb_substr($this->input('note'), 0, 500),
        ];
        $mode = $this->input('mode') === 'retrait' ? 'retrait' : 'livraison';
        $zoneId = $this->inputInt('zone_id');
        keep_old($client + ['mode' => $mode, 'zone_id' => $zoneId]);

        // RG7 : nom et téléphone obligatoires, zone obligatoire en livraison
        $erreurs = [];
        if ($client['nom'] === '') $erreurs[] = 'Indique ton nom.';
        if (!preg_match('/^[0-9 +().-]{8,30}$/', $client['telephone'])) $erreurs[] = 'Indique un numéro de téléphone valide.';
        $zone = $zoneId ? DeliveryZone::find($zoneId) : null;
        if ($mode === 'livraison' && (!$zone || !$zone['actif'])) $erreurs[] = 'Choisis ta zone de livraison.';
        if ($erreurs) {
            foreach ($erreurs as $e) {
                flash($e, 'erreur');
            }
            redirect(url('commande'));
        }

        // RG6 : tout est recalculé à partir de la base
        $panier = Cart::summary($zoneId ?: null, $mode);
        if (!$panier['lignes']) {
            flash('Ton panier est vide.', 'erreur');
            redirect(url('panier'));
        }
        if ($panier['alertes']) {
            foreach ($panier['alertes'] as $a) {
                flash($a, 'erreur');
            }
            redirect(url('panier'));
        }

        try {
            $commande = Order::create($panier, $client, (int) $compte['id']);
        } catch (RuntimeException $e) {
            flash($e->getMessage(), 'erreur');
            redirect(url('panier'));
        }

        Cart::clear();
        clear_old();
        // On retient la zone et l'adresse pour la prochaine commande
        Account::updateProfile((int) $compte['id'], $compte['nom'], $mode === 'livraison' ? $zoneId : ($compte['zone_id'] ?? null), $client['adresse'] ?: ($compte['adresse'] ?? null));
        $_SESSION['zone_id'] = $zoneId;
        $_SESSION['mode'] = $mode;

        redirect(url('commande/merci/' . $commande['reference']));
    }

    /** Confirmation : récapitulatif et bouton WhatsApp. */
    public function thanks(string $reference): void
    {
        // Seul le client qui a passé la commande voit cette page
        $compte = $this->requireCustomer();
        $commande = Order::findByReference($reference);
        if (!$commande || (int) $commande['customer_id'] !== (int) $compte['id']) {
            redirect(url('compte'));
        }
        $items = Order::items((int) $commande['id']);
        $this->view('shop/thanks', [
            'titre' => 'Merci pour ta commande',
            'commande' => $commande,
            'items' => $items,
            'lienWhatsapp' => whatsapp_link(setting('whatsapp'), Order::whatsappMessage($commande, $items)),
        ]);
    }
}
