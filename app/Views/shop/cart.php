<?php use App\Core\View; use App\Models\Coupon; ?>
<section class="page-head">
  <div class="container"><h1>Mon panier</h1></div>
</section>

<div class="container">
  <?php if (!$panier['lignes']): ?>
    <div class="empty">
      <?= icon('bag', 44) ?>
      <h2>Ton panier est vide</h2>
      <p>Parcours la boutique et ajoute les articles qui te plaisent.</p>
      <a class="btn" href="<?= url('boutique') ?>">Découvrir la boutique</a>
    </div>
    <?php if ($suggestions): ?>
      <section class="section">
        <div class="section-head"><h2>Les plus vendus</h2></div>
        <div class="grid"><?php foreach ($suggestions as $p) echo View::partial('product-card', ['p' => $p]); ?></div>
      </section>
    <?php endif; ?>
  <?php else: ?>
    <div class="cart">
      <div class="cart-lines">
        <?php if ($panier['seuil_gratuit'] > 0): $reste = $panier['seuil_gratuit'] - ($panier['sous_total'] - $panier['remise']); ?>
          <div class="free-ship">
            <?php if ($reste > 0): ?>
              <p>Plus que <strong><?= prix($reste) ?></strong> pour profiter de la livraison offerte.</p>
            <?php else: ?>
              <p><?= icon('check', 16) ?> <strong>Bravo, la livraison t'est offerte !</strong></p>
            <?php endif; ?>
            <div class="bar"><span style="width: <?= min(100, (int) round(($panier['sous_total'] - $panier['remise']) * 100 / $panier['seuil_gratuit'])) ?>%"></span></div>
          </div>
        <?php endif; ?>

        <?php foreach ($panier['lignes'] as $l): $lien = url('produit/' . $l['product_id'] . '/' . $l['slug']); ?>
          <div class="line">
            <a class="line-img" href="<?= $lien ?>"><img src="<?= e(photo($l['image'])) ?>" alt=""></a>
            <div class="line-info">
              <a class="line-name" href="<?= $lien ?>"><?= e($l['nom']) ?></a>
              <p class="line-opts">Taille <?= e($l['taille']) ?><?php if ($l['couleur'] !== ''): ?>, <i class="dot" style="background: <?= e(couleur_hex($l['couleur'])) ?>"></i><?= e($l['couleur']) ?><?php endif; ?></p>
              <p class="line-unit"><?= prix($l['prix_effectif'], 'F') ?><?php if ($l['prix_promo'] !== null): ?> <s><?= prix($l['prix'], 'F') ?></s><?php endif; ?></p>
              <div class="line-actions">
                <form method="post" action="<?= url('panier/modifier') ?>" class="qty-input qty-sm">
                  <?= csrf_field() ?><input type="hidden" name="variante_id" value="<?= (int) $l['id'] ?>">
                  <button type="submit" name="quantite" value="<?= $l['quantite'] - 1 ?>" aria-label="Moins">−</button>
                  <span><?= $l['quantite'] ?></span>
                  <button type="submit" name="quantite" value="<?= $l['quantite'] + 1 ?>" aria-label="Plus" <?= $l['quantite'] >= $l['stock'] ? 'disabled' : '' ?>>+</button>
                </form>
                <form method="post" action="<?= url('panier/retirer') ?>">
                  <?= csrf_field() ?><input type="hidden" name="variante_id" value="<?= (int) $l['id'] ?>">
                  <button class="link-btn" type="submit"><?= icon('trash', 15) ?> Retirer</button>
                </form>
              </div>
            </div>
            <strong class="line-total"><?= prix($l['total'], 'F') ?></strong>
          </div>
        <?php endforeach; ?>
        <a class="link-more" href="<?= url('boutique') ?>"><?= icon('arrow-left', 16) ?> Continuer mes achats</a>
      </div>

      <aside class="summary">
        <h2>Récapitulatif</h2>
        <div class="sum-row"><span>Sous-total (<?= $panier['nombre'] ?> article<?= $panier['nombre'] > 1 ? 's' : '' ?>)</span><span><?= prix($panier['sous_total']) ?></span></div>
        <?php if ($panier['fidelite']): ?>
          <div class="sum-row sum-discount"><span><?= icon('star', 15) ?> <?= e($panier['libelle_remise']) ?></span><span>-<?= prix($panier['remise']) ?></span></div>
        <?php elseif ($panier['coupon']): ?>
          <div class="sum-row sum-discount">
            <span><?= icon('tag', 15) ?> <?= e($panier['coupon']['code']) ?> (<?= e(Coupon::label($panier['coupon'])) ?>)
              <form method="post" action="<?= url('panier/code-promo/retirer') ?>" class="inline"><?= csrf_field() ?><button class="link-btn" type="submit">retirer</button></form>
            </span>
            <span>-<?= prix($panier['remise']) ?></span>
          </div>
        <?php else: ?>
          <?php if ($panier['erreur_coupon']): ?><p class="form-error"><?= e($panier['erreur_coupon']) ?></p><?php endif; ?>
          <form class="coupon" method="post" action="<?= url('panier/code-promo') ?>">
            <?= csrf_field() ?>
            <input name="code" placeholder="Code promo" aria-label="Code promo" maxlength="40" autocomplete="off" required>
            <button class="btn btn-sm btn-dark" type="submit">Appliquer</button>
          </form>
        <?php endif; ?>
        <div class="sum-row"><span>Livraison</span><span class="muted">calculée à l'étape suivante</span></div>
        <div class="sum-total"><span>Total</span><strong><?= prix($panier['sous_total'] - $panier['remise']) ?></strong></div>
        <?= View::partial('loyalty', ['info' => $panier['info_fidelite']]) ?>
        <a class="btn btn-lg btn-block" href="<?= url('commande') ?>">Passer la commande <?= icon('arrow-right', 18) ?></a>
        <p class="sum-note"><?= icon_whatsapp(16) ?> Ta commande sera envoyée sur WhatsApp. Paiement à la livraison.</p>
      </aside>
    </div>
  <?php endif; ?>
</div>
