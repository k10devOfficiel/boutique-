<?php
use App\Models\Coupon;

$mode = old('mode', $_SESSION['mode'] ?? 'livraison');
$zoneChoisie = (int) old('zone_id', $_SESSION['zone_id'] ?? 0);
$valeur = fn($champ) => old($champ, $client[$champ] ?? '');
?>
<section class="page-head">
  <div class="container">
    <ol class="progress"><li class="is-done">Panier</li><li class="is-done">Compte</li><li class="is-on">Livraison</li><li>WhatsApp</li></ol>
    <h1>Finaliser ma commande</h1>
  </div>
</section>

<div class="container">
  <form class="checkout" method="post" action="<?= url('commande') ?>" data-checkout
        data-sous-total="<?= (int) $panier['sous_total'] ?>" data-remise="<?= (int) $panier['remise'] ?>"
        data-seuil="<?= (int) $panier['seuil_gratuit'] ?>">
    <?= csrf_field() ?>
    <div class="checkout-main">
      <section class="panel">
        <h2><span class="step-n">1</span> Tes coordonnées</h2>
        <p class="panel-sub">Remplies depuis ton compte. Tu peux les modifier pour cette commande.</p>
        <div class="fields-2">
          <label class="field"><span>Nom et prénom</span><input name="nom" required maxlength="120" autocomplete="name" value="<?= e($valeur('nom')) ?>" placeholder="Ex. Awa Kouamé"></label>
          <label class="field"><span>Téléphone (WhatsApp)</span><input name="telephone" type="tel" required maxlength="30" autocomplete="tel" value="<?= e(tel_fr($valeur('telephone'))) ?>" placeholder="07 00 00 00 00"></label>
        </div>
      </section>

      <section class="panel">
        <h2><span class="step-n">2</span> Livraison</h2>
        <div class="modes">
          <label class="mode"><input type="radio" name="mode" value="livraison" <?= $mode !== 'retrait' ? 'checked' : '' ?> data-mode><span><?= icon('truck', 22) ?><strong>Livraison</strong><small>À ton adresse</small></span></label>
          <label class="mode"><input type="radio" name="mode" value="retrait" <?= $mode === 'retrait' ? 'checked' : '' ?> data-mode><span><?= icon('home', 22) ?><strong>Retrait en boutique</strong><small>Gratuit, <?= e(setting('adresse')) ?></small></span></label>
        </div>
        <div data-delivery-fields <?= $mode === 'retrait' ? 'hidden' : '' ?>>
          <label class="field"><span>Zone de livraison</span>
            <select name="zone_id" data-zone>
              <option value="">Choisis ta commune ou ta ville</option>
              <?php foreach ($zones as $z): ?>
                <option value="<?= (int) $z['id'] ?>" data-frais="<?= (int) $z['frais'] ?>" <?= $zoneChoisie === (int) $z['id'] ? 'selected' : '' ?>><?= e($z['nom']) ?> : <?= prix($z['frais']) ?><?= $z['delai'] ? ' (' . e($z['delai']) . ')' : '' ?></option>
              <?php endforeach; ?>
            </select>
          </label>
          <label class="field"><span>Adresse ou point de repère</span><input name="adresse" maxlength="255" value="<?= e($valeur('adresse')) ?>" placeholder="Ex. Angré 8e tranche, près de la pharmacie"></label>
        </div>
        <label class="field"><span>Note pour le vendeur (facultatif)</span><textarea name="note" rows="2" maxlength="500" placeholder="Ex. livrer après 17 h"><?= e($valeur('note')) ?></textarea></label>
      </section>
    </div>

    <aside class="summary">
      <h2>Ta commande</h2>
      <ul class="mini-lines">
        <?php foreach ($panier['lignes'] as $l): ?>
          <li>
            <span class="mini-img"><img src="<?= e(photo($l['image'])) ?>" alt=""><b><?= $l['quantite'] ?></b></span>
            <span class="mini-info"><strong><?= e($l['nom']) ?></strong><small>Taille <?= e($l['taille']) ?><?= $l['couleur'] !== '' ? ', ' . e(mb_strtolower($l['couleur'], 'UTF-8')) : '' ?></small></span>
            <span><?= prix($l['total'], 'F') ?></span>
          </li>
        <?php endforeach; ?>
      </ul>
      <div class="sum-row"><span>Sous-total</span><span><?= prix($panier['sous_total']) ?></span></div>
      <?php if ($panier['remise'] > 0): ?><div class="sum-row sum-discount"><span><?= icon('tag', 15) ?> <?= e($panier['coupon']['code']) ?></span><span>-<?= prix($panier['remise']) ?></span></div><?php endif; ?>
      <div class="sum-row"><span>Livraison</span><span data-frais-label>Choisis ta zone</span></div>
      <div class="sum-total"><span>Total</span><strong data-total><?= prix($panier['sous_total'] - $panier['remise']) ?></strong></div>
      <button class="btn btn-wa btn-lg btn-block" type="submit"><?= icon_whatsapp(22) ?> Commander sur WhatsApp</button>
      <p class="sum-note">Ta commande est enregistrée, puis WhatsApp s'ouvre avec le message déjà écrit. Paiement à la livraison.</p>
    </aside>
  </form>
</div>
