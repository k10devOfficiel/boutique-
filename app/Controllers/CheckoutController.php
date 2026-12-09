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

        // Anti-abus : pas plus de 3 commandes en attente de confirmation (elles bloquent du stock)
        $enAttente = (int) \App\Core\Database::value("SELECT COUNT(*) FROM orders WHERE customer_id = ? AND statut = 'nouvelle'", [$compte['id']]);
        if ($enAttente >= 3) {
            flash('Tu as déjà 3 commandes en attente de confirmation. Écris-nous sur WhatsApp pour les valider avant d\'en passer une autre.', 'erreur');
            redirect(url('compte'));
        }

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
            'imageCommande' => \App\Services\StatusImage::available() ? \App\Services\OrderImage::url($commande) : null,
        ]);
    }

    /** Page de la photo de commande : WhatsApp lit ses balises og:image et affiche l'image dans la discussion. */
    public function photo(string $reference): void
    {
        $commande = Order::findByReference($reference);
        $cle = (string) ($_GET['k'] ?? '');
        if (!$commande || !hash_equals(\App\Services\OrderImage::key($commande['reference']), $cle)) {
            http_response_code(404);
            exit('Page introuvable.');
        }
        header('X-Robots-Tag: noindex');
        $paye = $commande['statut'] === 'livree' && $commande['recu_numero'];
        $image = \App\Services\OrderImage::url($commande) . '&v=' . substr(md5($commande['statut'] . $commande['recu_numero']), 0, 6);
        $this->view('shop/order_photo', [
            'titre' => ($paye ? 'Reçu ' . $commande['recu_numero'] : 'Commande ' . $commande['reference']),
            'commande' => $commande,
            'image' => $image,
            'paye' => $paye,
            'og' => [
                'titre' => $paye ? 'Reçu ' . $commande['recu_numero'] . ' : PAYÉ' : 'Commande ' . $commande['reference'] . ' : ' . statut_label($commande['statut']),
                'description' => prix($commande['total']) . ($paye ? ' payés' : ' à payer à la livraison') . ', ' . $commande['client_nom'],
                'image' => $image,
            ],
        ]);
    }

    /** Image récapitulative de la commande, protégée par sa clé (lien envoyé sur WhatsApp). */
    public function image(string $reference): void
    {
        $commande = Order::findByReference($reference);
        $cle = (string) ($_GET['k'] ?? '');
        if (!$commande || !hash_equals(\App\Services\OrderImage::key($commande['reference']), $cle)) {
            http_response_code(404);
            exit('Image introuvable.');
        }
        $fichier = \App\Services\OrderImage::path($commande, Order::items((int) $commande['id']));
        if (!$fichier) {
            http_response_code(404);
            exit('Image indisponible.');
        }
        header('Content-Type: image/jpeg');
        header('Content-Length: ' . filesize($fichier));
        header('Cache-Control: private, max-age=600');
        header('X-Robots-Tag: noindex');
        header('Content-Disposition: inline; filename="commande-' . $commande['reference'] . '.jpg"');
        readfile($fichier);
    }
}
