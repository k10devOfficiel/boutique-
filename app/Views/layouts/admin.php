<?php
use App\Core\Auth;
use App\Models\Order;

$user = Auth::user();
$attente = Order::countByStatus()['nouvelle'];
$nomBoutique = setting('boutique_nom');
$mots = explode(' ', $nomBoutique, 2);
$liens = [
    ['', 'chart', 'Tableau de bord'],
    ['commandes', 'cart', 'Commandes', $attente],
    ['statuts', 'share', 'Statut WhatsApp'],
    ['produits', 'box', 'Produits'],
    ['categories', 'grid', 'Catégories'],
    ['codes-promo', 'percent', 'Codes promo'],
    ['livraison', 'truck', 'Livraison'],
    ['clients', 'users', 'Clients'],
    ['parametres', 'settings', 'Paramètres'],
];
$actuelle = trim(substr(trim($_GET['url'] ?? '', '/'), strlen(ADMIN_PATH)), '/');
$actif = fn(string $chemin) => $chemin === '' ? $actuelle === '' : str_starts_with($actuelle, $chemin);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <?= theme_script() ?>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($titre ?? 'Espace vendeur') ?> | <?= e($nomBoutique) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700;800;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body>
  <div class="app">
    <aside class="sidebar" data-sidebar>
      <a class="brand" href="<?= admin_url() ?>"><?= e($mots[0]) ?><?php if (isset($mots[1])): ?> <span><?= e($mots[1]) ?></span><?php endif; ?></a>
      <p class="brand-sub">Espace vendeur</p>
      <nav class="side-nav">
        <?php foreach ($liens as $l): ?>
          <a href="<?= admin_url($l[0]) ?>" class="<?= $actif($l[0]) ? 'is-active' : '' ?>">
            <?= icon($l[1], 19) ?><span><?= $l[2] ?></span>
            <?php if (!empty($l[3])): ?><b class="pill-count"><?= (int) $l[3] ?></b><?php endif; ?>
          </a>
        <?php endforeach; ?>
      </nav>
      <div class="side-foot">
        <a href="<?= url() ?>" target="_blank" rel="noopener"><?= icon('eye', 18) ?> Voir la boutique</a>
        <a href="<?= admin_url('compte') ?>" class="<?= $actif('compte') ? 'is-active' : '' ?>"><?= icon('users', 18) ?> <?= e($user['nom'] ?? 'Mon compte') ?></a>
        <form method="post" action="<?= admin_url('deconnexion') ?>"><?= csrf_field() ?><button type="submit"><?= icon('logout', 18) ?> Déconnexion</button></form>
      </div>
    </aside>
    <div class="sidebar-backdrop" data-sidebar-close></div>

    <div class="main">
      <header class="topbar">
        <button class="icon-btn only-mobile" type="button" data-sidebar-open aria-label="Menu"><?= icon('menu', 22) ?></button>
        <h1><?= e($titre ?? '') ?></h1>
        <div class="topbar-actions">
          <?= theme_toggle() ?>
          <?php if ($attente > 0): ?>
            <a class="topbar-alert" href="<?= admin_url('commandes', ['statut' => 'nouvelle']) ?>"><?= icon('cart', 16) ?> <?= $attente ?> nouvelle<?= $attente > 1 ? 's' : '' ?> commande<?= $attente > 1 ? 's' : '' ?></a>
          <?php endif; ?>
          <a class="btn btn-sm" href="<?= admin_url('produits/nouveau') ?>"><?= icon('plus', 16) ?><span class="hide-sm">Nouveau produit</span></a>
        </div>
      </header>

      <main class="content">
        <?php foreach (flashes() as $m): ?>
          <div class="flash flash-<?= e($m['type']) ?>" role="status"><?= icon($m['type'] === 'erreur' ? 'alert' : 'check', 18) ?><span><?= e($m['message']) ?></span></div>
        <?php endforeach; ?>
        <?= $contenu ?>
      </main>
    </div>
  </div>
  <div class="chart-tip" hidden></div>
  <script src="<?= asset('js/admin.js') ?>" defer></script>
</body>
</html>
