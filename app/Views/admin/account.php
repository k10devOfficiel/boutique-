<div class="grid-2">
  <form class="card" method="post" action="<?= admin_url('compte') ?>">
    <?= csrf_field() ?>
    <h2 class="card-title">Mon compte</h2>
    <label class="field"><span>Nom</span><input name="nom" maxlength="80" value="<?= e($user['nom']) ?>"></label>
    <label class="field"><span>Identifiant</span><input value="<?= e($user['identifiant']) ?>" disabled></label>
    <label class="field"><span>Nouveau mot de passe (laisse vide pour le garder)</span><input type="password" name="nouveau" minlength="8" autocomplete="new-password"></label>
    <label class="field"><span>Confirme le nouveau mot de passe</span><input type="password" name="confirmation" autocomplete="new-password"></label>
    <label class="field"><span>Mot de passe actuel (obligatoire)</span><input type="password" name="actuel" required autocomplete="current-password"></label>
    <button class="btn" type="submit">Enregistrer</button>
  </form>
  <div class="card">
    <h2 class="card-title">Sécurité</h2>
    <ul class="checklist">
      <li><?= icon('check', 16) ?> Mot de passe haché avec password_hash, jamais stocké en clair</li>
      <li><?= icon('check', 16) ?> Espace vendeur à une adresse non évidente</li>
      <li><?= icon('check', 16) ?> Jeton CSRF sur chaque formulaire</li>
      <li><?= icon('check', 16) ?> Essais de connexion freinés</li>
    </ul>
    <?php if ($user['derniere_connexion']): ?><p class="muted">Dernière connexion : <?= date_fr($user['derniere_connexion']) ?></p><?php endif; ?>
  </div>
</div>
