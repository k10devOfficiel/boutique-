<?php
/** Reçu partagé : client (Mon compte) et vendeur (fiche commande). La logique est dans App\Models\Receipt. */
$mots = explode(' ', setting('boutique_nom'), 2);
$nbArticles = array_sum(array_map(fn($i) => (int) $i['quantite'], $items));
$tampon = $recu['paye'] ? 'Payé' : ($recu['annule'] ? 'Annulée' : '');
?>
<div class="bar no-print">
  <a href="<?= e($retour) ?>" class="bar-btn">&larr; Retour</a>
  <button type="button" class="bar-btn bar-main" onclick="window.print()">Imprimer ou enregistrer en PDF</button>
</div>

<article class="doc <?= $recu['paye'] ? 'is-paid' : '' ?> <?= $recu['annule'] ? 'is-void' : '' ?>">
  <header class="doc-head">
    <div>
      <p class="logo"><?= e($mots[0]) ?><?php if (isset($mots[1])): ?> <span><?= e($mots[1]) ?></span><?php endif; ?></p>
      <p class="muted small"><?= e(setting('adresse')) ?><br>WhatsApp +<?= e(setting('whatsapp')) ?></p>
    </div>
    <div class="doc-id">
      <p class="doc-type"><?= e($recu['titre']) ?></p>
      <p class="doc-num"><?= e($recu['numero']) ?></p>
      <p class="muted small"><?= date_fr($recu['date']) ?></p>
    </div>
  </header>

  <section class="doc-cols">
    <div>
      <h2>Client</h2>
      <p><strong><?= e($commande['client_nom']) ?></strong><br><?= e(tel_fr($commande['client_tel'])) ?></p>
    </div>
    <div>
      <h2><?= $commande['mode_livraison'] === 'retrait' ? 'Retrait' : 'Livraison' ?></h2>
      <p><?= e($commande['zone_nom'] ?? '') ?><?php if ($commande['adresse']): ?><br><?= e($commande['adresse']) ?><?php endif; ?></p>
    </div>
    <div>
      <h2>Commande</h2>
      <p><?= e($commande['reference']) ?><br><?= date_fr($commande['created_at']) ?></p>
    </div>
  </section>

  <table class="doc-lines">
    <thead><tr><th>Article</th><th class="r">Qté</th><th class="r">Prix</th><th class="r">Total</th></tr></thead>
    <tbody>
      <?php foreach ($items as $i): ?>
        <tr>
          <td data-l="Article"><strong><?= e($i['nom']) ?></strong><small>Taille <?= e($i['taille']) ?><?= $i['couleur'] !== '' ? ', ' . e(mb_strtolower($i['couleur'], 'UTF-8')) : '' ?></small></td>
          <td class="r" data-l="Qté"><?= (int) $i['quantite'] ?></td>
          <td class="r" data-l="Prix"><?= prix($i['prix_unitaire'], 'F') ?></td>
          <td class="r" data-l="Total"><?= prix($i['total'], 'F') ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <div class="doc-bottom">
  <div class="stamp-zone"><?php if ($tampon): ?><div class="stamp" aria-hidden="true"><?= $tampon ?></div><?php endif; ?></div>
  <div class="doc-sum">
    <div><span>Sous-total (<?= $nbArticles ?> article<?= $nbArticles > 1 ? 's' : '' ?>)</span><span><?= prix($commande['sous_total']) ?></span></div>
    <?php if ($commande['remise'] > 0): ?><div><span><?= $commande['coupon_code'] === 'FIDELITE' ? 'Cadeau fidélité' : 'Remise ' . e($commande['coupon_code']) ?></span><span>-<?= prix($commande['remise']) ?></span></div><?php endif; ?>
    <div><span><?= $commande['mode_livraison'] === 'retrait' ? 'Retrait en boutique' : 'Livraison' ?></span><span><?= $commande['frais_livraison'] > 0 ? prix($commande['frais_livraison']) : 'Offerte' ?></span></div>
    <div class="doc-total"><span><?= e($recu['libelle_total']) ?></span><strong><?= prix($commande['total']) ?></strong></div>
    <?php if ($recu['paye'] && $commande['mode_paiement']): ?>
      <p class="doc-pay">Réglé par <strong><?= e($commande['mode_paiement']) ?></strong> le <?= date_fr($commande['paye_le']) ?></p>
    <?php elseif (!$recu['annule']): ?>
      <p class="doc-pay">Paiement à la livraison : espèces, Orange Money, MTN MoMo, Moov Money ou Wave.</p>
    <?php endif; ?>
  </div>
  </div>

  <?php if (!$recu['paye'] && !$recu['annule']): ?>
    <div class="doc-sign"><div>Signature du livreur</div><div>Signature du client</div></div>
  <?php endif; ?>

  <footer class="doc-foot">
    <p><strong>Merci pour ta confiance !</strong><?= $recu['paye'] ? ' Échange possible sous 48 h sur présentation de ce reçu, article non porté et avec son étiquette.' : ' Ce bon devient un reçu de paiement une fois la commande livrée et payée.' ?></p>
    <p class="doc-code">Code de contrôle <strong><?= e($recu['code']) ?></strong></p>
  </footer>
</article>
