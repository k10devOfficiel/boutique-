<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Throttle;
use App\Models\Account;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Receipt;

/**
 * Espace client : connexion, inscription, mes commandes, mes reçus, mes informations.
 */
final class AccountController extends Controller
{
    /** Après connexion, on ne renvoie que vers une page connue (pas de redirection ouverte). */
    private function destination(): string
    {
        $retour = $this->input('retour');
        if (preg_match('/^produit-(\d{1,9})$/', $retour, $m)) {
            return url('produit/' . $m[1]);
        }
        return $retour === 'commande' ? url('commande') : url('compte');
    }

    /** Paramètre « retour » accepté : commande ou produit-123 (rien d'autre, pas de redirection ouverte). */
    private function retourParam(): array
    {
        $r = $this->input('retour');
        return $r === 'commande' || preg_match('/^produit-\d{1,9}$/', $r) ? ['retour' => $r] : [];
    }

    private function requireCustomer(): array
    {
        $client = Account::current();
        if (!$client) {
            flash('Connecte-toi pour voir ton compte.', 'erreur');
            redirect(url('connexion'));
        }
        return $client;
    }

    public function login(): void
    {
        if (Account::check()) {
            redirect($this->destination());
        }
        $this->view('account/auth', ['titre' => 'Connexion', 'onglet' => 'connexion', 'retour' => $this->retourParam()['retour'] ?? '']);
        clear_old();
    }

    public function register(): void
    {
        if (Account::check()) {
            redirect($this->destination());
        }
        $this->view('account/auth', ['titre' => 'Créer mon compte', 'onglet' => 'inscription', 'retour' => $this->retourParam()['retour'] ?? '']);
        clear_old();
    }

    public function authenticate(): void
    {
        $this->requirePost();
        $telephone = $this->input('telephone');
        $retour = $this->retourParam();
        keep_old(['telephone' => $telephone]);

        // 5 échecs par numéro ou 20 par adresse IP en 15 minutes, compté en base (effacer ses cookies n'y change rien)
        $cles = ['client:' . Account::digits($telephone), 'client-ip:' . Throttle::ip()];
        if (Throttle::tooMany($cles[0], 5, 15) || Throttle::tooMany($cles[1], 20, 15)) {
            flash('Trop d\'essais. Réessaie dans 15 minutes, ou écris-nous sur WhatsApp.', 'erreur');
            redirect(url('connexion', $retour));
        }
        if (!Account::attempt($telephone, (string) ($_POST['mot_de_passe'] ?? ''))) {
            Throttle::hit($cles[0]);
            Throttle::hit($cles[1]);
            flash('Numéro ou mot de passe incorrect.', 'erreur');
            redirect(url('connexion', $retour));
        }
        Throttle::clear($cles[0]);
        clear_old();
        flash('Content de te revoir, ' . explode(' ', Account::current()['nom'])[0] . ' !');
        redirect($this->destination());
    }

    public function store(): void
    {
        $this->requirePost();
        $nom = mb_substr($this->input('nom'), 0, 120);
        $telephone = $this->input('telephone');
        $mdp = (string) ($_POST['mot_de_passe'] ?? '');
        $retour = $this->retourParam();
        keep_old(['nom' => $nom, 'telephone' => $telephone]);

        // Pas plus de 5 comptes créés par heure depuis la même connexion (robots)
        if (Throttle::tooMany('inscription-ip:' . Throttle::ip(), 5, 60)) {
            flash('Trop de comptes créés depuis cette connexion. Réessaie plus tard.', 'erreur');
            redirect(url('inscription', $retour));
        }

        $erreurs = [];
        if ($nom === '') $erreurs[] = 'Indique ton nom.';
        $chiffres = Account::digits($telephone);
        if (strlen($chiffres) < 8 || strlen($chiffres) > 15) $erreurs[] = 'Indique un numéro de téléphone valide.';
        elseif (Account::exists($chiffres)) $erreurs[] = 'Ce numéro a déjà un compte : connecte-toi.';
        if (mb_strlen($mdp) < 6) $erreurs[] = 'Le mot de passe doit faire au moins 6 caractères.';
        if ($erreurs) {
            foreach ($erreurs as $e) {
                flash($e, 'erreur');
            }
            redirect(url('inscription', $retour));
        }

        Throttle::hit('inscription-ip:' . Throttle::ip());
        Account::register($nom, $chiffres, $mdp);
        clear_old();
        flash('Ton compte est créé. Bienvenue ' . explode(' ', $nom)[0] . ' !');
        redirect($this->destination());
    }

    public function logout(): void
    {
        $this->requirePost();
        Account::logout();
        flash('Tu es déconnecté.');
        redirect(url());
    }

    /** Mon compte : mes commandes et mes informations. */
    public function index(): void
    {
        $client = $this->requireCustomer();
        $this->view('account/index', [
            'titre' => 'Mon compte',
            'client' => $client,
            'commandes' => Account::orders((int) $client['id']),
            'zones' => DeliveryZone::active(),
        ]);
    }

    public function update(): void
    {
        $this->requirePost();
        $client = $this->requireCustomer();
        $nom = mb_substr($this->input('nom'), 0, 120);
        if ($nom === '') {
            flash('Indique ton nom.', 'erreur');
            redirect(url('compte') . '#infos');
        }
        $zone = $this->inputInt('zone_id');
        Account::updateProfile((int) $client['id'], $nom, $zone && DeliveryZone::find($zone) ? $zone : null, mb_substr($this->input('adresse'), 0, 255));
        flash('Tes informations sont enregistrées.');
        redirect(url('compte') . '#infos');
    }

    public function password(): void
    {
        $this->requirePost();
        $client = $this->requireCustomer();
        $nouveau = (string) ($_POST['nouveau'] ?? '');
        if (mb_strlen($nouveau) < 6) {
            flash('Le nouveau mot de passe doit faire au moins 6 caractères.', 'erreur');
        } elseif (!Account::changePassword((int) $client['id'], (string) ($_POST['actuel'] ?? ''), $nouveau)) {
            flash('Ton mot de passe actuel est incorrect.', 'erreur');
        } else {
            flash('Mot de passe modifié.');
        }
        redirect(url('compte') . '#infos');
    }

    /** Le reçu d'une de MES commandes (jamais celle d'un autre client). */
    public function receipt(string $reference): void
    {
        $client = $this->requireCustomer();
        $commande = Order::findByReference($reference);
        if (!$commande || (int) $commande['customer_id'] !== (int) $client['id']) {
            http_response_code(404);
            $this->view('shop/404', ['titre' => 'Reçu introuvable', 'message' => 'Ce reçu n\'existe pas ou appartient à un autre compte.', 'suggestions' => []]);
            return;
        }
        $this->view('receipt', [
            'commande' => $commande,
            'items' => Order::items((int) $commande['id']),
            'recu' => Receipt::build($commande),
            'retour' => url('compte'),
        ], 'print');
    }
}
