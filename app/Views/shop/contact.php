<section class="page-head"><div class="container"><h1>Contact</h1><p class="page-sub">Une question sur un article, une taille ou ta commande ? Nous répondons sur WhatsApp.</p></div></section>
<div class="container narrow">
  <div class="panel contact">
    <a class="btn btn-wa btn-lg btn-block" href="<?= e(whatsapp_link(setting('whatsapp'), 'Bonjour ' . setting('boutique_nom') . ', j\'ai une question.')) ?>" target="_blank" rel="noopener"><?= icon_whatsapp(22) ?> Nous écrire sur WhatsApp</a>
    <ul class="perks">
      <li><?= icon('map', 18) ?> <?= e(setting('adresse')) ?></li>
      <li><?= icon('clock', 18) ?> <?= e(setting('horaires')) ?></li>
      <?php if (setting('telephone') !== ''): ?><li><?= icon('phone', 18) ?> <?= e(setting('telephone')) ?></li><?php endif; ?>
    </ul>
  </div>
</div>
