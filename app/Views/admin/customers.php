<section class="kpis kpis-3">
  <div class="kpi"><span class="kpi-label"><?= icon('users', 16) ?> Comptes clients</span><strong><?= nombre($stats['comptes']) ?></strong><span class="kpi-foot"><?= nombre($stats['clients']) ?> ont déjà acheté</span></div>
  <div class="kpi"><span class="kpi-label"><?= icon('star', 16) ?> Clients fidèles</span><strong><?= nombre($stats['fideles']) ?></strong><span class="kpi-foot">au moins 2 achats</span></div>
  <div class="kpi"><span class="kpi-label"><?= icon('trending', 16) ?> Taux de fidélité</span><strong><?= $stats['clients'] ? round($stats['fideles'] * 100 / $stats['clients']) : 0 ?> %</strong></div>
</section>

<form class="filters-bar" method="get" action="<?= admin_url('clients') ?>">
  <?php if (!pretty_urls()): ?><input type="hidden" name="url" value="<?= e(ADMIN_PATH . '/clients') ?>"><?php endif; ?>
  <label class="search-input"><?= icon('search', 16) ?><input name="q" value="<?= e($q) ?>" placeholder="Nom ou téléphone"></label>
  <button class="btn btn-sm btn-ghost" type="submit">Rechercher</button>
</form>

<div class="<?= $choisi ? 'grid-main' : '' ?>">
  <section class="card card-flush">
    <div class="table-wrap">
      <table class="table table-cards">
        <thead><tr><th>Client</th><th>Zone</th><th class="right">Commandes</th><th class="right">Total payé</th><th>Dernière commande</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($clients as $c): ?>
            <tr class="<?= $choisi && (int) $choisi['id'] === (int) $c['id'] ? 'is-selected' : '' ?>">
              <td data-l="Client"><a href="<?= admin_url('clients', ['id' => $c['id'], 'q' => $q]) ?>"><strong><?= e($c['nom']) ?></strong></a><br><small class="muted"><?= e(tel_fr($c['telephone'])) ?></small></td>
              <td data-l="Zone"><?= e($c['zone'] ?? '') ?></td>
              <td data-l="Commandes" class="right"><?= (int) $c['commandes'] ?><?php if ($c['commandes'] > 1): ?> <span class="tag">fidèle</span><?php endif; ?></td>
              <td data-l="Total payé" class="right"><strong><?= prix($c['depense'], 'F') ?></strong></td>
              <td data-l="Dernière"><small><?= $c['derniere'] ? il_y_a($c['derniere']) : 'Aucune' ?></small></td>
              <td><a class="icon-btn wa" href="<?= e(whatsapp_link($c['telephone'], 'Bonjour ' . $c['nom'] . ', ')) ?>" target="_blank" rel="noopener" aria-label="Écrire sur WhatsApp"><?= icon_whatsapp(18) ?></a></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$clients): ?><tr><td colspan="6" class="muted">Aucun client trouvé.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <?php if ($choisi): ?>
    <section class="card">
      <h2 class="card-title"><?= e($choisi['nom']) ?></h2>
      <p class="muted small"><?= e(tel_fr($choisi['telephone'])) ?>, inscrit le <?= date_fr($choisi['created_at'], false) ?></p>
      <?php if ($nouveauCode): ?>
        <div class="note">
          <p>Mot de passe provisoire : <strong class="code-big"><?= e($nouveauCode) ?></strong></p>
          <a class="btn btn-sm btn-wa" target="_blank" rel="noopener" href="<?= e(whatsapp_link($choisi['telephone'], "Bonjour {$choisi['nom']}, voici ton mot de passe provisoire : {$nouveauCode}\nConnecte-toi avec ton numéro, puis change-le dans « Mon compte ».")) ?>"><?= icon_whatsapp(16) ?> Envoyer au client</a>
        </div>
      <?php else: ?>
        <form class="reset-form" method="post" action="<?= admin_url('clients/' . $choisi['id'] . '/mot-de-passe') ?>" data-confirm="Créer un mot de passe provisoire pour <?= e($choisi['nom']) ?> ? L'ancien ne marchera plus.">
          <?= csrf_field() ?><button class="btn btn-sm btn-ghost" type="submit"><?= icon('lock', 15) ?> Mot de passe oublié</button>
        </form>
      <?php endif; ?>
      <h3 class="card-sub">Ses commandes</h3>
      <?php if (!$selection): ?><p class="muted">Pas encore de commande.</p><?php endif; ?>
      <ul class="client-orders">
        <?php foreach ($selection as $o): ?>
          <li><a href="<?= admin_url('commandes/' . $o['id']) ?>"><strong><?= e($o['reference']) ?></strong><small><?= date_fr($o['created_at'], false) ?></small></a>
            <span class="status status-<?= e($o['statut']) ?>"><?= statut_label($o['statut']) ?></span><strong><?= prix($o['total'], 'F') ?></strong></li>
        <?php endforeach; ?>
      </ul>
    </section>
  <?php endif; ?>
</div>
