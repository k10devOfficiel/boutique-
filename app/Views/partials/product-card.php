<?php
/** Carte produit. Variable attendue : $p (ligne de Product). */
$epuise = (int) $p['stock_total'] <= 0;
$promo = $p['prix_promo'] !== null;
$remise = $promo ? (int) round(($p['prix'] - $p['prix_promo']) * 100 / $p['prix']) : 0;
$nouveau = strtotime($p['created_at']) > strtotime('-14 days');
$lien = url('produit/' . $p['id'] . '/' . $p['slug']);
?>
<article class="card <?= $epuise ? 'is-out' : '' ?>">
  <a class="card-media" href="<?= $lien ?>">
    <img src="<?= e(photo($p['image'])) ?>" alt="<?= e($p['nom']) ?>" loading="lazy" width="400" height="500">
    <?php if ($p['image2']): ?><img class="card-alt" src="<?= e(photo($p['image2'])) ?>" alt="" loading="lazy" width="400" height="500"><?php endif; ?>
    <span class="badges">
      <?php if ($epuise): ?><span class="badge badge-dark">Épuisé</span>
      <?php else: ?>
        <?php if ($promo): ?><span class="badge badge-red">-<?= $remise ?> %</span><?php endif; ?>
        <?php if ($nouveau): ?><span class="badge badge-light">Nouveau</span><?php endif; ?>
      <?php endif; ?>
    </span>
  </a>
  <div class="card-body">
    <span class="card-cat"><?= e($p['categorie']) ?></span>
    <a class="card-title" href="<?= $lien ?>"><?= e($p['nom']) ?></a>
    <div class="card-price">
      <strong><?= prix($p['prix_effectif'], 'F') ?></strong>
      <?php if ($promo): ?><s><?= prix($p['prix'], 'F') ?></s><?php endif; ?>
    </div>
    <?php if (!$epuise && $p['stock_total'] <= (int) setting('stock_alerte', '3')): ?>
      <span class="card-low">Plus que <?= (int) $p['stock_total'] ?> en stock</span>
    <?php endif; ?>
  </div>
</article>
