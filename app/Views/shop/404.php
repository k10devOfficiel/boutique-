<?php use App\Core\View; ?>
<div class="container">
  <div class="empty">
    <p class="big-404">404</p>
    <h1>Page introuvable</h1>
    <p><?= e($message) ?></p>
    <a class="btn" href="<?= url() ?>">Retour à l'accueil</a>
  </div>
  <?php if ($suggestions): ?>
    <section class="section">
      <div class="section-head"><h2>Les plus vendus</h2></div>
      <div class="grid"><?php foreach ($suggestions as $p) echo View::partial('product-card', ['p' => $p]); ?></div>
    </section>
  <?php endif; ?>
</div>
