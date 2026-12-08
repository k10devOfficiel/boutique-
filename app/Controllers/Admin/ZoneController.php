<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\DeliveryZone;

final class ZoneController extends AdminController
{
    public function index(): void
    {
        $this->admin('zones', ['titre' => 'Zones de livraison', 'zones' => DeliveryZone::all()]);
    }

    public function store(): void
    {
        $this->save(null);
    }

    public function update(int $id): void
    {
        $this->save($id);
    }

    private function save(?int $id): void
    {
        $this->requirePost();
        $nom = mb_substr($this->input('nom'), 0, 80);
        if ($nom === '') {
            flash('Le nom de la zone est obligatoire.', 'erreur');
            redirect(admin_url('livraison'));
        }
        DeliveryZone::save($id, [
            'nom' => $nom,
            'frais' => max(0, $this->inputInt('frais')),
            'delai' => mb_substr($this->input('delai'), 0, 60) ?: null,
            'ordre' => $this->inputInt('ordre'),
        ]);
        flash($id ? 'Zone mise à jour.' : 'Zone ajoutée.');
        redirect(admin_url('livraison'));
    }

    public function toggle(int $id): void
    {
        $this->requirePost();
        DeliveryZone::toggle($id);
        redirect(admin_url('livraison'));
    }

    public function destroy(int $id): void
    {
        $this->requirePost();
        DeliveryZone::delete($id);
        flash('Zone supprimée. Les anciennes commandes gardent le nom de la zone.');
        redirect(admin_url('livraison'));
    }
}
