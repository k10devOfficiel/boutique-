<?php $seuil = (int) setting('stock_alerte', '3'); ?>
<form class="filters-bar" method="get" action="<?= admin_url('produits') ?>">
  <?php if (!pretty_urls()): ?><input type="hidden" name="url" value="<?= e(ADMIN_PATH . '/produits') ?>"><?php endif; ?>
  <label class="search-input"><?= icon('search', 16) ?><input name="q" value="<?= e($q) ?>" placeholder="Nom du produit"></label>
  <select name="categorie" onchange="this.form.submit()">
    <option value="0">Toutes les catégories</option>
    <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>" <?= $categorie === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option><?php endforeach; ?>
  </select>
  <select name="etat" onchange="this.form.submit()">
    <option value="">Tous les états</option>
    <option value="faible" <?= $etat === 'faible' ? 'selected' : '' ?>>Stock faible</option>
    <option value="rupture" <?= $etat === 'rupture' ? 'selected' : '' ?>>En rupture</option>
    <option value="promo" <?= $etat === 'promo' ? 'selected' : '' ?>>En promotion</option>
    <option value="masques" <?= $etat === 'masques' ? 'selected' : '' ?>>Masqués</option>
  </select>
  <button class="btn btn-sm btn-ghost" type="submit">Filtrer</button>
  <a class="btn btn-sm" href="<?= admin_url('produits/nouveau') ?>"><?= icon('plus', 16) ?> Ajouter</a>
</form>

<section class="card card-flush">
  <?php if (!$produits): ?>
    <div class="empty"><?= icon('box', 36) ?><p>Aucun produit ne correspond.</p></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Produit</th><th>Catégorie</th><th class="right">Prix</th><th class="right">Stock</th><th class="right">Ventes</th><th>Visible</th><th>Vedette</th><th>Statut</th></tr></thead>
        <tbody>
          <?php foreach ($produits as $p): $stock = (int) $p['stock_total']; ?>
            <tr>
              <td><a class="prod-cell" href="<?= admin_url('produits/' . $p['id']) ?>"><img src="<?= e(photo($p['image'])) ?>" alt=""><span><strong><?= e($p['nom']) ?></strong><small class="muted"><?= nombre($p['vues']) ?> vues</small></span></a></td>
              <td><?= e($p['categorie']) ?></td>
              <td class="right"><strong><?= prix($p['prix_effectif'], 'F') ?></strong><?php if ($p['prix_promo'] !== null): ?><br><s class="muted small"><?= prix($p['prix'], 'F') ?></s><?php endif; ?></td>
              <td class="right"><span class="stock <?= $stock <= 0 ? 'out' : ($stock <= $seuil ? 'low' : 'ok') ?>"><?= $stock <= 0 ? 'Rupture' : $stock ?></span></td>
              <td class="right"><?= nombre($p['ventes']) ?></td>
              <td>
                <form method="post" action="<?= admin_url('produits/' . $p['id'] . '/basculer') ?>"><?= csrf_field() ?><input type="hidden" name="champ" value="actif">
                  <button class="switch <?= $p['actif'] ? 'is-on' : '' ?>" type="submit" aria-label="<?= $p['actif'] ? 'Masquer' : 'Afficher' ?> ce produit"><i></i></button></form>
              </td>
              <td>
                <form method="post" action="<?= admin_url('produits/' . $p['id'] . '/basculer') ?>"><?= csrf_field() ?><input type="hidden" name="champ" value="en_vedette">
                  <button class="star <?= $p['en_vedette'] ? 'is-on' : '' ?>" type="submit" aria-label="Mettre en vedette"><?= icon('star', 18) ?></button></form>
              </td>
              <td><a class="icon-btn wa" href="<?= admin_url('statuts', ['id' => $p['id']]) ?>" aria-label="Préparer le statut WhatsApp de <?= e($p['nom']) ?>" title="Statut WhatsApp"><?= icon_whatsapp(18) ?></a></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
