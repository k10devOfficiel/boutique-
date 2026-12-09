<?php use App\Core\View; ?>
<?php
$reduction = fn(array $p) => $p['prix_promo'] !== null ? (int) round(($p['prix'] - $p['prix_promo']) * 100 / $p['prix']) : 0;
$promoMax = $promos ? max(array_map($reduction, $promos)) : 0;
$premier = $vitrine[0] ?? null;
$couleurDefaut = '#2A060B';
?>
<?php if ($premier): ?>
<section class="stage" data-stage style="--stage: <?= e($premier['vitrine_couleur'] ?: $couleurDefaut) ?>">
  <div class="container stage-in">
    <div class="stage-copy">
      <p class="stage-eyebrow">Livraison à Abidjan en 24 h</p>
      <h1 class="stage-title" data-split-title>Ton style, <em>livré chez toi.</em></h1>
      <p class="stage-sub">Tu choisis ta taille, tu valides, et ta commande part sur WhatsApp. Tu paies quand le livreur arrive.</p>
      <div class="stage-cta">
        <a class="btn btn-lg btn-on-stage" href="<?= url('produit/' . $premier['id'] . '/' . $premier['slug']) ?>" data-stage-link>Voir cet article</a>
        <a class="btn btn-lg btn-stage-ghost" href="<?= url('boutique') ?>">Toute la boutique</a>
      </div>
    </div>

    <div class="stage-visual" data-stage-visual>
      <?php foreach ($vitrine as $i => $p): $img = $p['vitrine_image'] ?: $p['image']; ?>
        <a class="stage-item <?= $p['vitrine_image'] ? '' : 'is-photo' ?> <?= $i === 0 ? 'is-on' : '' ?>" href="<?= url('produit/' . $p['id'] . '/' . $p['slug']) ?>"
           data-slide data-color="<?= e($p['vitrine_couleur'] ?: $couleurDefaut) ?>" data-name="<?= e($p['nom']) ?>" data-cat="<?= e($p['categorie']) ?>"
           data-price="<?= (int) $p['prix_effectif'] ?>" data-old="<?= $p['prix_promo'] !== null ? (int) $p['prix'] : '' ?>" data-off="<?= $reduction($p) ?>"
           tabindex="<?= $i === 0 ? '0' : '-1' ?>" aria-hidden="<?= $i === 0 ? 'false' : 'true' ?>">
          <img src="<?= e(photo($img)) ?>" alt="<?= e($p['nom']) ?>" width="900" height="900" <?= $i ? 'loading="lazy"' : 'fetchpriority="high"' ?>>
        </a>
      <?php endforeach; ?>
    </div>

    <aside class="stage-side" aria-live="polite">
      <p class="stage-cat" data-stage-cat><?= e($premier['categorie']) ?></p>
      <p class="stage-name" data-stage-name><?= e($premier['nom']) ?></p>
      <p class="stage-price"><strong data-stage-price><?= prix($premier['prix_effectif'], 'F') ?></strong>
        <s data-stage-old><?= $premier['prix_promo'] !== null ? prix($premier['prix'], 'F') : '' ?></s></p>
      <span class="stage-off" data-stage-off <?= $reduction($premier) ? '' : 'hidden' ?>>-<?= $reduction($premier) ?> %</span>
      <?php if (count($vitrine) > 1): ?>
        <div class="stage-nav">
          <button type="button" data-stage-prev aria-label="Article précédent"><?= icon('arrow-left', 18) ?></button>
          <span class="stage-count"><b data-stage-index>01</b> / <?= str_pad((string) count($vitrine), 2, '0', STR_PAD_LEFT) ?></span>
          <button type="button" data-stage-next aria-label="Article suivant"><?= icon('arrow-right', 18) ?></button>
        </div>
      <?php endif; ?>
    </aside>
  </div>
  <?php if (count($vitrine) > 1): ?><div class="stage-progress" aria-hidden="true"><span data-stage-bar></span></div><?php endif; ?>
</section>
<?php endif; ?>

<section class="section">
  <div class="container">
    <div class="section-head">
      <h2 data-split-title>Par catégorie</h2>
      <a class="link-more" href="<?= url('boutique') ?>">Tout voir</a>
    </div>
    <div class="cats" data-reveal-cats>
      <?php foreach ($categories as $c): if ((int) $c['nb_produits'] === 0) continue; ?>
        <a class="cat" href="<?= url('categorie/' . $c['slug']) ?>">
          <img src="<?= e(photo($c['image'])) ?>" alt="" loading="lazy">
          <span class="cat-label"><strong><?= e($c['nom']) ?></strong><small><?= (int) $c['nb_produits'] ?> article<?= $c['nb_produits'] > 1 ? 's' : '' ?></small></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($promos): ?>
<section class="section section-promo" data-flood>
  <div class="container promo-in">
    <div class="promo-text">
      <p class="eyebrow">Promos</p>
      <h2 data-split-title>Jusqu'à <?= $promoMax ?> % moins cher</h2>
      <p>Ces prix tiennent tant qu'il reste du stock.</p>
      <a class="btn btn-light" href="<?= url('boutique', ['promo' => 1, 'tri' => 'promo']) ?>">Voir les promos</a>
    </div>
    <div class="grid grid-4" data-reveal-grid><?php foreach ($promos as $p) echo View::partial('product-card', ['p' => $p]); ?></div>
  </div>
</section>
<?php endif; ?>

<section class="section">
  <div class="container">
    <div class="section-head">
      <h2 data-split-title>Arrivés récemment</h2>
      <a class="link-more" href="<?= url('boutique', ['tri' => 'nouveautes']) ?>">Tout voir</a>
    </div>
    <div class="grid" data-reveal-grid><?php foreach ($nouveautes as $p) echo View::partial('product-card', ['p' => $p]); ?></div>
  </div>
</section>

<?php if (count($look) === 3): $calques = ['haut', 'jean', 'baskets']; $total = array_sum(array_map(fn($p) => (int) $p['prix_effectif'], $look)); ?>
<section class="look" data-look>
  <div class="container look-in">
    <div class="look-copy">
      <p class="eyebrow">Le look du moment</p>
      <h2>Une tenue complète, pièce par pièce.</h2>
      <p class="look-hint" data-look-hint>Fais défiler : la tenue se défait, puis chaque pièce reprend sa place.</p>
      <ol class="look-list">
        <?php foreach ($look as $i => $p): ?>
          <li data-look-item="<?= $calques[$i] ?>">
            <a href="<?= url('produit/' . $p['id'] . '/' . $p['slug']) ?>">
              <span class="look-n"><?= $i + 1 ?></span>
              <span class="look-name"><?= e($p['nom']) ?></span>
              <span class="look-price"><?= prix($p['prix_effectif'], 'F') ?></span>
            </a>
          </li>
        <?php endforeach; ?>
      </ol>
      <div class="look-total"><span>Le look complet</span><strong data-look-total data-total="<?= $total ?>"><?= prix($total, 'F') ?></strong></div>
    </div>
    <div class="look-stage" data-look-stage>
      <div class="look-figure" data-look-figure>
        <?php $calque = fn(string $n) => e(base_path() . '/uploads/look/' . $n . '.png'); ?>
        <img src="<?= $calque('complet') ?>" alt="" data-layer="fantome" width="438" height="1010" decoding="async">
        <img src="<?= $calque('baskets') ?>" alt="" data-layer="baskets" width="438" height="1010" decoding="async">
        <img src="<?= $calque('jean') ?>" alt="" data-layer="jean" width="438" height="1010" decoding="async">
        <img src="<?= $calque('haut') ?>" alt="" data-layer="haut" width="438" height="1010" decoding="async">
        <img src="<?= $calque('complet') ?>" alt="Tenue : <?= e(implode(', ', array_map(fn($p) => $p['nom'], $look))) ?>" data-layer="photo" width="438" height="1010" decoding="async">
      </div>
      <?php foreach ($look as $i => $p): ?>
        <span class="look-tag" data-tag="<?= $calques[$i] ?>"><?= e($p['nom']) ?><b><?= prix($p['prix_effectif'], 'F') ?></b></span>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<section class="section how2" data-how>
  <div class="container how2-in">
    <div class="how2-head">
      <p class="eyebrow">Comment commander</p>
      <h2 data-split-title>Deux minutes, et c'est commandé.</h2>
      <p class="how2-sub">Pas de carte bancaire. Tu paies quand le livreur arrive, en espèces ou Mobile Money.</p>
    </div>
    <ol class="how2-steps">
      <li><b>01</b><div><strong>Choisis ton article</strong><p>La taille, la couleur, la quantité.</p></div></li>
      <li><b>02</b><div><strong>Connecte-toi avec ton numéro</strong><p>La commande suivante se remplit toute seule.</p></div></li>
      <li><b>03</b><div><strong>Envoie sur WhatsApp</strong><p>Le message est déjà écrit, tu n'as qu'à l'envoyer.</p></div></li>
      <li><b>04</b><div><strong>Reçois et paie</strong><p>Livraison en 24 h à Abidjan. Ton reçu arrive dans ton compte.</p></div></li>
      <span class="how2-line" aria-hidden="true"><span data-how-fill></span></span>
    </ol>
  </div>
</section>
