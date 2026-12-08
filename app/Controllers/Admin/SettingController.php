<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\Setting;

final class SettingController extends AdminController
{
    public function index(): void
    {
        $this->admin('settings', ['titre' => 'Paramètres', 's' => Setting::all()]);
    }

    public function update(): void
    {
        $this->requirePost();
        $valeurs = [];
        foreach (array_keys(Setting::DEFAUTS) as $cle) {
            if (isset($_POST[$cle])) {
                $valeurs[$cle] = mb_substr(trim((string) $_POST[$cle]), 0, 500);
            }
        }
        $valeurs['whatsapp'] = preg_replace('/\D/', '', $valeurs['whatsapp'] ?? '');
        if (strlen($valeurs['whatsapp']) < 10) {
            flash('Le numéro WhatsApp doit être au format international, ex. 2250700000000.', 'erreur');
            redirect(admin_url('parametres'));
        }
        foreach (['facebook', 'instagram', 'tiktok'] as $reseau) {
            if (($valeurs[$reseau] ?? '') !== '' && !preg_match('#^https?://#', $valeurs[$reseau])) {
                $valeurs[$reseau] = '';
            }
        }
        $valeurs['livraison_gratuite_des'] = (string) max(0, (int) ($valeurs['livraison_gratuite_des'] ?? 0));
        $valeurs['stock_alerte'] = (string) max(0, (int) ($valeurs['stock_alerte'] ?? 3));
        Setting::save($valeurs);
        flash('Paramètres enregistrés.');
        redirect(admin_url('parametres'));
    }
}
