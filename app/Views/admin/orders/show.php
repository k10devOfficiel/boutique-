<?php
use App\Models\Order;
use App\Models\Receipt;

$suivants = Order::SUIVANTS[$commande['statut']];
$libellesAction = ['confirmee' => 'Confirmer la commande', 'expediee' => 'Marquer comme expédiée', 'livree' => 'Marquer comme livrée', 'annulee' => 'Annuler la commande'];
$messagesClient = [
    'nouvelle' => 'Bonjour ' . $commande['client_nom'] . ', nous avons bien reçu ta commande ' . $commande['reference'] . ' (' . prix($commande['total']) . '). Nous la confirmons très vite !',
    'confirmee' => 'Bonjour ' . $commande['client_nom'] . ', ta commande ' . $commande['reference'] . ' est confirmée. Nous te prévenons dès qu\'elle part en livraison.',
    'expediee' => 'Bonjour ' . $commande['client_nom'] . ', ta commande ' . $commande['reference'] . ' est en route ! Prévois ' . prix($commande['total']) . ' à la livraison.',
    'livree' => 'Merci ' . $commande['client_nom'] . ' pour ta commande ' . $commande['reference'] . ' ! N\'hésite pas à nous envoyer une photo de ta tenue.',
    'annulee' => 'Bonjour ' . $commande['client_nom'] . ', ta commande ' . $commande['reference'] . ' a été annulée. Écris-nous si tu as une question.',
];
?>
<a class="back" href="<?= admin_url('commandes') ?>"><?= icon('arrow-left', 16) ?> Commandes</a>

<div class="order-head">
  <div>
    <h2><?= e($commande['reference']) ?> <span class="status status-<?= e($commande['statut']) ?>"><?= statut_label($commande['statut']) ?></span></h2>
    <p class="muted">Passée le <?= date_fr($commande['created_at']) ?></p>
  </div>
  <div class="order-actions">
    <a class="btn btn-sm btn-ghost" href="<?= admin_url('commandes/' . $commande['id'] . '/imprimer') ?>" target="_blank" rel="noopener"><?= icon('receipt', 16) ?> <?= $commande['statut'] === 'livree' ? 'Reçu ' . e($commande['recu_numero']) : 'Bon de commande' ?></a>
    <a class="btn btn-sm btn-wa" href="<?= e(whatsapp_link($commande['client_tel'], $messagesClient[$commande['statut']])) ?>" target="_blank" rel="noopener"><?= icon_whatsapp(16) ?> Écrire au client</a>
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
      <?php foreach ($suivants as $s): ?>
        <form method="post" action="<?= admin_url('commandes/' . $commande['id'] . '/statut') ?>" <?= $s === 'annulee' ? 'data-confirm="Annuler cette commande ? Le stock sera remis en vente."' : '' ?>>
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
      <?php if ($commande['statut'] === 'livree'): ?><p class="small">Payé par <strong><?= e($commande['mode_paiement']) ?></strong> le <?= date_fr($commande['paye_le']) ?>.</p><?php endif; ?>
      <p class="muted small">« Livrée » vaut paiement reçu : le reçu numéroté est créé. Une annulation remet le stock en vente.</p>
    </section>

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
