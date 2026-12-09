<?php
use App\Models\Stats;

$court = function (int $n): string {
    if ($n >= 1000000) return rtrim(rtrim(number_format($n / 1000000, 1, ',', ' '), '0'), ',') . ' M';
    if ($n >= 1000) return number_format($n / 1000, 0, ',', ' ') . ' k';
    return (string) $n;
};
$variation = function (?float $v): string {
    if ($v === null) return '<span class="delta">nouveau</span>';
    $classe = $v > 0 ? 'up' : ($v < 0 ? 'down' : '');
    return '<span class="delta ' . $classe . '">' . ($v > 0 ? '+' : '') . number_format($v, 1, ',', ' ') . ' %</span>';
};

// --- Graphique du chiffre d'affaires (SVG) ---
$W = 760; $H = 260; $padG = 46; $padB = 28; $padH = 12;
$max = max(1, ...array_column($serie, 'ca'));
$pas = 10 ** max(0, strlen((string) $max) - 1);
$max = (int) (ceil($max / $pas) * $pas);
$n = count($serie);
$largeur = ($W - $padG) / $n;
$barre = max(2, $largeur * ($n > 60 ? .7 : .62));
$y = fn($v) => $H - $padB - ($v / $max) * ($H - $padB - $padH);
$tousLes = $n > 60 ? 15 : ($n > 20 ? 5 : 1);
$totalSerie = array_sum(array_column($serie, 'ca'));
$maxCat = max(1, ...array_map('intval', array_column($categories, 'ca') ?: [0]));
$maxZone = max(1, ...array_map('intval', array_column($zones, 'ca') ?: [0]));
$maxHeure = max(1, ...$heures);
$totalStatuts = max(1, array_sum($statuts));
$couleursStatut = ['nouvelle' => '#FFC2C9', 'confirmee' => '#FF8A96', 'expediee' => '#E8173A', 'livree' => '#8E0B21', 'annulee' => '#B9A3A7'];
$soir = (int) date('G') >= 17;
?>
<section class="todo" id="a-faire">
  <h2 class="card-title"><?= icon('check', 18) ?> À faire</h2>
  <ul class="todo-list">
    <?php if ($enAttente > 0): ?>
      <li><a href="<?= admin_url('commandes', ['statut' => 'nouvelle']) ?>"><span class="todo-n"><?= (int) $enAttente ?></span> commande<?= $enAttente > 1 ? 's' : '' ?> à confirmer <?= icon('arrow-right', 14) ?></a></li>
    <?php endif; ?>
    <?php foreach ($retours as $a): ?>
      <li class="todo-alert">
        <span><?= icon('bell', 15) ?> <strong><?= e($a['client_nom']) ?></strong> attend <?= e($a['produit']) ?> (<?= e($a['taille']) ?>) : il est de retour</span>
        <form method="post" action="<?= admin_url('alertes/' . $a['id'] . '/prevenu') ?>" data-wa="<?= e(whatsapp_link($a['telephone'], \App\Models\StockAlert::message($a))) ?>">
          <?= csrf_field() ?><button class="btn btn-sm btn-wa" type="submit"><?= icon_whatsapp(15) ?> Prévenir</button>
        </form>
      </li>
    <?php endforeach; ?>
    <li><a href="<?= admin_url('statuts') ?>"><span class="todo-n"><?= icon('share', 14) ?></span> Statut WhatsApp du jour prêt à publier <?= icon('arrow-right', 14) ?></a></li>
    <li class="<?= $soir ? 'todo-alert' : '' ?>">
      <span><?= icon('trending', 15) ?> Bilan du jour : <?= (int) $bilan['recues'] ?> commande<?= $bilan['recues'] > 1 ? 's' : '' ?>, <?= prix($bilan['encaisse']) ?> encaissés</span>
      <a class="btn btn-sm <?= $soir ? 'btn-wa' : 'btn-ghost' ?>" target="_blank" rel="noopener" href="<?= e(whatsapp_link(setting('bilan_whatsapp'), Stats::dailyMessage($bilan))) ?>"><?= icon_whatsapp(15) ?> Envoyer</a>
    </li>
  </ul>
  <?php if ($attentes > 0): ?><p class="muted small"><?= (int) $attentes ?> client<?= $attentes > 1 ? 's attendent' : ' attend' ?> le retour d'une taille épuisée : dès que tu remets du stock, ils apparaissent ici.</p><?php endif; ?>
</section>

<div class="toolbar">
  <nav class="tabs">
    <?php foreach (Stats::PERIODES as $cle => $libelle): ?>
      <a href="<?= admin_url('', ['periode' => $cle]) ?>" class="<?= $periode === $cle ? 'is-on' : '' ?>"><?= $libelle ?></a>
    <?php endforeach; ?>
  </nav>
  <span class="muted small">Le chiffre d'affaires compte les commandes confirmées, expédiées et livrées.</span>
</div>

<section class="kpis">
  <div class="kpi kpi-main">
    <span class="kpi-label"><?= icon('trending', 16) ?> Chiffre d'affaires</span>
    <strong><?= prix($kpis['ca']) ?></strong>
    <span class="kpi-foot"><?= $variation($variations['ca']) ?> vs période précédente</span>
  </div>
  <div class="kpi">
    <span class="kpi-label"><?= icon('cart', 16) ?> Ventes</span>
    <strong><?= nombre($kpis['ventes']) ?></strong>
    <span class="kpi-foot"><?= $variation($variations['ventes']) ?> sur <?= nombre($kpis['commandes']) ?> commandes reçues</span>
  </div>
  <div class="kpi">
    <span class="kpi-label"><?= icon('bag', 16) ?> Panier moyen</span>
    <strong><?= prix($kpis['panier_moyen']) ?></strong>
    <span class="kpi-foot"><?= $variation($variations['panier_moyen']) ?></span>
  </div>
  <div class="kpi">
    <span class="kpi-label"><?= icon('box', 16) ?> Articles vendus</span>
    <strong><?= nombre($kpis['articles']) ?></strong>
    <span class="kpi-foot"><?= $variation($variations['articles']) ?></span>
  </div>
</section>

<section class="quick">
  <div><span>Aujourd'hui</span><strong><?= prix($rapide['jour']) ?></strong></div>
  <div><span>7 derniers jours</span><strong><?= prix($rapide['semaine']) ?></strong></div>
  <div><span>Ce mois-ci</span><strong><?= prix($rapide['mois']) ?></strong></div>
  <div><span>Depuis l'ouverture</span><strong><?= prix($rapide['total']) ?></strong></div>
  <div><span>Clients fidèles</span><strong><?= nombre($clients['fideles']) ?> / <?= nombre($clients['clients']) ?></strong></div>
  <div><span>Taux d'annulation</span><strong><?= number_format($kpis['taux_annulation'], 1, ',', ' ') ?> %</strong></div>
</section>

<div class="grid-main">
  <section class="card chart-card">
    <div class="card-head">
      <div><h2 class="card-title">Évolution du chiffre d'affaires</h2><p class="muted small"><?= Stats::PERIODES[$periode] ?> : <?= prix($totalSerie) ?></p></div>
    </div>
    <svg class="chart" viewBox="0 0 <?= $W ?> <?= $H ?>" role="img" aria-label="Chiffre d'affaires par <?= $periode === '12m' ? 'mois' : 'jour' ?>">
      <?php for ($i = 0; $i <= 4; $i++): $v = $max * $i / 4; $yy = $y($v); ?>
        <line x1="<?= $padG ?>" x2="<?= $W ?>" y1="<?= $yy ?>" y2="<?= $yy ?>" class="grid-line"/>
        <text x="<?= $padG - 8 ?>" y="<?= $yy + 4 ?>" class="axis" text-anchor="end"><?= $court((int) $v) ?></text>
      <?php endfor; ?>
      <?php foreach ($serie as $i => $p): $x = $padG + $i * $largeur + ($largeur - $barre) / 2; $yy = $y($p['ca']); ?>
        <rect x="<?= round($x, 1) ?>" y="<?= round($yy, 1) ?>" width="<?= round($barre, 1) ?>" height="<?= round($H - $padB - $yy, 1) ?>" rx="<?= $barre > 8 ? 4 : 1 ?>" class="bar <?= $i === $n - 1 ? 'is-last' : '' ?>"
              data-tip="<?= e($p['label'] . ' : ' . prix($p['ca']) . ', ' . $p['commandes'] . ' commande' . ($p['commandes'] > 1 ? 's' : '')) ?>"/>
        <?php if (($n - 1 - $i) % $tousLes === 0): ?><text x="<?= round($x + $barre / 2, 1) ?>" y="<?= $H - 8 ?>" class="axis" text-anchor="middle"><?= e($p['label']) ?></text><?php endif; ?>
      <?php endforeach; ?>
    </svg>
  </section>

  <section class="card">
    <h2 class="card-title">Commandes par statut</h2>
    <div class="stack-bar">
      <?php foreach ($statuts as $s => $nb): if ($nb > 0): ?><span style="width: <?= $nb * 100 / $totalStatuts ?>%; background: <?= $couleursStatut[$s] ?>" data-tip="<?= e(statut_label($s) . ' : ' . $nb) ?>"></span><?php endif; endforeach; ?>
    </div>
    <ul class="legend">
      <?php foreach ($statuts as $s => $nb): ?>
        <li><a href="<?= admin_url('commandes', ['statut' => $s]) ?>"><i style="background: <?= $couleursStatut[$s] ?>"></i><?= statut_label($s) ?><b><?= $nb ?></b></a></li>
      <?php endforeach; ?>
    </ul>
    <?php if ($enAttente > 0): ?>
      <a class="btn btn-block btn-warn" href="<?= admin_url('commandes', ['statut' => 'nouvelle']) ?>"><?= $enAttente ?> commande<?= $enAttente > 1 ? 's' : '' ?> à confirmer <?= icon('arrow-right', 16) ?></a>
    <?php endif; ?>
  </section>
</div>

<div class="grid-3">
  <section class="card">
    <h2 class="card-title">Meilleures ventes</h2>
    <?php if (!$top): ?><p class="muted">Pas encore de vente sur la période.</p><?php endif; ?>
    <ol class="rank">
      <?php foreach ($top as $i => $t): ?>
        <li>
          <span class="rank-n"><?= $i + 1 ?></span>
          <img src="<?= e(photo($t['image'])) ?>" alt="">
          <span class="rank-info"><a href="<?= $t['product_id'] ? admin_url('produits/' . $t['product_id']) : '#' ?>"><?= e($t['nom']) ?></a><small><?= nombre($t['quantite']) ?> vendu<?= $t['quantite'] > 1 ? 's' : '' ?></small></span>
          <strong><?= prix($t['ca'], 'F') ?></strong>
        </li>
      <?php endforeach; ?>
    </ol>
  </section>

  <section class="card">
    <h2 class="card-title">Ventes par catégorie</h2>
    <?php foreach ($categories as $c): ?>
      <div class="hbar">
        <div class="hbar-top"><span><?= e($c['nom']) ?></span><strong><?= prix($c['ca'], 'F') ?></strong></div>
        <div class="hbar-track"><span style="width: <?= round($c['ca'] * 100 / $maxCat) ?>%"></span></div>
      </div>
    <?php endforeach; ?>
    <?php if (!$categories): ?><p class="muted">Pas encore de vente sur la période.</p><?php endif; ?>
  </section>

  <section class="card">
    <h2 class="card-title">Ventes par zone</h2>
    <?php foreach ($zones as $z): ?>
      <div class="hbar">
        <div class="hbar-top"><span><?= e($z['nom']) ?> <small class="muted"><?= (int) $z['commandes'] ?> cmd</small></span><strong><?= prix($z['ca'], 'F') ?></strong></div>
        <div class="hbar-track hbar-wine"><span style="width: <?= round($z['ca'] * 100 / $maxZone) ?>%"></span></div>
      </div>
    <?php endforeach; ?>
    <?php if (!$zones): ?><p class="muted">Pas encore de vente sur la période.</p><?php endif; ?>
  </section>
</div>

<div class="grid-main">
  <section class="card">
    <div class="card-head">
      <h2 class="card-title">Dernières commandes</h2>
      <a class="link" href="<?= admin_url('commandes') ?>">Tout voir <?= icon('arrow-right', 14) ?></a>
    </div>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Référence</th><th>Client</th><th>Date</th><th>Statut</th><th class="right">Total</th></tr></thead>
        <tbody>
          <?php foreach ($recentes as $o): ?>
            <tr class="row-link" data-href="<?= admin_url('commandes/' . $o['id']) ?>">
              <td><a href="<?= admin_url('commandes/' . $o['id']) ?>"><strong><?= e($o['reference']) ?></strong></a></td>
              <td><?= e($o['client_nom']) ?><br><small class="muted"><?= e($o['zone_nom'] ?? '') ?></small></td>
              <td><small><?= il_y_a($o['created_at']) ?></small></td>
              <td><span class="status status-<?= e($o['statut']) ?>"><?= statut_label($o['statut']) ?></span></td>
              <td class="right"><strong><?= prix($o['total'], 'F') ?></strong></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <section class="card">
    <div class="card-head">
      <h2 class="card-title">Alertes de stock</h2>
      <a class="link" href="<?= admin_url('produits', ['etat' => 'faible']) ?>">Voir <?= icon('arrow-right', 14) ?></a>
    </div>
    <?php if (!$alertes): ?><p class="muted"><?= icon('check', 16) ?> Tous les stocks sont bons.</p><?php endif; ?>
    <ul class="alerts">
      <?php foreach ($alertes as $a): ?>
        <li>
          <img src="<?= e(photo($a['image'])) ?>" alt="">
          <span><a href="<?= admin_url('produits/' . $a['product_id']) ?>"><?= e($a['nom']) ?></a><small>Taille <?= e($a['taille']) ?><?= $a['couleur'] !== '' ? ', ' . e($a['couleur']) : '' ?></small></span>
          <b class="<?= $a['stock'] <= 0 ? 'out' : 'low' ?>"><?= $a['stock'] <= 0 ? 'Rupture' : $a['stock'] . ' restant' . ($a['stock'] > 1 ? 's' : '') ?></b>
        </li>
      <?php endforeach; ?>
    </ul>
  </section>
</div>

<section class="card">
  <h2 class="card-title">À quelle heure tes clients commandent</h2>
  <p class="muted small">Le meilleur moment pour publier tes nouveautés sur WhatsApp et les réseaux.</p>
  <div class="hours">
    <?php foreach ($heures as $h => $nb): ?>
      <div class="hour" data-tip="<?= e($h . 'h : ' . $nb . ' commande' . ($nb > 1 ? 's' : '')) ?>"><span style="height: <?= max(3, round($nb * 100 / $maxHeure)) ?>%; opacity: <?= $nb ? .35 + .65 * $nb / $maxHeure : .15 ?>"></span><small><?= $h % 3 === 0 ? $h . 'h' : '' ?></small></div>
    <?php endforeach; ?>
  </div>
</section>
