<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Stats;
use App\Models\StockAlert;

/**
 * Tableau de bord : chiffre d'affaires, commandes, panier moyen et classements.
 */
final class DashboardController extends AdminController
{
    public function index(): void
    {
        $periode = array_key_exists($this->input('periode'), Stats::PERIODES) ? $this->input('periode') : '30j';
        $r = Stats::range($periode);
        $kpis = Stats::kpis($r['debut'], $r['fin']);
        $avant = Stats::kpis($r['debutPrec'], $r['finPrec']);

        $this->admin('dashboard', [
            'titre' => 'Tableau de bord',
            'periode' => $periode,
            'kpis' => $kpis,
            'variations' => [
                'ca' => Stats::variation($kpis['ca'], $avant['ca']),
                'ventes' => Stats::variation($kpis['ventes'], $avant['ventes']),
                'panier_moyen' => Stats::variation($kpis['panier_moyen'], $avant['panier_moyen']),
                'articles' => Stats::variation($kpis['articles'], $avant['articles']),
            ],
            'rapide' => Stats::quick(),
            'serie' => Stats::series($periode),
            'top' => Stats::topProducts($r['debut'], $r['fin'], 5),
            'categories' => Stats::byCategory($r['debut'], $r['fin']),
            'zones' => Stats::byZone($r['debut'], $r['fin']),
            'statuts' => Stats::statusCounts($r['debut'], $r['fin']),
            'heures' => Stats::byHour($r['debut'], $r['fin']),
            'recentes' => Stats::recentOrders(6),
            'alertes' => Product::lowStock(6),
            'enAttente' => Order::countByStatus()['nouvelle'],
            'clients' => Customer::stats(),
            'retours' => StockAlert::ready(8),
            'attentes' => StockAlert::waiting(),
            'bilan' => Stats::dailyReport(),
        ]);
    }

    /** Le vendeur a prévenu le client (le message WhatsApp s'ouvre au même clic). */
    public function alertNotified(int $id): void
    {
        $this->requirePost();
        StockAlert::markNotified($id);
        redirect(admin_url() . '#a-faire');
    }
}
