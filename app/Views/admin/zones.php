<div class="grid-main">
  <section class="card card-flush">
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Zone</th><th>Frais (FCFA)</th><th>Délai</th><th>Ordre</th><th class="right">Commandes</th><th>Active</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($zones as $z): ?>
            <tr>
              <td colspan="4">
                <form class="inline-edit" method="post" action="<?= admin_url('livraison/' . $z['id']) ?>">
                  <?= csrf_field() ?>
                  <input name="nom" value="<?= e($z['nom']) ?>" required maxlength="80" aria-label="Nom">
                  <input name="frais" type="number" min="0" step="100" value="<?= (int) $z['frais'] ?>" class="small-input" aria-label="Frais">
                  <input name="delai" value="<?= e($z['delai'] ?? '') ?>" maxlength="60" placeholder="24 h" class="small-input" aria-label="Délai">
                  <input name="ordre" type="number" value="<?= (int) $z['ordre'] ?>" class="small-input" aria-label="Ordre">
                  <button class="btn btn-sm btn-ghost" type="submit">OK</button>
                </form>
              </td>
              <td class="right"><?= (int) $z['nb_commandes'] ?></td>
              <td><form method="post" action="<?= admin_url('livraison/' . $z['id'] . '/basculer') ?>"><?= csrf_field() ?><button class="switch <?= $z['actif'] ? 'is-on' : '' ?>" type="submit" aria-label="Activer ou désactiver"><i></i></button></form></td>
              <td><form method="post" action="<?= admin_url('livraison/' . $z['id'] . '/supprimer') ?>" data-confirm="Supprimer la zone <?= e($z['nom']) ?> ?"><?= csrf_field() ?><button class="icon-btn" type="submit" aria-label="Supprimer"><?= icon('trash', 16) ?></button></form></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
  <div>
    <form class="card" method="post" action="<?= admin_url('livraison') ?>">
      <?= csrf_field() ?>
      <h2 class="card-title">Nouvelle zone</h2>
      <label class="field"><span>Nom</span><input name="nom" required maxlength="80" placeholder="Ex. Anyama"></label>
      <div class="fields-2">
        <label class="field"><span>Frais (FCFA)</span><input name="frais" type="number" min="0" step="100" value="1500"></label>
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
