<div class="container narrow order-photo-page">
  <h1><?= $paye ? 'Reçu ' . e($commande['recu_numero']) : 'Commande ' . e($commande['reference']) ?></h1>
  <img src="<?= e($image) ?>" alt="Récapitulatif de la commande <?= e($commande['reference']) ?>" width="1080">
  <div class="order-pic-actions">
    <a class="btn btn-ghost" href="<?= e($image) ?>" download="<?= e(($paye ? $commande['recu_numero'] : $commande['reference'])) ?>.jpg"><?= icon('download', 16) ?> Enregistrer l'image</a>
    <a class="btn" href="<?= url('') ?>">Voir la boutique</a>
  </div>
</div>
