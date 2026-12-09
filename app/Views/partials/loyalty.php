<?php
/** Carte de fidélité : $info vient de Account::fidelite(). */
if (!$info || !$info['actif']) {
    return;
}
$reste = $info['cible'] - $info['tampons'];
?>
<div class="loyalty <?= $info['disponible'] ? 'is-ready' : '' ?>">
  <div class="loyalty-stamps" aria-hidden="true">
    <?php for ($i = 1; $i <= $info['cible']; $i++): ?><span class="<?= $i <= $info['tampons'] ? 'is-on' : '' ?>"></span><?php endfor; ?>
    <span class="gift"><?= icon('star', 14) ?></span>
  </div>
  <p><?= $info['disponible']
      ? '<strong>Cadeau fidélité :</strong> -' . (int) $info['remise'] . ' % sur cette commande, appliqué automatiquement.'
      : '<strong>Fidélité :</strong> encore ' . $reste . ' commande' . ($reste > 1 ? 's' : '') . ' livrée' . ($reste > 1 ? 's' : '') . ' et la suivante est à -' . (int) $info['remise'] . ' %.' ?></p>
</div>
