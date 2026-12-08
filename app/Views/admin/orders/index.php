<?php
use App\Core\View;

$params = array_filter(['statut' => $statut, 'q' => $q, 'periode' => $periode]);
?>
<nav class="tabs tabs-scroll">
  <a href="<?= admin_url('commandes', array_diff_key($params, ['statut' => 1])) ?>" class="<?= $statut === '' ? 'is-on' : '' ?>">Toutes <b><?= array_sum($compteurs) ?></b></a>
  <?php foreach (statuts() as $cle => $libelle): ?>
    <a href="<?= admin_url('commandes', ['statut' => $cle] + $params) ?>" class="<?= $statut === $cle ? 'is-on' : '' ?>"><?= $libelle ?> <b><?= $compteurs[$cle] ?></b></a>
  <?php endforeach; ?>
</nav>

<form class="filters-bar" method="get" action="<?= admin_url('commandes') ?>">
  <?php if (!pretty_urls()): ?><input type="hidden" name="url" value="<?= e(ADMIN_PATH . '/commandes') ?>"><?php endif; ?>
  <?php if ($statut !== ''): ?><input type="hidden" name="statut" value="<?= e($statut) ?>"><?php endif; ?>
  <label class="search-input"><?= icon('search', 16) ?><input name="q" value="<?= e($q) ?>" placeholder="Référence, nom ou téléphone"></label>
  <select name="periode" onchange="this.form.submit()">
    <option value="">Toutes les dates</option>
    <option value="jour" <?= $periode === 'jour' ? 'selected' : '' ?>>Aujourd'hui</option>
    <option value="semaine" <?= $periode === 'semaine' ? 'selected' : '' ?>>7 derniers jours</option>
    <option value="mois" <?= $periode === 'mois' ? 'selected' : '' ?>>Ce mois-ci</option>
  </select>
  <button class="btn btn-sm btn-ghost" type="submit">Rechercher</button>
</form>

<section class="card card-flush">
  <?php if (!$resultat['items']): ?>
    <div class="empty"><?= icon('cart', 36) ?><p>Aucune commande ne correspond.</p></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Référence</th><th>Client</th><th>Livraison</th><th>Articles</th><th>Date</th><th>Statut</th><th class="right">Total</th></tr></thead>
        <tbody>
          <?php foreach ($resultat['items'] as $o): ?>
            <tr class="row-link" data-href="<?= admin_url('commandes/' . $o['id']) ?>">
              <td><a href="<?= admin_url('commandes/' . $o['id']) ?>"><strong><?= e($o['reference']) ?></strong></a></td>
              <td><?= e($o['client_nom']) ?><br><small class="muted"><?= e($o['client_tel']) ?></small></td>
              <td><?= e($o['zone_nom'] ?? '') ?></td>
              <td><?= (int) $o['nb_articles'] ?></td>
              <td><small><?= date_fr($o['created_at']) ?></small></td>
              <td><span class="status status-<?= e($o['statut']) ?>"><?= statut_label($o['statut']) ?></span></td>
              <td class="right"><strong><?= prix($o['total'], 'F') ?></strong><?php if ($o['coupon_code']): ?><br><small class="muted"><?= e($o['coupon_code']) ?></small><?php endif; ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
<?= View::partial('pagination', ['page' => $resultat['page'], 'pages' => $resultat['pages'], 'lien' => fn($n) => admin_url('commandes', $params + ['page' => $n])]) ?>
