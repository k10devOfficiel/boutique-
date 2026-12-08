<?php use App\Models\Coupon; ?>
<div class="grid-main">
  <section class="card card-flush">
    <?php if (!$coupons): ?><div class="empty"><?= icon('percent', 36) ?><p>Aucun code promo pour l'instant.</p></div><?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Code</th><th>Remise</th><th>Minimum</th><th>Fin</th><th class="right">Utilisé</th><th>Actif</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($coupons as $c): $expire = $c['date_fin'] && $c['date_fin'] < date('Y-m-d'); ?>
            <tr>
              <td><span class="code"><?= e($c['code']) ?></span><?php if ($expire): ?> <small class="muted">expiré</small><?php endif; ?></td>
              <td><strong><?= e(Coupon::label($c)) ?></strong></td>
              <td><?= $c['minimum'] > 0 ? prix($c['minimum'], 'F') : '-' ?></td>
              <td><?= $c['date_fin'] ? date_fr($c['date_fin'], false) : 'Sans limite' ?></td>
              <td class="right"><?= (int) $c['utilisations'] ?><?= $c['max_utilisations'] ? ' / ' . (int) $c['max_utilisations'] : '' ?></td>
              <td><form method="post" action="<?= admin_url('codes-promo/' . $c['id'] . '/basculer') ?>"><?= csrf_field() ?><button class="switch <?= $c['actif'] ? 'is-on' : '' ?>" type="submit" aria-label="Activer ou désactiver"><i></i></button></form></td>
              <td><form method="post" action="<?= admin_url('codes-promo/' . $c['id'] . '/supprimer') ?>" data-confirm="Supprimer le code <?= e($c['code']) ?> ?"><?= csrf_field() ?><button class="icon-btn" type="submit" aria-label="Supprimer"><?= icon('trash', 16) ?></button></form></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </section>

  <form class="card" method="post" action="<?= admin_url('codes-promo') ?>">
    <?= csrf_field() ?>
    <h2 class="card-title">Nouveau code promo</h2>
    <label class="field"><span>Code</span><input name="code" required maxlength="40" value="<?= e(old('code')) ?>" placeholder="Ex. TABASKI" style="text-transform: uppercase"></label>
    <div class="fields-2">
      <label class="field"><span>Type</span><select name="type"><option value="pourcentage">Pourcentage (%)</option><option value="montant" <?= old('type') === 'montant' ? 'selected' : '' ?>>Montant (FCFA)</option></select></label>
      <label class="field"><span>Valeur</span><input name="valeur" type="number" min="1" required value="<?= e(old('valeur')) ?>" placeholder="10"></label>
    </div>
    <label class="field"><span>Achat minimum (FCFA)</span><input name="minimum" type="number" min="0" value="<?= e(old('minimum', '0')) ?>"></label>
    <div class="fields-2">
      <label class="field"><span>Date de fin</span><input name="date_fin" type="date" value="<?= e(old('date_fin')) ?>"></label>
      <label class="field"><span>Utilisations max</span><input name="max_utilisations" type="number" min="0" value="<?= e(old('max_utilisations')) ?>" placeholder="Illimité"></label>
    </div>
    <button class="btn btn-block" type="submit">Créer le code</button>
  </form>
</div>
