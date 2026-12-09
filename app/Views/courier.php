<?php
use App\Models\Order;
use App\Models\Receipt;

$fini = in_array($commande['statut'], ['livree', 'annulee'], true);
$adresse = trim(($commande['adresse'] ?? '') . ' ' . ($commande['zone_nom'] ?? '') . ' Abidjan');
?>
<h1 class="courier-ref"><?= e($commande['reference']) ?></h1>

<?php if ($fini): ?>
  <p class="courier-done"><?= $commande['statut'] === 'livree' ? 'Livrée le ' . date_fr($commande['paye_le']) . ', payée par ' . e($commande['mode_paiement']) . '.' : 'Cette commande a été annulée.' ?></p>
  <p class="muted small">Tu peux fermer cette page.</p>
<?php else: ?>
  <div class="courier-amount"><span>À encaisser</span><strong><?= prix($commande['total']) ?></strong></div>

  <div class="courier-block">
    <p class="courier-client"><?= e($commande['client_nom']) ?></p>
    <p><?= e($commande['zone_nom'] ?? '') ?><?= $commande['adresse'] ? ', ' . e($commande['adresse']) : '' ?></p>
    <?php if ($commande['note']): ?><p class="note"><?= e($commande['note']) ?></p><?php endif; ?>
    <div class="courier-actions">
      <a class="btn btn-ghost" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $commande['client_tel'])) ?>"><?= icon('phone', 16) ?> Appeler</a>
      <a class="btn btn-wa" target="_blank" rel="noopener" href="<?= e(whatsapp_link($commande['client_tel'], 'Bonjour ' . explode(' ', $commande['client_nom'])[0] . ', je suis le livreur de ' . setting('boutique_nom') . ' pour ta commande ' . $commande['reference'] . '. Je suis en route.')) ?>"><?= icon_whatsapp(16) ?> WhatsApp</a>
      <a class="btn btn-ghost" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&amp;query=<?= e(rawurlencode($adresse)) ?>"><?= icon('map', 16) ?> Itinéraire</a>
    </div>
  </div>

  <ul class="courier-items">
    <?php foreach ($items as $i): ?>
      <li><span><?= (int) $i['quantite'] ?> x <?= e($i['nom']) ?></span><small>Taille <?= e($i['taille']) ?><?= $i['couleur'] ? ', ' . e(mb_strtolower($i['couleur'], 'UTF-8')) : '' ?></small></li>
    <?php endforeach; ?>
  </ul>

  <form method="post" action="<?= url('livreur/' . $token) ?>" class="courier-form">
    <?= csrf_field() ?>
    <label class="field"><span>Le client a payé par</span>
      <select name="mode_paiement" required>
        <option value="">Choisir</option>
        <?php foreach (Receipt::MODES_PAIEMENT as $m): ?><option><?= e($m) ?></option><?php endforeach; ?>
      </select>
    </label>
    <button class="btn btn-block btn-lg" type="submit"><?= icon('check', 18) ?> Livrée et payée</button>
  </form>
<?php endif; ?>
