<div class="grid-main">
  <section class="card card-flush">
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Catégorie</th><th>Description</th><th class="right">Produits</th><th>Ordre</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($categories as $c): ?>
            <tr>
              <td colspan="5">
                <form class="inline-edit" method="post" action="<?= admin_url('categories/' . $c['id']) ?>">
                  <?= csrf_field() ?>
                  <input name="nom" value="<?= e($c['nom']) ?>" required maxlength="80" aria-label="Nom">
                  <input name="description" value="<?= e($c['description'] ?? '') ?>" maxlength="255" placeholder="Description" aria-label="Description">
                  <span class="count-cell"><?= (int) $c['nb_produits'] ?></span>
                  <input name="ordre" type="number" value="<?= (int) $c['ordre'] ?>" class="small-input" aria-label="Ordre d'affichage">
                  <button class="btn btn-sm btn-ghost" type="submit">Enregistrer</button>
                  <button class="icon-btn" type="submit" form="del-cat-<?= (int) $c['id'] ?>" aria-label="Supprimer"><?= icon('trash', 16) ?></button>
                </form>
                <form id="del-cat-<?= (int) $c['id'] ?>" method="post" action="<?= admin_url('categories/' . $c['id'] . '/supprimer') ?>" data-confirm="Supprimer la catégorie <?= e($c['nom']) ?> ?" hidden><?= csrf_field() ?></form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
  <form class="card" method="post" action="<?= admin_url('categories') ?>">
    <?= csrf_field() ?>
    <h2 class="card-title">Nouvelle catégorie</h2>
    <label class="field"><span>Nom</span><input name="nom" required maxlength="80" placeholder="Ex. Pagnes"></label>
    <label class="field"><span>Description</span><input name="description" maxlength="255"></label>
    <label class="field"><span>Ordre d'affichage</span><input name="ordre" type="number" value="<?= count($categories) + 1 ?>"></label>
    <button class="btn btn-block" type="submit">Ajouter</button>
  </form>
</div>
