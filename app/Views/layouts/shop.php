<?php
use App\Models\Category;
use App\Services\Cart;

$nomBoutique = setting('boutique_nom');
$mots = explode(' ', $nomBoutique, 2);
$menu = Category::all();
$nbPanier = Cart::count();
$compte = \App\Models\Account::current();
$annonce = setting('annonce');
$whatsapp = setting('whatsapp');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <?= theme_script() ?>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e(($titre ?? '') !== '' ? $titre . ' | ' . $nomBoutique : $nomBoutique . ' | ' . setting('slogan')) ?></title>
  <meta name="description" content="<?= e($og['description'] ?? setting('slogan')) ?>">
  <?php /* Aperçu des liens sur WhatsApp : titre, texte et image de la page */ ?>
  <meta property="og:type" content="website">
  <meta property="og:site_name" content="<?= e($nomBoutique) ?>">
  <meta property="og:title" content="<?= e($og['titre'] ?? (($titre ?? '') !== '' ? $titre . ' | ' . $nomBoutique : $nomBoutique)) ?>">
  <meta property="og:description" content="<?= e($og['description'] ?? setting('slogan')) ?>">
  <meta property="og:url" content="<?= e(absolute_url(strtok($_SERVER['REQUEST_URI'] ?? '/', '#'))) ?>">
  <?php if (!empty($og['image'])): ?>
  <meta property="og:image" content="<?= e($og['image']) ?>">
  <meta property="og:image:type" content="image/jpeg">
  <?php if (!empty($og['largeur'])): ?><meta property="og:image:width" content="<?= (int) $og['largeur'] ?>"><meta property="og:image:height" content="<?= (int) $og['hauteur'] ?>"><?php endif; ?>
  <meta name="twitter:card" content="summary_large_image">
  <?php endif; ?>
  <meta name="theme-color" content="#2A060B">
  <meta name="color-scheme" content="light dark">
  <meta name="csrf" content="<?= e(\App\Core\Csrf::token()) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@600;700;800;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/shop.css') ?>">
</head>
<body>
  <?php if ($annonce !== ''): ?>
    <div class="announce"><?= e($annonce) ?></div>
  <?php endif; ?>

  <header class="header" data-header>
    <div class="container header-in">
      <button class="icon-btn only-mobile" type="button" data-menu-open aria-label="Ouvrir le menu"><?= icon('menu', 24) ?></button>
      <a class="logo" href="<?= url() ?>"><?= e($mots[0]) ?><?php if (isset($mots[1])): ?> <span><?= e($mots[1]) ?></span><?php endif; ?></a>

      <nav class="nav only-desktop" aria-label="Catégories">
        <a href="<?= url('boutique') ?>" class="<?= route_active('boutique') ? 'is-active' : '' ?>">Tout</a>
        <?php foreach ($menu as $c): ?>
          <a href="<?= url('categorie/' . $c['slug']) ?>" class="<?= route_active('categorie/' . $c['slug']) ? 'is-active' : '' ?>"><?= e($c['nom']) ?></a>
        <?php endforeach; ?>
        <a href="<?= url('boutique', ['promo' => 1, 'tri' => 'promo']) ?>" class="nav-promo">Promos</a>
      </nav>

      <div class="header-actions">
        <form class="header-search only-desktop" action="<?= url('boutique') ?>" method="get" role="search">
          <?php if (!pretty_urls()): ?><input type="hidden" name="url" value="boutique"><?php endif; ?>
          <?= icon('search', 18) ?>
          <input type="search" name="q" placeholder="Rechercher" value="<?= e($_GET['q'] ?? '') ?>" aria-label="Rechercher un article">
        </form>
        <button class="icon-btn only-mobile" type="button" data-search-open aria-label="Rechercher"><?= icon('search', 22) ?></button>
        <?= theme_toggle() ?>
        <a class="icon-btn <?= $compte ? 'is-logged' : '' ?>" href="<?= url($compte ? 'compte' : 'connexion') ?>" aria-label="<?= $compte ? 'Mon compte' : 'Connexion' ?>" title="<?= $compte ? e($compte['nom']) : 'Connexion' ?>">
          <?= icon('user', 22) ?>
        </a>
        <a class="icon-btn" href="<?= url('panier') ?>" aria-label="Mon panier">
          <?= icon('bag', 22) ?><span class="count" data-cart-count <?= $nbPanier ? '' : 'hidden' ?>><?= $nbPanier ?></span>
        </a>
      </div>
    </div>
    <form class="mobile-search" action="<?= url('boutique') ?>" method="get" data-search-panel hidden>
      <?php if (!pretty_urls()): ?><input type="hidden" name="url" value="boutique"><?php endif; ?>
      <div class="container"><input type="search" name="q" placeholder="Rechercher un article" aria-label="Rechercher un article"></div>
    </form>
  </header>

  <div class="drawer" data-menu hidden>
    <div class="drawer-panel">
      <div class="drawer-head">
        <span class="logo"><?= e($mots[0]) ?><?php if (isset($mots[1])): ?> <span><?= e($mots[1]) ?></span><?php endif; ?></span>
        <button class="icon-btn" type="button" data-menu-close aria-label="Fermer le menu"><?= icon('x', 24) ?></button>
      </div>
      <a href="<?= url('boutique') ?>">Toute la boutique</a>
      <?php foreach ($menu as $c): ?>
        <a href="<?= url('categorie/' . $c['slug']) ?>"><?= e($c['nom']) ?></a>
      <?php endforeach; ?>
      <a href="<?= url('boutique', ['promo' => 1, 'tri' => 'promo']) ?>" class="nav-promo">Promotions</a>
      <hr>
      <a href="<?= url($compte ? 'compte' : 'connexion') ?>"><?= $compte ? 'Mon compte et mes reçus' : 'Connexion ou inscription' ?></a>
      <a href="<?= url('livraison') ?>">Livraison</a>
      <a href="<?= url('contact') ?>">Contact</a>
    </div>
  </div>

  <main id="contenu">
    <?php $messages = flashes(); if ($messages): ?>
      <div class="container flashes">
        <?php foreach ($messages as $m): ?>
          <div class="flash flash-<?= e($m['type']) ?>" role="status"><?= icon($m['type'] === 'erreur' ? 'alert' : 'check', 18) ?><span><?= e($m['message']) ?></span></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <?= $contenu ?>
  </main>


  <footer class="footer">
    <div class="container footer-in">
      <div>
        <p class="logo logo-light"><?= e($mots[0]) ?><?php if (isset($mots[1])): ?> <span><?= e($mots[1]) ?></span><?php endif; ?></p>
        <p><?= e(setting('slogan')) ?></p>
        <p class="footer-info"><?= e(setting('adresse')) ?></p>
        <p class="footer-info"><?= e(setting('horaires')) ?></p>
      </div>
      <div>
        <h3>Boutique</h3>
        <a href="<?= url('boutique', ['tri' => 'nouveautes']) ?>">Nouveautés</a>
        <a href="<?= url('boutique', ['tri' => 'populaires']) ?>">Meilleures ventes</a>
        <a href="<?= url('boutique', ['promo' => 1, 'tri' => 'promo']) ?>">Promotions</a>
        <?php foreach (array_slice($menu, 0, 3) as $c): ?><a href="<?= url('categorie/' . $c['slug']) ?>"><?= e($c['nom']) ?></a><?php endforeach; ?>
      </div>
      <div>
        <h3>Aide</h3>
        <a href="<?= url('compte') ?>">Mon compte et mes reçus</a>
        <a href="<?= url('livraison') ?>">Livraison et retrait</a>
        <a href="<?= url('contact') ?>">Contact</a>
      </div>
      <div>
        <h3>Nous écrire</h3>
        <a class="btn btn-wa btn-sm" href="<?= e(whatsapp_link($whatsapp, 'Bonjour ' . $nomBoutique . ', j\'ai une question.')) ?>" target="_blank" rel="noopener"><?= icon_whatsapp(18) ?> WhatsApp</a>
        <div class="socials">
          <?php foreach (['facebook' => 'Facebook', 'instagram' => 'Instagram', 'tiktok' => 'TikTok'] as $cle => $nom): if (setting($cle) !== ''): ?>
            <a href="<?= e(setting($cle)) ?>" target="_blank" rel="noopener"><?= $nom ?></a>
          <?php endif; endforeach; ?>
        </div>
      </div>
    </div>
    <div class="container footer-bottom">
      <span>&copy; <?= date('Y') ?> <?= e($nomBoutique) ?></span>
      <span>Application réalisée pendant la formation L3C</span>
    </div>
  </footer>

  <a class="wa-float" href="<?= e(whatsapp_link($whatsapp, 'Bonjour ' . $nomBoutique . ', j\'ai une question.')) ?>" target="_blank" rel="noopener" aria-label="Nous écrire sur WhatsApp"><?= icon_whatsapp(28) ?></a>
  <div class="toast" data-toast role="status" aria-live="polite" hidden></div>

  <script src="<?= asset('vendor/gsap/gsap.min.js') ?>" defer></script>
  <script src="<?= asset('vendor/gsap/ScrollTrigger.min.js') ?>" defer></script>
  <script src="<?= asset('vendor/gsap/SplitText.min.js') ?>" defer></script>
  <script src="<?= asset('js/shop.js') ?>" defer></script>
  <script src="<?= asset('js/motion.js') ?>" defer></script>
</body>
</html>
