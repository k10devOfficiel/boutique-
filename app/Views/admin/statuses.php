<?php use App\Services\StatusImage; ?>
<section class="card status-intro">
  <p><strong>Ta sélection du jour est prête.</strong> Chaque jour, l'application choisit toute seule des articles en stock (promos d'abord, puis nouveautés) et prépare les images au format statut, avec le prix et le lien du site.</p>
  <p class="muted small">Sur ton téléphone, appuie sur « Partager » puis choisis WhatsApp et « Mon statut ». Sur ordinateur, télécharge l'image. Le texte se copie pour la légende.</p>
  <form method="get" action="<?= admin_url('statuts') ?>" class="status-pick">
    <?php if (!pretty_urls()): ?><input type="hidden" name="url" value="<?= e(ADMIN_PATH . '/statuts') ?>"><?php endif; ?>
    <select name="id" aria-label="Choisir un autre article">
      <option value="">Faire l'image d'un autre article</option>
      <?php foreach ($tous as $p): if (!$p['actif']) continue; ?><option value="<?= (int) $p['id'] ?>"><?= e($p['nom']) ?></option><?php endforeach; ?>
    </select>
    <button class="btn btn-sm btn-ghost" type="submit">Créer l'image</button>
  </form>
</section>

<?php if (!$gd): ?>
  <p class="flash flash-erreur"><?= icon('alert', 16) ?><span>L'extension GD de PHP (avec FreeType et WebP) est nécessaire pour créer les images. Dans WampServer : PHP, Extensions PHP, coche « gd ».</span></p>
<?php endif; ?>

<div class="status-grid">
  <?php foreach ($produits as $p): $img = url('statut/' . $p['id']) . '?v=' . substr(md5($p['nom'] . $p['prix'] . $p['prix_promo']), 0, 6); ?>
    <article class="status-card">
      <img src="<?= e($img) ?>" alt="Statut <?= e($p['nom']) ?>" loading="lazy" width="1080" height="1920">
      <div class="status-actions">
        <button class="btn btn-sm btn-wa" type="button" data-share="<?= e($img) ?>" data-text="<?= e(StatusImage::caption($p)) ?>" data-name="statut-<?= (int) $p['id'] ?>.jpg" data-wa="<?= e('https://wa.me/?text=' . rawurlencode(StatusImage::caption($p))) ?>"><?= icon('share', 15) ?> Partager</button>
        <a class="btn btn-sm btn-ghost" href="<?= e($img) ?>" download="statut-<?= (int) $p['id'] ?>.jpg"><?= icon('download', 15) ?></a>
        <button class="btn btn-sm btn-ghost" type="button" data-copy="<?= e(StatusImage::caption($p)) ?>" aria-label="Copier le texte"><?= icon('copy', 15) ?></button>
      </div>
    </article>
  <?php endforeach; ?>
</div>
