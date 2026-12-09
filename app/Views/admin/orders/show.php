<?php
use App\Models\Order;
use App\Models\Receipt;

$suivants = Order::SUIVANTS[$commande['statut']];
$libellesAction = ['confirmee' => 'Confirmer la commande', 'expediee' => 'Marquer comme expédiée', 'livree' => 'Marquer comme livrée', 'annulee' => 'Annuler la commande'];
?>
<a class="back" href="<?= admin_url('commandes') ?>"><?= icon('arrow-left', 16) ?> Commandes</a>

<div class="order-head">
  <div>
    <h2><?= e($commande['reference']) ?> <span class="status status-<?= e($commande['statut']) ?>"><?= statut_label($commande['statut']) ?></span></h2>
    <p class="muted">Passée le <?= date_fr($commande['created_at']) ?></p>
  </div>
  <div class="order-actions">
    <a class="btn btn-sm btn-ghost" href="<?= admin_url('commandes/' . $commande['id'] . '/imprimer') ?>" target="_blank" rel="noopener"><?= icon('receipt', 16) ?> <?= $commande['statut'] === 'livree' ? 'Reçu ' . e($commande['recu_numero']) : 'Bon de commande' ?></a>
    <a class="btn btn-sm btn-wa" href="<?= e(whatsapp_link($commande['client_tel'], Order::clientMessage($commande, $commande['statut']))) ?>" target="_blank" rel="noopener"><?= icon_whatsapp(16) ?> Écrire au client</a>
    <?php if (\App\Services\StatusImage::available()): $photoCmd = \App\Services\OrderImage::url($commande); ?>
      <button class="btn btn-sm btn-ghost" type="button" data-share="<?= e($photoCmd) ?>" data-name="commande-<?= e($commande['reference']) ?>.jpg" data-text="Commande <?= e($commande['reference']) ?>" data-wa="<?= e(whatsapp_link($commande['client_tel'], 'Bonjour, voici la photo de ta commande ' . $commande['reference'] . ' : ' . \App\Services\OrderImage::pageUrl($commande))) ?>"><?= icon('share', 16) ?> Photo de la commande</button>
    <?php endif; ?>
  </div>
</div>

<div class="grid-main">
  <div>
    <section class="card">
      <h2 class="card-title">Articles</h2>
      <ul class="order-items">
        <?php foreach ($items as $i): ?>
          <li>
            <img src="<?= e(photo($i['image'])) ?>" alt="">
            <span><strong><?= e($i['nom']) ?></strong><small>Taille <?= e($i['taille']) ?><?= $i['couleur'] !== '' ? ', ' . e($i['couleur']) : '' ?></small></span>
            <span class="muted"><?= (int) $i['quantite'] ?> x <?= prix($i['prix_unitaire'], 'F') ?></span>
            <strong><?= prix($i['total'], 'F') ?></strong>
          </li>
        <?php endforeach; ?>
      </ul>
      <div class="totals">
        <div><span>Sous-total</span><span><?= prix($commande['sous_total']) ?></span></div>
        <?php if ($commande['remise'] > 0): ?><div class="green"><span>Remise <?= e($commande['coupon_code']) ?></span><span>-<?= prix($commande['remise']) ?></span></div><?php endif; ?>
        <div><span>Livraison</span><span><?= $commande['frais_livraison'] > 0 ? prix($commande['frais_livraison']) : 'Offerte' ?></span></div>
        <div class="grand"><span>Total à encaisser</span><strong><?= prix($commande['total']) ?></strong></div>
      </div>
    </section>

    <section class="card">
      <h2 class="card-title">Historique</h2>
      <ol class="history">
        <?php foreach ($historique as $h): ?>
          <li><span class="status status-<?= e($h['statut']) ?>"><?= statut_label($h['statut']) ?></span><small><?= date_fr($h['created_at']) ?></small></li>
        <?php endforeach; ?>
      </ol>
    </section>
  </div>

  <div>
    <section class="card">
      <h2 class="card-title">Changer le statut</h2>
      <?php if (!$suivants): ?><p class="muted">Cette commande est terminée.</p><?php endif; ?>
      <?php $prevenir = setting('prevenir_auto') === '1'; ?>
      <?php foreach ($suivants as $s): ?>
        <form method="post" action="<?= admin_url('commandes/' . $commande['id'] . '/statut') ?>" <?= $s === 'annulee' ? 'data-confirm="Annuler cette commande ? Le stock sera remis en vente."' : '' ?>
          <?php if ($prevenir): ?>data-wa="<?= e(whatsapp_link($commande['client_tel'], Order::clientMessage($commande, $s))) ?>"<?php endif; ?>>
          <?= csrf_field() ?><input type="hidden" name="statut" value="<?= $s ?>">
          <?php if ($s === 'livree'): ?>
            <label class="field"><span>Le client a payé par</span>
              <select name="mode_paiement" required>
                <option value="">Choisir</option>
                <?php foreach (Receipt::MODES_PAIEMENT as $m): ?><option><?= e($m) ?></option><?php endforeach; ?>
              </select>
            </label>
          <?php endif; ?>
          <button class="btn btn-block <?= $s === 'annulee' ? 'btn-ghost btn-danger' : '' ?>" type="submit"><?= $libellesAction[$s] ?></button>
        </form>
      <?php endforeach; ?>
      <?php if ($prevenir && $suivants): ?><p class="auto-note"><?= icon_whatsapp(15) ?> Le client est prévenu sur WhatsApp au même clic : le message s'ouvre déjà écrit, il ne reste qu'à l'envoyer.</p><?php endif; ?>
      <?php if ($commande['statut'] === 'livree'): ?><p class="small">Payé par <strong><?= e($commande['mode_paiement']) ?></strong> le <?= date_fr($commande['paye_le']) ?>.</p><?php endif; ?>
      <p class="muted small">« Livrée » vaut paiement reçu : le reçu numéroté est créé. Une annulation remet le stock en vente.</p>
    </section>

    <?php if ($commande['statut'] === 'expediee' && $commande['livreur_token']): $lienLivreur = absolute_url(url('livreur/' . $commande['livreur_token'])); ?>
      <section class="card card-accent">
        <h2 class="card-title"><?= icon('truck', 18) ?> Livreur</h2>
        <p class="muted small">Le livreur reçoit l'adresse, le montant à encaisser et un lien. Sur place, il appuie sur « Livrée » : la commande passe à livrée, le reçu est créé et le stock est à jour, sans que tu touches à rien.</p>
        <a class="btn btn-block btn-wa" target="_blank" rel="noopener" href="<?= e(whatsapp_link(setting('livreur_whatsapp'), Order::livreurMessage($commande))) ?>"><?= icon_whatsapp(18) ?> Envoyer au livreur</a>
        <button class="btn btn-block btn-ghost" type="button" data-copy="<?= e($lienLivreur) ?>"><?= icon('copy', 16) ?> Copier le lien</button>
      </section>
    <?php endif; ?>

    <section class="card">
      <h2 class="card-title">Client</h2>
      <p class="client-name"><?= e($commande['client_nom']) ?></p>
      <p><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $commande['client_tel'])) ?>"><?= icon('phone', 15) ?> <?= e($commande['client_tel']) ?></a></p>
      <p><?= icon($commande['mode_livraison'] === 'retrait' ? 'home' : 'truck', 15) ?> <?= e($commande['zone_nom'] ?? '') ?></p>
      <?php if ($commande['adresse']): ?><p><?= icon('map', 15) ?> <?= e($commande['adresse']) ?></p><?php endif; ?>
      <?php if ($commande['note']): ?><p class="note"><?= e($commande['note']) ?></p><?php endif; ?>
      <?php if ($autres > 0): ?><a class="link" href="<?= admin_url('clients', ['id' => $commande['customer_id']]) ?>"><?= (int) $autres ?> autre<?= $autres > 1 ? 's' : '' ?> commande<?= $autres > 1 ? 's' : '' ?> de ce client <?= icon('arrow-right', 14) ?></a><?php endif; ?>
    </section>
  </div>
</div>
