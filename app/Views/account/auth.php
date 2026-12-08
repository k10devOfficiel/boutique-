<?php
$inscription = $onglet === 'inscription';
$params = $retour === 'commande' ? ['retour' => 'commande'] : [];
?>
<div class="container auth">
  <div class="auth-card">
    <?php if ($retour === 'commande'): ?>
      <ol class="progress"><li class="is-done">Panier</li><li class="is-on">Compte</li><li>Livraison</li><li>WhatsApp</li></ol>
    <?php endif; ?>
    <h1><?= $inscription ? 'Créer mon compte' : 'Connexion' ?></h1>
    <p class="muted"><?= $inscription
        ? 'Une minute suffit. Tu retrouveras tes commandes et tes reçus à chaque visite.'
        : 'Connecte-toi avec ton numéro pour retrouver tes commandes et tes reçus.' ?></p>

    <div class="tabs" role="tablist">
      <a href="<?= url('connexion', $params) ?>" class="<?= $inscription ? '' : 'is-on' ?>" role="tab" aria-selected="<?= $inscription ? 'false' : 'true' ?>">J'ai un compte</a>
      <a href="<?= url('inscription', $params) ?>" class="<?= $inscription ? 'is-on' : '' ?>" role="tab" aria-selected="<?= $inscription ? 'true' : 'false' ?>">Nouveau client</a>
    </div>

    <form method="post" action="<?= url($inscription ? 'inscription' : 'connexion') ?>" class="auth-form">
      <?= csrf_field() ?>
      <input type="hidden" name="retour" value="<?= e($retour === 'commande' ? 'commande' : '') ?>">
      <?php if ($inscription): ?>
        <label class="field"><span>Nom et prénom</span><input name="nom" required maxlength="120" autocomplete="name" value="<?= e(old('nom')) ?>" placeholder="Ex. Awa Kouamé"></label>
      <?php endif; ?>
      <label class="field"><span>Numéro de téléphone (WhatsApp)</span><input name="telephone" type="tel" inputmode="tel" required maxlength="30" autocomplete="tel" value="<?= e(old('telephone')) ?>" placeholder="07 00 00 00 00"></label>
      <label class="field"><span>Mot de passe<?= $inscription ? ' (6 caractères minimum)' : '' ?></span>
        <span class="pass">
          <input name="mot_de_passe" type="password" required minlength="<?= $inscription ? 6 : 1 ?>" autocomplete="<?= $inscription ? 'new-password' : 'current-password' ?>">
          <button type="button" class="pass-toggle" data-pass-toggle aria-label="Afficher le mot de passe"><?= icon('eye', 18) ?></button>
        </span>
      </label>
      <button class="btn btn-lg btn-block" type="submit"><?= $inscription ? 'Créer mon compte' : 'Me connecter' ?><?= $retour === 'commande' ? ' et continuer' : '' ?></button>
    </form>

    <p class="auth-switch">
      <?php if ($inscription): ?>Déjà client ? <a href="<?= url('connexion', $params) ?>">Connecte-toi</a>
      <?php else: ?>Première commande ? <a href="<?= url('inscription', $params) ?>">Crée ton compte</a><?php endif; ?>
    </p>
    <p class="auth-help"><?= icon('lock', 15) ?> <span>Ton numéro sert uniquement à suivre tes commandes. Mot de passe oublié ? Écris-nous sur <a href="<?= e(whatsapp_link(setting('whatsapp'), 'Bonjour, j\'ai oublié le mot de passe de mon compte.')) ?>" target="_blank" rel="noopener">WhatsApp</a>.</span></p>
  </div>
</div>
