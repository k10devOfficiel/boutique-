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
        ]);
    }
}
