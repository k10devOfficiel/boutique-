<?php
$id = $produit['id'] ?? null;
$v = fn(string $champ, $defaut = '') => old($champ, $produit[$champ] ?? $defaut);
// Variantes : celles envoyées après une erreur, sinon celles de la base
$lignes = [];
if (old('v_taille', null) !== null) {
    foreach ((array) old('v_taille') as $i => $t) {
        $lignes[] = ['taille' => $t, 'couleur' => old('v_couleur')[$i] ?? '', 'stock' => old('v_stock')[$i] ?? 0];
    }
} else {
    $lignes = $variantes;
}
if (!$lignes) {
    $lignes = [['taille' => '', 'couleur' => '', 'stock' => '']];
}
$checked = fn(string $champ, int $defaut) => old('nom', null) !== null ? isset($_SESSION['_old'][$champ]) : (int) ($produit[$champ] ?? $defaut) === 1;
?>
<a class="back" href="<?= admin_url('produits') ?>"><?= icon('arrow-left', 16) ?> Produits</a>

<form class="product-form" method="post" action="<?= $id ? admin_url('produits/' . $id) : admin_url('produits/nouveau') ?>" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="grid-main">
    <div>
      <section class="card">
        <h2 class="card-title">Informations</h2>
        <label class="field"><span>Nom du produit</span><input name="nom" required maxlength="140" value="<?= e($v('nom')) ?>" placeholder="Ex. Robe pagne wax"></label>
        <label class="field"><span>Description</span><textarea name="description" rows="5" maxlength="3000" placeholder="Matière, coupe, conseils d'entretien..."><?= e($v('description')) ?></textarea></label>
        <div class="fields-3">
          <label class="field"><span>Catégorie</span>
            <select name="category_id" required>
              <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>" <?= (int) $v('category_id') === (int) $c['id'] ? 'selected' : '' ?>><?= e($c['nom']) ?></option><?php endforeach; ?>
            </select>
          </label>
          <label class="field"><span>Prix (FCFA)</span><input name="prix" required inputmode="numeric" pattern="[0-9]+" value="<?= e($v('prix')) ?>" placeholder="15000"></label>
          <label class="field"><span>Prix promo (facultatif)</span><input name="prix_promo" inputmode="numeric" pattern="[0-9]*" value="<?= e($v('prix_promo') ?? '') ?>" placeholder="12000"></label>
        </div>
      </section>

      <section class="card">
        <div class="card-head">
          <div><h2 class="card-title">Tailles, couleurs et stock</h2><p class="muted small">Une ligne par combinaison. Le client ne peut pas commander une ligne à 0.</p></div>
        </div>
        <div class="variants" data-variants>
          <div class="variant variant-head"><span>Taille</span><span>Couleur</span><span>Stock</span><span></span></div>
          <?php foreach ($lignes as $l): ?>
            <div class="variant" data-variant>
              <input name="v_taille[]" value="<?= e($l['taille']) ?>" placeholder="M" maxlength="30" aria-label="Taille">
              <input name="v_couleur[]" value="<?= e($l['couleur']) ?>" placeholder="Rouge" maxlength="40" list="couleurs" aria-label="Couleur">
              <input name="v_stock[]" type="number" min="0" value="<?= e((string) $l['stock']) ?>" placeholder="0" aria-label="Stock">
              <button class="icon-btn" type="button" data-variant-remove aria-label="Retirer cette ligne"><?= icon('x', 16) ?></button>
            </div>
          <?php endforeach; ?>
        </div>
        <datalist id="couleurs"><?php foreach (['Noir', 'Blanc', 'Rouge', 'Bleu', 'Bleu nuit', 'Vert', 'Jaune', 'Rose', 'Beige', 'Marron', 'Gris', 'Kaki', 'Bordeaux', 'Orange', 'Violet', 'Or', 'Argent', 'Multicolore'] as $c): ?><option value="<?= $c ?>"><?php endforeach; ?></datalist>
        <div class="variant-tools">
          <button class="btn btn-sm btn-ghost" type="button" data-variant-add><?= icon('plus', 15) ?> Ajouter une ligne</button>
          <details class="generator">
            <summary>Générer toutes les combinaisons</summary>
            <div class="gen-body">
              <label class="field"><span>Tailles (séparées par des virgules)</span><input data-gen-tailles placeholder="S, M, L, XL"></label>
              <label class="field"><span>Couleurs</span><input data-gen-couleurs placeholder="Rouge, Noir"></label>
              <label class="field"><span>Stock par ligne</span><input data-gen-stock type="number" min="0" value="5"></label>
              <button class="btn btn-sm" type="button" data-gen>Générer</button>
            </div>
          </details>
        </div>
      </section>
    </div>

    <div>
      <section class="card">
        <h2 class="card-title">Visibilité</h2>
        <label class="check"><input type="checkbox" name="actif" <?= $checked('actif', 1) ? 'checked' : '' ?>> Visible dans la boutique</label>
        <label class="check"><input type="checkbox" name="en_vedette" <?= $checked('en_vedette', 0) ? 'checked' : '' ?>> Mettre en vedette sur l'accueil</label>
        <?php if ($id): ?>
          <hr>
          <p class="muted small"><?= nombre($produit['vues']) ?> vues, <?= nombre($produit['ventes']) ?> vendus</p>
          <a class="link" href="<?= url('produit/' . $id . '/' . $produit['slug']) ?>" target="_blank" rel="noopener"><?= icon('eye', 15) ?> Voir dans la boutique</a>
        <?php endif; ?>
      </section>

      <section class="card">
        <h2 class="card-title">Photos</h2>
        <?php if ($images): ?>
          <div class="photo-grid">
            <?php foreach ($images as $i => $img): ?>
              <div class="photo <?= $i === 0 ? 'is-main' : '' ?>">
                <img src="<?= e(photo($img['fichier'])) ?>" alt="">
                <?php if ($i === 0): ?><span class="photo-tag">Principale</span><?php endif; ?>
                <div class="photo-actions">
                  <?php if ($i > 0): ?><button type="submit" form="main-<?= (int) $img['id'] ?>" title="Mettre en photo principale"><?= icon('star', 14) ?></button><?php endif; ?>
                  <button type="submit" form="del-<?= (int) $img['id'] ?>" title="Supprimer"><?= icon('trash', 14) ?></button>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <label class="dropzone" data-dropzone>
          <?= icon('plus', 22) ?>
          <span><strong>Ajouter des photos</strong><small>jpg, png ou webp, <?= UPLOAD_MAX_SIZE / 1024 / 1024 ?> Mo maximum</small></span>
          <input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple data-photo-input>
        </label>
        <div class="photo-preview" data-photo-preview></div>
      </section>

      <section class="card">
        <h2 class="card-title">Vitrine animée de l'accueil</h2>
        <p class="muted small">Ajoute une photo détourée (PNG ou WebP au fond transparent) pour que l'article passe dans la grande vitrine. Le fond prend la couleur choisie.</p>
        <?php if (!empty($produit['vitrine_image'])): ?>
          <div class="vitrine-apercu" style="background: <?= e($produit['vitrine_couleur'] ?: '#2A060B') ?>"><img src="<?= e(photo($produit['vitrine_image'])) ?>" alt=""></div>
          <label class="check"><input type="checkbox" name="vitrine_retirer" value="1"> Retirer de la vitrine</label>
        <?php endif; ?>
        <label class="field"><span>Photo détourée</span><input type="file" name="vitrine" accept="image/png,image/webp"></label>
        <label class="field"><span>Couleur du fond</span><input type="color" name="vitrine_couleur" value="<?= e($produit['vitrine_couleur'] ?? '#2A060B') ?>"></label>
      </section>

      <button class="btn btn-block btn-lg" type="submit"><?= $id ? 'Enregistrer les modifications' : 'Ajouter le produit' ?></button>
    </div>
  </div>
</form>

<?php foreach ($images as $img): ?>
  <form id="main-<?= (int) $img['id'] ?>" method="post" action="<?= admin_url('photos/' . $img['id'] . '/principale') ?>" hidden><?= csrf_field() ?></form>
  <form id="del-<?= (int) $img['id'] ?>" method="post" action="<?= admin_url('photos/' . $img['id'] . '/supprimer') ?>" data-confirm="Supprimer cette photo ?" hidden><?= csrf_field() ?></form>
<?php endforeach; ?>

<?php if ($id): ?>
  <form class="danger-zone" method="post" action="<?= admin_url('produits/' . $id . '/supprimer') ?>" data-confirm="Supprimer définitivement ce produit ? Les anciennes commandes restent enregistrées.">
    <?= csrf_field() ?>
    <div><strong>Supprimer ce produit</strong><p class="muted small">Pour le retirer temporairement, décoche plutôt « Visible dans la boutique ».</p></div>
    <button class="btn btn-sm btn-ghost btn-danger" type="submit"><?= icon('trash', 15) ?> Supprimer</button>
  </form>
<?php endif; ?>
