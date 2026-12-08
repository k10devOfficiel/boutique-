<h1>Bienvenue !</h1>
<p class="muted">Crée le compte qui gérera la boutique. Cette page ne s'affiche qu'une seule fois : dès que le compte existe, elle disparaît.</p>
<form method="post" action="<?= admin_url('installation') ?>">
  <?= csrf_field() ?>
  <label class="field"><span>Ton nom</span><input name="nom" required maxlength="80" value="<?= e(old('nom')) ?>"></label>
  <label class="field"><span>Identifiant de connexion</span><input name="identifiant" required maxlength="60" autocomplete="username" value="<?= e(old('identifiant')) ?>"></label>
  <label class="field"><span>Mot de passe (8 caractères, lettres et chiffres)</span><input type="password" name="mot_de_passe" required minlength="8" autocomplete="new-password"></label>
  <label class="field"><span>Confirme le mot de passe</span><input type="password" name="confirmation" required minlength="8" autocomplete="new-password"></label>
  <button class="btn btn-block" type="submit">Créer mon compte</button>
</form>
