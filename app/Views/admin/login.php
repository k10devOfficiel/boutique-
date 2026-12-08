<h1>Connexion</h1>
<form method="post" action="<?= admin_url('connexion') ?>">
  <?= csrf_field() ?>
  <label class="field"><span>Identifiant</span><input name="identifiant" required autocomplete="username" value="<?= e(old('identifiant')) ?>" autofocus></label>
  <label class="field"><span>Mot de passe</span><input type="password" name="mot_de_passe" required autocomplete="current-password"></label>
  <button class="btn btn-block" type="submit">Se connecter</button>
</form>
<p class="auth-back"><a href="<?= url() ?>">&larr; Retour à la boutique</a></p>
<?php clear_old(); ?>
