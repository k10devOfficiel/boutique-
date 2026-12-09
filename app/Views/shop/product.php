<?php
use App\Core\View;

$epuise = (int) $produit['stock_total'] <= 0;
$promo = $produit['prix_promo'] !== null;
$stocks = [];
foreach ($variantes as $v) {
    $stocks[$v['taille'] . '|' . $v['couleur']] = (int) $v['stock'];
}
$couleurParDefaut = '';
foreach ($couleurs as $c => $s) {
    if ($s > 0) { $couleurParDefaut = $c; break; }
}
$question = 'Bonjour, j\'ai une question sur l\'article « ' . $produit['nom'] . ' » (' . prix($produit['prix_effectif']) . ').';
?>
<div class="container">
  <nav class="crumbs" aria-label="Fil d'Ariane">
    <a href="<?= url() ?>">Accueil</a><span>/</span>
    <a href="<?= url('categorie/' . $produit['categorie_slug']) ?>"><?= e($produit['categorie']) ?></a><span>/</span>
    <span><?= e($produit['nom']) ?></span>
  </nav>

  <div class="product">
    <div class="gallery" data-gallery>
      <div class="gallery-main">
        <div class="gallery-track" data-track>
          <?php foreach ($images ?: [['fichier' => null]] as $img): ?>
            <img src="<?= e(photo($img['fichier'])) ?>" alt="<?= e($produit['nom']) ?>" width="800" height="1000">
          <?php endforeach; ?>
        </div>
        <?php if ($epuise): ?><span class="badge badge-dark badge-lg">Épuisé</span><?php elseif ($promo): ?><span class="badge badge-red badge-lg">-<?= (int) round(($produit['prix'] - $produit['prix_promo']) * 100 / $produit['prix']) ?> %</span><?php endif; ?>
      </div>
      <?php if (count($images) > 1): ?>
        <div class="thumbs">
          <?php foreach ($images as $i => $img): ?>
            <button type="button" class="thumb <?= $i === 0 ? 'is-on' : '' ?>" data-thumb="<?= $i ?>" aria-label="Photo <?= $i + 1 ?>"><img src="<?= e(photo($img['fichier'])) ?>" alt=""></button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <div class="product-info">
      <a class="product-cat" href="<?= url('categorie/' . $produit['categorie_slug']) ?>"><?= e($produit['categorie']) ?></a>
      <h1 data-split-title><?= e($produit['nom']) ?></h1>
      <div class="product-price">
        <strong><?= prix($produit['prix_effectif']) ?></strong>
        <?php if ($promo): ?><s><?= prix($produit['prix']) ?></s><span class="save">Tu économises <?= prix($produit['prix'] - $produit['prix_promo']) ?></span><?php endif; ?>
      </div>
      <?php if ((int) $produit['ventes'] > 0): ?><p class="social-proof"><?= nombre($produit['ventes']) ?> vendu<?= $produit['ventes'] > 1 ? 's' : '' ?> récemment</p><?php endif; ?>

      <form class="buy" method="post" action="<?= url('panier/ajouter') ?>" data-buy data-stocks='<?= e(json_encode($stocks, JSON_UNESCAPED_UNICODE)) ?>'>
        <?= csrf_field() ?>
        <input type="hidden" name="produit_id" value="<?= (int) $produit['id'] ?>">

        <?php if ($couleurs): ?>
          <fieldset class="opt">
            <legend>Couleur : <span data-color-label><?= e($couleurParDefaut ?: array_key_first($couleurs)) ?></span></legend>
            <div class="swatches swatches-lg">
              <?php foreach ($couleurs as $c => $stock): ?>
                <label class="swatch <?= $stock <= 0 ? 'is-out' : '' ?>" title="<?= e($c) ?><?= $stock <= 0 ? ' (épuisé)' : '' ?>">
                  <input type="radio" name="couleur" value="<?= e($c) ?>" <?= $c === ($couleurParDefaut ?: array_key_first($couleurs)) ? 'checked' : '' ?> <?= $epuise ? 'disabled' : '' ?>>
                  <span style="background: <?= e(couleur_hex($c)) ?>"></span>
                </label>
              <?php endforeach; ?>
            </div>
          </fieldset>
        <?php else: ?>
          <input type="hidden" name="couleur" value="">
        <?php endif; ?>

        <fieldset class="opt">
          <legend>Taille <span class="opt-hint" data-size-label>: choisis ta taille</span></legend>
          <div class="sizes">
            <?php foreach ($tailles as $t => $stock): ?>
              <label class="size"><input type="radio" name="taille" value="<?= e($t) ?>" <?= $epuise ? 'disabled' : '' ?> required><span><?= e($t) ?></span></label>
            <?php endforeach; ?>
          </div>
        </fieldset>

        <p class="stock-info" data-stock-info aria-live="polite"></p>

        <?php if ($epuise): ?>
          <button class="btn btn-lg btn-block" type="button" disabled>Article épuisé</button>
        <?php else: ?>
          <div class="buy-row">
            <div class="qty-input">
              <button type="button" data-qty="-1" aria-label="Moins">−</button>
              <input type="number" name="quantite" value="1" min="1" max="20" aria-label="Quantité" data-qty-input>
              <button type="button" data-qty="1" aria-label="Plus">+</button>
            </div>
            <button class="btn btn-lg btn-grow" type="submit" data-add disabled>Ajouter au panier</button>
          </div>
        <?php endif; ?>
      </form>

      <?php $epuisees = array_filter($variantes, fn($v) => $v['stock'] <= 0); ?>
      <?php if ($epuisees): ?>
        <details class="notify" <?= $epuise ? 'open' : '' ?>>
          <summary>Ta taille est épuisée ? Préviens-moi à son retour</summary>
          <form method="post" action="<?= url('alerte-stock') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="produit_id" value="<?= (int) $produit['id'] ?>">
            <select name="variante_id" required aria-label="Taille épuisée">
              <?php foreach ($epuisees as $v): ?><option value="<?= (int) $v['id'] ?>">Taille <?= e($v['taille']) ?><?= $v['couleur'] !== '' ? ', ' . e(mb_strtolower($v['couleur'], 'UTF-8')) : '' ?></option><?php endforeach; ?>
            </select>
            <button class="btn btn-dark" type="submit">Me prévenir</button>
          </form>
          <p>Tu reçois un message WhatsApp dès qu'elle revient.</p>
        </details>
      <?php endif; ?>

      <ul class="perks">
        <li>Livraison en 24 h à Abidjan<?= (int) setting('livraison_gratuite_des') > 0 ? ', offerte dès ' . prix(setting('livraison_gratuite_des')) : '' ?></li>
        <li>Paiement à la livraison</li>
        <li>Échange sous 48 h si la taille ne convient pas</li>
      </ul>

      <details class="acc" open>
        <summary>Description</summary>
        <div><?= nl2br(e($produit['description'] ?: 'Pas de description pour cet article.')) ?></div>
      </details>
      <details class="acc">
        <summary>Livraison et paiement</summary>
        <div>Tu reçois ta commande en 24 à 48 h selon ta zone. Tu paies à la livraison, en espèces ou par Mobile Money. <a href="<?= url('livraison') ?>">Voir les frais par zone</a>.</div>
      </details>
      <a class="ask" href="<?= e(whatsapp_link(setting('whatsapp'), $question)) ?>" target="_blank" rel="noopener"><?= icon_whatsapp(18) ?> Une question sur cet article ? Écris-nous</a>
      <?php if (\App\Services\StatusImage::available()): ?>
        <button class="ask ask-share" type="button" data-share-img="<?= e(absolute_url(url('statut/' . $produit['id']))) ?>" data-name="<?= e(slugify($produit['nom'])) ?>.jpg" data-text="<?= e(\App\Services\StatusImage::caption($produit)) ?>" data-wa="<?= e('https://wa.me/?text=' . rawurlencode(\App\Services\StatusImage::caption($produit))) ?>"><?= icon('share', 18) ?> Partager sur WhatsApp</button>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($similaires): ?>
    <section class="section">
      <div class="section-head"><h2>Tu aimeras aussi</h2></div>
      <div class="grid" data-reveal-grid><?php foreach ($similaires as $p) echo View::partial('product-card', ['p' => $p]); ?></div>
    </section>
  <?php endif; ?>
</div>
