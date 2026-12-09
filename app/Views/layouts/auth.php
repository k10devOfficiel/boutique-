<?php $mots = explode(' ', setting('boutique_nom'), 2); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <?= theme_script() ?>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= e($titre) ?> | <?= e($sousTitre ?? 'Espace vendeur') ?></title>
  <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700;800;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="auth-page">
  <div class="auth-card">
    <p class="brand"><?= e($mots[0]) ?><?php if (isset($mots[1])): ?> <span><?= e($mots[1]) ?></span><?php endif; ?></p>
    <p class="brand-sub"><?= e($sousTitre ?? 'Espace vendeur') ?></p>
    <?php foreach (flashes() as $m): ?>
      <div class="flash flash-<?= e($m['type']) ?>"><?= icon($m['type'] === 'erreur' ? 'alert' : 'check', 18) ?><span><?= e($m['message']) ?></span></div>
    <?php endforeach; ?>
    <?= $contenu ?>
  </div>
</body>
</html>
