<section class="page-head"><div class="container"><h1>Livraison et retrait</h1><p class="page-sub">Paiement à la livraison, en espèces ou par Mobile Money.</p></div></section>
<div class="container narrow">
  <div class="panel">
    <h2>Frais de livraison par zone</h2>
    <?php if ((int) setting('livraison_gratuite_des') > 0): ?><p class="flash flash-succes"><?= icon('truck', 18) ?> Livraison offerte dès <?= prix(setting('livraison_gratuite_des')) ?> d'achat.</p><?php endif; ?>
    <table class="table">
      <thead><tr><th>Zone</th><th>Délai</th><th class="right">Frais</th></tr></thead>
      <tbody>
        <?php foreach ($zones as $z): ?>
          <tr><td><?= e($z['nom']) ?></td><td><?= e($z['delai'] ?? '') ?></td><td class="right"><?= prix($z['frais']) ?></td></tr>
        <?php endforeach; ?>
        <tr><td>Retrait en boutique</td><td><?= e(setting('horaires')) ?></td><td class="right">Gratuit</td></tr>
      </tbody>
    </table>
  </div>
  <div class="panel">
    <h2>Échange</h2>
    <p>La taille ne convient pas ? Écris-nous sur WhatsApp sous 48 h après réception : nous échangeons l'article, s'il n'a pas été porté.</p>
  </div>
</div>
