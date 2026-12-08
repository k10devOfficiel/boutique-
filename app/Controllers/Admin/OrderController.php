<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\Order;
use App\Models\Receipt;

/**
 * Commandes reçues (V4) et suivi des statuts.
 */
final class OrderController extends AdminController
{
    public function index(): void
    {
        $statut = $this->input('statut');
        $q = mb_substr($this->input('q'), 0, 60);
        $periode = in_array($this->input('periode'), ['jour', 'semaine', 'mois'], true) ? $this->input('periode') : '';
        $this->admin('orders/index', [
            'titre' => 'Commandes',
            'resultat' => Order::search($statut, $q, $periode, max(1, $this->inputInt('page', 1))),
            'compteurs' => Order::countByStatus(),
            'statut' => $statut,
            'q' => $q,
            'periode' => $periode,
        ]);
    }

    public function show(int $id): void
    {
        $commande = Order::find($id);
        if (!$commande) {
            flash('Commande introuvable.', 'erreur');
            redirect(admin_url('commandes'));
        }
        $this->admin('orders/show', [
            'titre' => 'Commande ' . $commande['reference'],
            'commande' => $commande,
            'items' => Order::items($id),
            'historique' => Order::history($id),
            'autres' => \App\Core\Database::value('SELECT COUNT(*) FROM orders WHERE customer_id = ? AND id <> ?', [$commande['customer_id'], $id]),
        ]);
    }

    public function status(int $id): void
    {
        $this->requirePost();
        $statut = $this->input('statut');
        $erreur = Order::changeStatus($id, $statut, $this->input('mode_paiement'));
        flash($erreur ?: 'Commande passée à « ' . statut_label($statut) . ' ».' . ($statut === 'annulee' ? ' Le stock a été remis.' : ''), $erreur ? 'erreur' : 'succes');
        redirect(admin_url('commandes/' . $id));
    }

    /** Bon de commande ou reçu de paiement, selon le statut. */
    public function print(int $id): void
    {
        $commande = Order::find($id);
        if (!$commande) {
            redirect(admin_url('commandes'));
        }
        $this->view('receipt', [
            'commande' => $commande,
            'items' => Order::items($id),
            'recu' => Receipt::build($commande),
            'retour' => admin_url('commandes/' . $id),
        ], 'print');
    }
}
