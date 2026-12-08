<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Models\Coupon;

final class CouponController extends AdminController
{
    public function index(): void
    {
        $this->admin('coupons', ['titre' => 'Codes promo', 'coupons' => Coupon::all()]);
        clear_old();
    }

    public function store(): void
    {
        $this->requirePost();
        $code = strtoupper(preg_replace('/[^A-Za-z0-9_-]/', '', $this->input('code')));
        $type = $this->input('type') === 'montant' ? 'montant' : 'pourcentage';
        $valeur = $this->inputInt('valeur');
        $dateFin = $this->input('date_fin');

        $erreur = match (true) {
            strlen($code) < 3 => 'Le code doit faire au moins 3 caractères (lettres et chiffres).',
            Coupon::findByCode($code) !== null => 'Ce code existe déjà.',
            $valeur <= 0 => 'Indique la valeur de la remise.',
            $type === 'pourcentage' && $valeur > 90 => 'Une remise en pourcentage ne peut pas dépasser 90 %.',
            $dateFin !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFin) => 'Date de fin invalide.',
            default => '',
        };
        if ($erreur) {
            flash($erreur, 'erreur');
            keep_old($_POST);
            redirect(admin_url('codes-promo'));
        }
        Coupon::save(null, [
            'code' => $code,
            'type' => $type,
            'valeur' => $valeur,
            'minimum' => max(0, $this->inputInt('minimum')),
            'date_fin' => $dateFin ?: null,
            'max_utilisations' => $this->inputInt('max_utilisations') > 0 ? $this->inputInt('max_utilisations') : null,
            'actif' => 1,
        ]);
        flash('Code ' . $code . ' créé. Partage-le à tes clients !');
        redirect(admin_url('codes-promo'));
    }

    public function toggle(int $id): void
    {
        $this->requirePost();
        Coupon::toggle($id);
        redirect(admin_url('codes-promo'));
    }

    public function destroy(int $id): void
    {
        $this->requirePost();
        Coupon::delete($id);
        flash('Code promo supprimé.');
        redirect(admin_url('codes-promo'));
    }
}
