<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\Account;
use App\Models\Customer;

/** Clients inscrits, leurs commandes et ce qu'ils ont acheté. */
final class CustomerController extends AdminController
{
    public function index(): void
    {
        $q = mb_substr($this->input('q'), 0, 60);
        $id = $this->inputInt('id');
        $this->admin('customers', [
            'titre' => 'Clients',
            'clients' => Account::adminList($q),
            'stats' => Customer::stats(),
            'q' => $q,
            'choisi' => $id ? Account::find($id) : null,
            'selection' => $id ? Account::orders($id) : [],
            'nouveauCode' => $_SESSION['code_client'][$id] ?? null,
        ]);
        unset($_SESSION['code_client']);
    }

    /**
     * Mot de passe oublié : le client écrit sur WhatsApp, le vendeur génère un code
     * provisoire de 6 chiffres et le lui envoie. Le client le change dans « Mon compte ».
     */
    public function resetPassword(int $id): void
    {
        $this->requirePost();
        $client = Account::find($id);
        if (!$client) {
            redirect(admin_url('clients'));
        }
        $code = (string) random_int(100000, 999999);
        Account::setPassword($id, $code);
        $_SESSION['code_client'] = [$id => $code];
        flash('Nouveau mot de passe provisoire créé pour ' . $client['nom'] . '.');
        redirect(admin_url('clients', ['id' => $id]));
    }
}
