<?php use App\Core\View; ?>
<?php
$mosaique = $vedettes ?: $nouveautes;
// Les articles en promotion d'abord : ils attirent l'œil dans la bannière
usort($mosaique, fn($a, $b) => ($b['prix_promo'] !== null) <=> ($a['prix_promo'] !== null));
$mosaique = array_slice($mosaique, 0, 3);
$promoMax = $promos ? max(array_map(fn($p) => (int) round(($p['prix'] - $p['prix_promo']) * 100 / $p['prix']), $promos)) : 0;
?>
<section class="hero">
  <div class="container hero-in">
    <div class="hero-text">
      <h1>La mode qui te ressemble, <em>livrée chez toi.</em></h1>
      <p class="hero-sub">Choisis tes articles, ta taille et ta couleur : ta commande part directement sur WhatsApp. Tu paies à la livraison.</p>
      <div class="hero-cta">
        <a class="btn btn-lg" href="<?= url('boutique') ?>">Découvrir la boutique <?= icon('arrow-right', 18) ?></a>
        <?php if ($promoMax > 0): ?><a class="btn btn-lg btn-ghost" href="<?= url('boutique', ['promo' => 1, 'tri' => 'promo']) ?>">Promos jusqu'à -<?= $promoMax ?> %</a><?php endif; ?>
      </div>
      <div class="hero-stats">
        <div><strong><?= nombre($chiffres['articles']) ?></strong><span>articles en ligne</span></div>
        <div><strong>24 h</strong><span>livraison à Abidjan</span></div>
        <div><strong><?= nombre($chiffres['zones']) ?></strong><span>zones desservies</span></div>
      </div>
    </div>

    <div class="mosaic">
      <?php foreach ($mosaique as $i => $p): $promoP = $p['prix_promo'] !== null; ?>
        <a class="mosaic-card" href="<?= url('produit/' . $p['id'] . '/' . $p['slug']) ?>">
          <img src="<?= e(photo($p['image'])) ?>" alt="<?= e($p['nom']) ?>" width="800" height="1000" <?= $i ? 'loading="lazy"' : 'fetchpriority="high"' ?>>
          <?php if ($i === 0 && $promoP): ?><span class="mosaic-sticker"><span>-<?= (int) round(($p['prix'] - $p['prix_promo']) * 100 / $p['prix']) ?>%<small>PROMO</small></span></span><?php endif; ?>
          <span class="mosaic-chip"><span><?= e($p['nom']) ?></span><strong><?= prix($p['prix_effectif'], 'F') ?></strong></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<section class="section">
  <div class="container">
    <div class="section-head">
      <h2>Nos catégories</h2>
      <a class="link-more" href="<?= url('boutique') ?>">Tout voir <?= icon('arrow-right', 16) ?></a>
    </div>
    <div class="cats">
      <?php foreach ($categories as $c): ?>
        <a class="cat" href="<?= url('categorie/' . $c['slug']) ?>">
          <img src="<?= e(photo($c['image'])) ?>" alt="" loading="lazy">
          <span class="cat-label"><strong><?= e($c['nom']) ?></strong><small><?= (int) $c['nb_produits'] ?> article<?= $c['nb_produits'] > 1 ? 's' : '' ?></small></span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php if ($promos): ?>
<section class="section section-promo">
  <div class="container promo-in">
    <div class="promo-text">
      <p class="eyebrow">Offres du moment</p>
      <h2>Jusqu'à <?= max(array_map(fn($p) => (int) round(($p['prix'] - $p['prix_promo']) * 100 / $p['prix']), $promos)) ?> % de réduction</h2>
      <p>Des prix doux sur une sélection d'articles, dans la limite des stocks.</p>
      <a class="btn btn-light" href="<?= url('boutique', ['promo' => 1, 'tri' => 'promo']) ?>">Voir toutes les promos <?= icon('arrow-right', 18) ?></a>
    </div>
    <div class="grid grid-4"><?php foreach ($promos as $p) echo View::partial('product-card', ['p' => $p]); ?></div>
  </div>
</section>
<?php endif; ?>

<section class="section">
  <div class="container">
    <div class="section-head">
      <h2>Nouveautés</h2>
      <a class="link-more" href="<?= url('boutique', ['tri' => 'nouveautes']) ?>">Tout voir <?= icon('arrow-right', 16) ?></a>
    </div>
    <div class="grid"><?php foreach ($nouveautes as $p) echo View::partial('product-card', ['p' => $p]); ?></div>
  </div>
</section>

<section class="section how">
  <div class="container">
    <h2 class="center">Commander, c'est simple</h2>
    <ol class="steps">
      <li><span>1</span><strong>Choisis</strong><p>Tes articles, ta taille et ta couleur.</p></li>
      <li><span>2</span><strong>Connecte-toi</strong><p>Ton compte garde tes infos et tes commandes.</p></li>
      <li><span>3</span><strong>Envoie sur WhatsApp</strong><p>Ta commande est déjà écrite : il ne reste qu'à l'envoyer.</p></li>
      <li><span>4</span><strong>Reçois et paie</strong><p>À la livraison. Ton reçu t'attend dans ton compte.</p></li>
    </ol>
  </div>
</section>

