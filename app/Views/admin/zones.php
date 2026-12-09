<div class="grid-main">
  <section class="card card-flush">
    <header class="zones-head">
      <div>
        <h2 class="card-title">Tes zones</h2>
        <p class="muted small"><?= count(array_filter($zones, fn($z) => $z['actif'])) ?> actives sur <?= count($zones) ?>. Modifie une ligne puis clique sur Enregistrer.</p>
      </div>
    </header>
    <div class="zones-cols" aria-hidden="true"><span>Zone</span><span>Frais</span><span>Délai</span><span class="right">Cmd</span><span class="center">Active</span><span></span></div>
    <ul class="zones">
      <?php foreach ($zones as $z): $f = 'zone-' . (int) $z['id']; ?>
        <li class="zone <?= $z['actif'] ? '' : 'is-off' ?>">
          <form id="<?= $f ?>" method="post" action="<?= admin_url('livraison/' . $z['id']) ?>" data-dirty-form>
            <?= csrf_field() ?>
            <input type="hidden" name="ordre" value="<?= (int) $z['ordre'] ?>">
          </form>
          <label class="zone-name"><span class="zone-label">Zone</span><input form="<?= $f ?>" name="nom" value="<?= e($z['nom']) ?>" required maxlength="80"></label>
          <label class="zone-fee"><span class="zone-label">Frais</span><span class="unit"><input form="<?= $f ?>" name="frais" type="number" min="0" step="5" value="<?= (int) $z['frais'] ?>"><i>F</i></span></label>
          <label class="zone-delay"><span class="zone-label">Délai</span><input form="<?= $f ?>" name="delai" value="<?= e($z['delai'] ?? '') ?>" maxlength="60" placeholder="24 h"></label>
          <span class="zone-count right"><strong><?= (int) $z['nb_commandes'] ?></strong> <small>cmd</small></span>
          <form class="zone-switch" method="post" action="<?= admin_url('livraison/' . $z['id'] . '/basculer') ?>"><?= csrf_field() ?><button class="switch <?= $z['actif'] ? 'is-on' : '' ?>" type="submit" aria-label="<?= $z['actif'] ? 'Désactiver' : 'Activer' ?> <?= e($z['nom']) ?>"><i></i></button></form>
          <div class="zone-actions">
            <button form="<?= $f ?>" class="zone-save" type="submit" title="Enregistrer"><?= icon('check', 16) ?><span>Enregistrer</span></button>
            <form method="post" action="<?= admin_url('livraison/' . $z['id'] . '/supprimer') ?>" data-confirm="Supprimer la zone <?= e($z['nom']) ?> ?"><?= csrf_field() ?><button class="icon-btn" type="submit" aria-label="Supprimer <?= e($z['nom']) ?>"><?= icon('trash', 16) ?></button></form>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
  <div>
    <form class="card" method="post" action="<?= admin_url('livraison') ?>">
      <?= csrf_field() ?>
      <h2 class="card-title">Nouvelle zone</h2>
      <label class="field"><span>Nom</span><input name="nom" required maxlength="80" placeholder="Ex. Anyama"></label>
      <div class="fields-2">
        <label class="field"><span>Frais (FCFA)</span><input name="frais" type="number" min="0" step="5" value="1500"></label>
        <label class="field"><span>Délai</span><input name="delai" maxlength="60" placeholder="24 h"></label>
      </div>
      <input type="hidden" name="ordre" value="<?= count($zones) ?>">
      <button class="btn btn-block" type="submit">Ajouter</button>
    </form>
    <div class="card">
      <h2 class="card-title">Livraison offerte</h2>
      <p class="muted">Actuellement : <?= (int) setting('livraison_gratuite_des') > 0 ? 'dès ' . prix(setting('livraison_gratuite_des')) . ' d\'achat' : 'désactivée' ?>.</p>
      <a class="link" href="<?= admin_url('parametres') ?>">Modifier dans les paramètres <?= icon('arrow-right', 14) ?></a>
    </div>
  </div>
</div>
