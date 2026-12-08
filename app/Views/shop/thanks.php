<section class="page-head">
  <div class="container">
    <ol class="progress"><li class="is-done">Panier</li><li class="is-done">Compte</li><li class="is-done">Livraison</li><li class="is-on">WhatsApp</li></ol>
  </div>
</section>
<div class="container narrow">
  <div class="thanks">
    <div class="thanks-icon"><?= icon('check', 36) ?></div>
    <h1>Merci <?= e(explode(' ', $commande['client_nom'])[0]) ?> !</h1>
    <p>Ta commande <strong><?= e($commande['reference']) ?></strong> est enregistrée. Dernière étape : envoie-la sur WhatsApp pour que nous la confirmions.</p>
    <a class="btn btn-wa btn-lg btn-block" href="<?= e($lienWhatsapp) ?>" data-wa-auto target="_blank" rel="noopener"><?= icon_whatsapp(22) ?> Envoyer ma commande sur WhatsApp</a>
    <p class="sum-note">WhatsApp s'ouvre avec ta commande déjà écrite. Tu suis ta livraison et retrouves ton reçu dans ton compte.</p>
  </div>

  <div class="panel">
    <h2>Récapitulatif</h2>
    <ul class="mini-lines">
      <?php foreach ($items as $i): ?>
        <li>
          <span class="mini-img"><img src="<?= e(photo($i['image'])) ?>" alt=""><b><?= (int) $i['quantite'] ?></b></span>
          <span class="mini-info"><strong><?= e($i['nom']) ?></strong><small>Taille <?= e($i['taille']) ?><?= $i['couleur'] !== '' ? ', ' . e(mb_strtolower($i['couleur'], 'UTF-8')) : '' ?></small></span>
          <span><?= prix($i['total'], 'F') ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
    <div class="sum-row"><span>Sous-total</span><span><?= prix($commande['sous_total']) ?></span></div>
    <?php if ($commande['remise'] > 0): ?><div class="sum-row sum-discount"><span>Remise <?= e($commande['coupon_code']) ?></span><span>-<?= prix($commande['remise']) ?></span></div><?php endif; ?>
    <div class="sum-row"><span><?= $commande['mode_livraison'] === 'retrait' ? 'Retrait en boutique' : 'Livraison ' . e($commande['zone_nom']) ?></span><span><?= $commande['frais_livraison'] > 0 ? prix($commande['frais_livraison']) : 'Offerte' ?></span></div>
    <div class="sum-total"><span>Total à payer à la livraison</span><strong><?= prix($commande['total']) ?></strong></div>
  </div>
  <div class="thanks-links">
    <a class="btn btn-ghost" href="<?= url('compte/recu/' . $commande['reference']) ?>"><?= icon('receipt', 18) ?> Mon bon de commande</a>
    <a class="btn btn-ghost" href="<?= url('compte') ?>"><?= icon('package', 18) ?> Suivre ma commande</a>
  </div>
</div>
