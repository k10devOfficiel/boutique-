<?php
use App\Core\View;
use App\Models\Product;

$base = $categorie ? 'categorie/' . $categorie['slug'] : 'boutique';
$actuels = array_filter([
    'q' => $filtres['q'], 'taille' => $filtres['taille'], 'couleur' => $filtres['couleur'],
    'prix_min' => $filtres['prix_min'] ?: '', 'prix_max' => $filtres['prix_max'] ?: '',
    'promo' => $filtres['promo'] ? 1 : '', 'dispo' => $filtres['dispo'] ? 1 : '', 'tri' => $tri !== 'nouveautes' ? $tri : '',
], fn($v) => $v !== '' && $v !== null);
$lien = fn(array $change = []) => url($base, array_filter(array_merge($actuels, $change), fn($v) => $v !== '' && $v !== null));
$nbFiltres = count(array_diff_key($actuels, ['tri' => 1, 'q' => 1]));
?>
<section class="page-head">
  <div class="container">
    <nav class="crumbs" aria-label="Fil d'Ariane"><a href="<?= url() ?>">Accueil</a><span>/</span><?php if ($categorie): ?><a href="<?= url('boutique') ?>">Boutique</a><span>/</span><span><?= e($categorie['nom']) ?></span><?php else: ?><span>Boutique</span><?php endif; ?></nav>
    <h1 data-split-title><?= $filtres['q'] !== '' ? 'Résultats pour « ' . e($filtres['q']) . ' »' : e($categorie['nom'] ?? ($filtres['promo'] ? 'Promotions' : 'Toute la boutique')) ?></h1>
    <?php if ($categorie && $categorie['description']): ?><p class="page-sub"><?= e($categorie['description']) ?></p><?php endif; ?>
  </div>
</section>

<div class="container catalog">
  <aside class="filters" data-filters>
    <form method="get" action="<?= url($base) ?>" data-filter-form>
      <?php if (!pretty_urls()): ?><input type="hidden" name="url" value="<?= e($base) ?>"><?php endif; ?>
      <?php if ($filtres['q'] !== ''): ?><input type="hidden" name="q" value="<?= e($filtres['q']) ?>"><?php endif; ?>
      <input type="hidden" name="tri" value="<?= e($tri) ?>">
      <div class="filters-head only-mobile">
        <strong>Filtres</strong>
        <button class="icon-btn" type="button" data-filters-close aria-label="Fermer les filtres"><?= icon('x', 22) ?></button>
      </div>

      <div class="filter-block">
        <h3>Catégories</h3>
        <a class="filter-link <?= !$categorie ? 'is-on' : '' ?>" href="<?= url('boutique', array_diff_key($actuels, [])) ?>">Toutes</a>
        <?php foreach ($categories as $c): ?>
          <a class="filter-link <?= ($categorie['id'] ?? 0) == $c['id'] ? 'is-on' : '' ?>" href="<?= url('categorie/' . $c['slug'], $actuels) ?>"><?= e($c['nom']) ?> <small><?= (int) $c['nb_produits'] ?></small></a>
        <?php endforeach; ?>
      </div>

      <?php if ($options['tailles']): ?>
      <div class="filter-block">
        <h3>Taille</h3>
        <div class="pills">
          <?php foreach ($options['tailles'] as $t): ?>
            <label class="pill"><input type="radio" name="taille" value="<?= e($t) ?>" <?= $filtres['taille'] === $t ? 'checked' : '' ?> data-auto><span><?= e($t) ?></span></label>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <div class="filter-block">
        <h3>Prix (FCFA)</h3>
        <div class="price-range">
          <input type="number" name="prix_min" min="0" step="500" placeholder="Min" value="<?= $filtres['prix_min'] ?: '' ?>" aria-label="Prix minimum">
          <span>à</span>
          <input type="number" name="prix_max" min="0" step="500" placeholder="Max" value="<?= $filtres['prix_max'] ?: '' ?>" aria-label="Prix maximum">
        </div>
      </div>

      <div class="filter-block">
        <label class="check"><input type="checkbox" name="promo" value="1" <?= $filtres['promo'] ? 'checked' : '' ?> data-auto> En promotion</label>
      </div>

      <div class="filter-actions">
        <button class="btn btn-block" type="submit">Appliquer</button>
        <?php if ($nbFiltres): ?><a class="btn btn-ghost btn-block" href="<?= url($base, $filtres['q'] !== '' ? ['q' => $filtres['q']] : []) ?>">Effacer les filtres</a><?php endif; ?>
      </div>
    </form>
  </aside>

  <div class="catalog-main">
    <div class="toolbar">
      <button class="btn btn-ghost btn-sm only-mobile" type="button" data-filters-open><?= icon('filter', 16) ?> Filtres<?= $nbFiltres ? ' (' . $nbFiltres . ')' : '' ?></button>
      <span class="toolbar-count"><?= nombre($resultat['total']) ?> article<?= $resultat['total'] > 1 ? 's' : '' ?></span>
      <form method="get" action="<?= url($base) ?>" class="sort">
        <?php if (!pretty_urls()): ?><input type="hidden" name="url" value="<?= e($base) ?>"><?php endif; ?>
        <?php foreach (array_diff_key($actuels, ['tri' => 1]) as $k => $v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
        <label for="tri">Trier</label>
        <select id="tri" name="tri" onchange="this.form.submit()">
          <?php foreach (Product::TRIS as $cle => $libelle): ?>
            <option value="<?= $cle ?>" <?= $tri === $cle ? 'selected' : '' ?>><?= e($libelle) ?></option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>

    <?php if ($nbFiltres): ?>
      <div class="active-filters">
        <?php foreach (['taille' => 'Taille', 'couleur' => 'Couleur', 'prix_min' => 'Dès', 'prix_max' => 'Jusqu\'à', 'promo' => 'Promo', 'dispo' => 'Disponible'] as $k => $l): if (isset($actuels[$k])): ?>
          <a class="chip-x" href="<?= e($lien([$k => ''])) ?>"><?= $l ?><?= in_array($k, ['promo', 'dispo']) ? '' : ' : ' . e(in_array($k, ['prix_min', 'prix_max']) ? prix($actuels[$k], 'F') : $actuels[$k]) ?> <?= icon('x', 14) ?></a>
        <?php endif; endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if (!$resultat['items']): ?>
      <div class="empty">
        <?= icon('search', 40) ?>
        <h2>Aucun article trouvé</h2>
        <p>Essaie d'enlever un filtre ou de chercher un autre mot.</p>
        <a class="btn" href="<?= url('boutique') ?>">Voir toute la boutique</a>
      </div>
    <?php else: ?>
      <div class="grid grid-3" data-reveal-grid><?php foreach ($resultat['items'] as $p) echo View::partial('product-card', ['p' => $p]); ?></div>
      <?= View::partial('pagination', ['page' => $resultat['page'], 'pages' => $resultat['pages'], 'lien' => fn($n) => $lien(['page' => $n > 1 ? $n : ''])]) ?>
    <?php endif; ?>
  </div>
</div>
