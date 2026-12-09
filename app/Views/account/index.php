<?php
$etapes = ['nouvelle' => 'Reçue', 'confirmee' => 'Confirmée', 'expediee' => 'En route', 'livree' => 'Livrée'];
$ordre = array_keys($etapes);
$prenom = explode(' ', $client['nom'])[0];
$enCours = array_filter($commandes, fn($c) => in_array($c['statut'], ['nouvelle', 'confirmee', 'expediee'], true));
$depense = array_sum(array_map(fn($c) => $c['statut'] === 'livree' ? (int) $c['total'] : 0, $commandes));
?>
<section class="page-head">
  <div class="container account-head">
    <div>
      <p class="eyebrow">Mon compte</p>
      <h1>Bonjour <?= e($prenom) ?></h1>
      <p class="page-sub"><?= e(tel_fr($client['telephone'])) ?>, client depuis <?= e(date_fr($client['created_at'], false)) ?></p>
    </div>
    <form method="post" action="<?= url('deconnexion') ?>">
      <?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit">Déconnexion</button>
    </form>
  </div>
</section>

<div class="container account">
  <div class="kpis">
    <div><strong><?= count($commandes) ?></strong><span>commande<?= count($commandes) > 1 ? 's' : '' ?></span></div>
    <div><strong><?= count($enCours) ?></strong><span>en cours</span></div>
    <div><strong><?= prix($depense, 'F') ?></strong><span>payés</span></div>
  </div>

  <?= \App\Core\View::partial('loyalty', ['info' => \App\Models\Account::fidelite((int) $client['id'])]) ?>

  <section>
    <h2 class="block-title">Mes commandes</h2>
    <?php if (!$commandes): ?>
      <div class="empty panel">
        <?= icon('bag', 40) ?>
        <h2>Pas encore de commande</h2>
        <p>Tes commandes et tes reçus apparaîtront ici.</p>
        <a class="btn" href="<?= url('boutique') ?>">Voir la boutique</a>
      </div>
    <?php endif; ?>
    <div class="orders">
      <?php foreach ($commandes as $c): $pos = array_search($c['statut'], $ordre, true); ?>
        <article class="order">
          <header class="order-top">
            <div>
              <strong><?= e($c['reference']) ?></strong>
              <small><?= date_fr($c['created_at']) ?>, <?= (int) $c['nb_articles'] ?> article<?= $c['nb_articles'] > 1 ? 's' : '' ?></small>
            </div>
            <span class="status status-<?= e($c['statut']) ?>"><?= statut_label($c['statut']) ?></span>
          </header>
          <?php if ($c['statut'] !== 'annulee'): ?>
            <ol class="steps-mini" aria-label="Avancement">
              <?php foreach ($etapes as $cle => $label): $i = array_search($cle, $ordre, true); ?>
                <li class="<?= $i <= $pos ? 'is-done' : '' ?>"><?= $label ?></li>
              <?php endforeach; ?>
            </ol>
          <?php endif; ?>
          <footer class="order-bottom">
            <div class="order-total"><span><?= $c['statut'] === 'livree' ? 'Payé' : ($c['statut'] === 'annulee' ? 'Annulée' : 'À payer à la livraison') ?></span><strong><?= prix($c['total']) ?></strong></div>
            <a class="btn btn-sm btn-ghost" href="<?= url('compte/recu/' . $c['reference']) ?>"><?= $c['statut'] === 'livree' ? 'Mon reçu' : 'Bon de commande' ?></a>
          </footer>
        </article>
      <?php endforeach; ?>
    </div>
  </section>

  <section id="infos" class="account-forms">
    <h2 class="block-title">Mes informations</h2>
    <form class="panel" method="post" action="<?= url('compte') ?>">
      <?= csrf_field() ?>
      <p class="panel-sub">Elles remplissent automatiquement ta prochaine commande.</p>
      <label class="field"><span>Nom et prénom</span><input name="nom" required maxlength="120" value="<?= e($client['nom']) ?>"></label>
      <label class="field"><span>Téléphone</span><input value="<?= e(tel_fr($client['telephone'])) ?>" disabled></label>
      <label class="field"><span>Zone de livraison habituelle</span>
        <select name="zone_id">
          <option value="">Aucune</option>
          <?php foreach ($zones as $z): ?><option value="<?= (int) $z['id'] ?>" <?= (int) $client['zone_id'] === (int) $z['id'] ? 'selected' : '' ?>><?= e($z['nom']) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label class="field"><span>Adresse ou point de repère</span><input name="adresse" maxlength="255" value="<?= e($client['adresse'] ?? '') ?>"></label>
      <button class="btn btn-block" type="submit">Enregistrer</button>
    </form>
    <form class="panel" method="post" action="<?= url('compte/mot-de-passe') ?>">
      <?= csrf_field() ?>
      <h3 class="panel-title">Mot de passe</h3>
      <label class="field"><span>Mot de passe actuel</span><input name="actuel" type="password" required autocomplete="current-password"></label>
      <label class="field"><span>Nouveau mot de passe</span><input name="nouveau" type="password" required minlength="6" autocomplete="new-password"></label>
      <button class="btn btn-dark btn-block" type="submit">Changer le mot de passe</button>
    </form>
  </section>
</div>
