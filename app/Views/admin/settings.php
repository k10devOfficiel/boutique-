<form method="post" action="<?= admin_url('parametres') ?>">
  <?= csrf_field() ?>
  <div class="grid-2">
    <section class="card">
      <h2 class="card-title">Boutique</h2>
      <label class="field"><span>Nom de la boutique</span><input name="boutique_nom" required maxlength="60" value="<?= e($s['boutique_nom']) ?>"></label>
      <label class="field"><span>Slogan</span><input name="slogan" maxlength="140" value="<?= e($s['slogan']) ?>"></label>
      <label class="field"><span>Bandeau d'annonce (en haut du site, vide pour le masquer)</span><input name="annonce" maxlength="160" value="<?= e($s['annonce']) ?>"></label>
      <label class="field"><span>Adresse</span><input name="adresse" maxlength="160" value="<?= e($s['adresse']) ?>"></label>
      <label class="field"><span>Horaires</span><input name="horaires" maxlength="120" value="<?= e($s['horaires']) ?>"></label>
    </section>
    <section class="card">
      <h2 class="card-title">Commandes WhatsApp</h2>
      <label class="field"><span>Numéro WhatsApp qui reçoit les commandes (format international, sans + ni espaces)</span><input name="whatsapp" required inputmode="numeric" value="<?= e($s['whatsapp']) ?>" placeholder="2250700000000"></label>
      <?php if (str_contains($s['whatsapp'], 'X')): ?><p class="flash flash-erreur"><?= icon('alert', 16) ?><span>Remplace ce numéro d'exemple par ton vrai numéro WhatsApp.</span></p><?php endif; ?>
      <label class="field"><span>Téléphone affiché (facultatif)</span><input name="telephone" maxlength="30" value="<?= e($s['telephone']) ?>"></label>
      <div class="fields-2">
        <label class="field"><span>Livraison offerte dès (FCFA, 0 = jamais)</span><input name="livraison_gratuite_des" type="number" min="0" step="500" value="<?= e($s['livraison_gratuite_des']) ?>"></label>
        <label class="field"><span>Alerte de stock faible à partir de</span><input name="stock_alerte" type="number" min="0" value="<?= e($s['stock_alerte']) ?>"></label>
      </div>
      <h2 class="card-title" style="margin-top: 10px">Réseaux sociaux</h2>
      <label class="field"><span>Facebook (adresse complète)</span><input name="facebook" maxlength="200" value="<?= e($s['facebook']) ?>" placeholder="https://facebook.com/..."></label>
      <label class="field"><span>Instagram</span><input name="instagram" maxlength="200" value="<?= e($s['instagram']) ?>" placeholder="https://instagram.com/..."></label>
      <label class="field"><span>TikTok</span><input name="tiktok" maxlength="200" value="<?= e($s['tiktok']) ?>" placeholder="https://tiktok.com/@..."></label>
    </section>
  </div>
  <button class="btn btn-lg" type="submit">Enregistrer les paramètres</button>
</form>
