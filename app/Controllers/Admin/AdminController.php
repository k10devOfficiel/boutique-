<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;

/**
 * Base de toutes les pages de l'espace vendeur : elles exigent d'être connecté.
 */
abstract class AdminController extends Controller
{
    public function __construct()
    {
        // Déconnexion automatique après 2 heures sans activité
        if (Auth::check() && time() - ($_SESSION['admin_vu'] ?? time()) > 7200) {
            Auth::logout();
            flash('Ta session a expiré. Reconnecte-toi.', 'erreur');
        }
        if (!Auth::check()) {
            redirect(admin_url(Auth::needsSetup() ? 'installation' : 'connexion'));
        }
        $_SESSION['admin_vu'] = time();
        // Les pages vendeur ne doivent pas être indexées ni mises en cache
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store');
    }

    protected function admin(string $vue, array $donnees = []): void
    {
        $this->view('admin/' . $vue, $donnees, 'admin');
    }
}
