<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Throttle;
use App\Core\Controller;
use App\Core\Database;

/**
 * Connexion, première installation et compte du vendeur (V1).
 */
final class AuthController extends Controller
{
    public function login(): void
    {
        if (Auth::needsSetup()) {
            redirect(admin_url('installation'));
        }
        if (Auth::check()) {
            redirect(admin_url());
        }
        $this->view('admin/login', ['titre' => 'Connexion'], 'auth');
    }

    public function authenticate(): void
    {
        $this->requirePost();

        // Freine les essais de mots de passe à la chaîne : 5 échecs par compte ou 20 par adresse IP en 15 minutes
        $identifiant = mb_strtolower($this->input('identifiant'));
        $cles = ['admin:' . $identifiant, 'admin-ip:' . Throttle::ip()];
        if (Throttle::tooMany($cles[0], 5, 15) || Throttle::tooMany($cles[1], 20, 15)) {
            flash('Trop d\'essais. Réessaie dans 15 minutes.', 'erreur');
            redirect(admin_url('connexion'));
        }

        if (Auth::attempt($this->input('identifiant'), (string) ($_POST['mot_de_passe'] ?? ''))) {
            Throttle::clear($cles[0]);
            flash('Bienvenue !');
            redirect(admin_url());
        }
        Throttle::hit($cles[0]);
        Throttle::hit($cles[1]);
        flash('Identifiant ou mot de passe incorrect.', 'erreur');
        keep_old(['identifiant' => $this->input('identifiant')]);
        redirect(admin_url('connexion'));
    }

    /** Première visite : création du compte vendeur (impossible ensuite). */
    public function setup(): void
    {
        if (!Auth::needsSetup()) {
            redirect(admin_url('connexion'));
        }
        $this->view('admin/setup', ['titre' => 'Créer le compte vendeur'], 'auth');
        clear_old();
    }

    public function storeSetup(): void
    {
        $this->requirePost();
        if (!Auth::needsSetup()) {
            redirect(admin_url('connexion'));
        }
        $nom = mb_substr($this->input('nom'), 0, 80);
        $identifiant = $this->input('identifiant');
        $mdp = (string) ($_POST['mot_de_passe'] ?? '');
        $erreur = $this->validerCompte($nom, $identifiant, $mdp, (string) ($_POST['confirmation'] ?? ''));
        if ($erreur) {
            flash($erreur, 'erreur');
            keep_old(['nom' => $nom, 'identifiant' => $identifiant]);
            redirect(admin_url('installation'));
        }
        // Le mot de passe est haché : il n'est jamais stocké en clair
        Database::insert('users', ['nom' => $nom, 'identifiant' => $identifiant, 'mot_de_passe' => password_hash($mdp, PASSWORD_DEFAULT)]);
        Auth::attempt($identifiant, $mdp);
        flash('Ton compte est créé. Pense à régler le numéro WhatsApp dans les paramètres.');
        redirect(admin_url('parametres'));
    }

    public function logout(): void
    {
        $this->requirePost();
        Auth::logout();
        redirect(admin_url('connexion'));
    }

    public function account(): void
    {
        $this->guard();
        $this->view('admin/account', ['titre' => 'Mon compte', 'user' => Auth::user()], 'admin');
    }

    public function updateAccount(): void
    {
        $this->guard();
        $this->requirePost();
        $user = Database::one('SELECT * FROM users WHERE id = ?', [Auth::id()]);
        $nom = mb_substr($this->input('nom'), 0, 80);
        $actuel = (string) ($_POST['actuel'] ?? '');
        $nouveau = (string) ($_POST['nouveau'] ?? '');

        if (!password_verify($actuel, $user['mot_de_passe'])) {
            flash('Ton mot de passe actuel est incorrect.', 'erreur');
            redirect(admin_url('compte'));
        }
        $donnees = ['nom' => $nom ?: $user['nom']];
        if ($nouveau !== '') {
            $erreur = $this->validerCompte($donnees['nom'], $user['identifiant'], $nouveau, (string) ($_POST['confirmation'] ?? ''));
            if ($erreur) {
                flash($erreur, 'erreur');
                redirect(admin_url('compte'));
            }
            $donnees['mot_de_passe'] = password_hash($nouveau, PASSWORD_DEFAULT);
        }
        Database::update('users', (int) $user['id'], $donnees);
        flash('Compte mis à jour.');
        redirect(admin_url('compte'));
    }

    private function guard(): void
    {
        if (!Auth::check()) {
            redirect(admin_url('connexion'));
        }
    }

    private function validerCompte(string $nom, string $identifiant, string $mdp, string $confirmation): string
    {
        if ($nom === '') return 'Indique ton nom.';
        if (!preg_match('/^[a-zA-Z0-9._-]{3,60}$/', $identifiant)) return 'L\'identifiant doit faire 3 à 60 caractères : lettres, chiffres, point ou tiret.';
        if (strlen($mdp) < 8) return 'Le mot de passe doit faire au moins 8 caractères.';
        if (!preg_match('/\d/', $mdp) || !preg_match('/[A-Za-z]/', $mdp)) return 'Le mot de passe doit contenir des lettres et des chiffres.';
        if ($mdp !== $confirmation) return 'Les deux mots de passe ne sont pas identiques.';
        return '';
    }
}
