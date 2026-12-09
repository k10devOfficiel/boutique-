/* =====================================================================
   Ta Boutique : interactions de la boutique
   ===================================================================== */
(() => {
  // ---------- Thème clair ou sombre ----------
  document.querySelectorAll('[data-theme-toggle]').forEach((bouton) => bouton.addEventListener('click', () => {
    const racine = document.documentElement;
    const theme = racine.dataset.theme === 'dark' ? 'light' : 'dark';
    racine.dataset.theme = theme;
    try { localStorage.setItem('theme', theme); } catch (e) { /* navigation privée : le choix ne sera pas gardé */ }
  }));

  const csrf = document.querySelector('meta[name="csrf"]')?.content || '';
  const prix = (n) => new Intl.NumberFormat('fr-FR').format(n).replace(/ | /g, ' ') + ' FCFA';

  // ---------- Petit message en bas de l'écran ----------
  const toast = document.querySelector('[data-toast]');
  let minuteur;
  function afficherToast(message, lien, erreur = false) {
    if (!toast) return;
    toast.innerHTML = '';
    const texte = document.createElement('span');
    texte.textContent = message;
    toast.append(texte);
    if (lien) {
      const a = document.createElement('a');
      a.href = lien.href;
      a.textContent = lien.texte;
      toast.append(a);
    }
    toast.classList.toggle('is-error', erreur);
    toast.hidden = false;
    clearTimeout(minuteur);
    minuteur = setTimeout(() => { toast.hidden = true; }, 4000);
  }

  function majCompteur(selecteur, n) {
    document.querySelectorAll(selecteur).forEach((el) => {
      el.textContent = n;
      el.hidden = n <= 0;
    });
  }

  async function envoyer(url, donnees) {
    const reponse = await fetch(url, {
      method: 'POST',
      headers: { 'X-Requested-With': 'fetch', 'X-CSRF-Token': csrf },
      body: donnees,
    });
    return reponse.json();
  }

  // ---------- En-tête : ombre au défilement, menu et recherche mobile ----------
  const header = document.querySelector('[data-header]');
  addEventListener('scroll', () => header?.classList.toggle('is-scrolled', scrollY > 8), { passive: true });

  const menu = document.querySelector('[data-menu]');
  document.querySelector('[data-menu-open]')?.addEventListener('click', () => { menu.hidden = false; });
  document.querySelector('[data-menu-close]')?.addEventListener('click', () => { menu.hidden = true; });
  menu?.addEventListener('click', (e) => { if (e.target === menu) menu.hidden = true; });

  const recherche = document.querySelector('[data-search-panel]');
  document.querySelector('[data-search-open]')?.addEventListener('click', () => {
    recherche.hidden = !recherche.hidden;
    if (!recherche.hidden) recherche.querySelector('input')?.focus();
  });

  // ---------- Afficher le mot de passe ----------
  document.querySelectorAll('[data-pass-toggle]').forEach((b) => b.addEventListener('click', () => {
    const champ = b.parentElement.querySelector('input');
    champ.type = champ.type === 'password' ? 'text' : 'password';
    b.setAttribute('aria-label', champ.type === 'password' ? 'Afficher le mot de passe' : 'Masquer le mot de passe');
  }));

  // ---------- Filtres du catalogue ----------
  const filtres = document.querySelector('[data-filters]');
  document.querySelector('[data-filters-open]')?.addEventListener('click', () => filtres.classList.add('is-open'));
  document.querySelector('[data-filters-close]')?.addEventListener('click', () => filtres.classList.remove('is-open'));
  // Sur ordinateur, les filtres s'appliquent dès qu'on clique
  document.querySelectorAll('[data-auto]').forEach((champ) => {
    champ.addEventListener('click', (e) => {
      // Un second clic sur un bouton radio déjà choisi le décoche
      if (champ.type === 'radio' && champ.dataset.wasChecked === '1') { champ.checked = false; }
      document.querySelectorAll(`[name="${champ.name}"]`).forEach((c) => { c.dataset.wasChecked = c.checked ? '1' : '0'; });
      if (matchMedia('(min-width: 960px)').matches) champ.form.submit();
    });
    champ.dataset.wasChecked = champ.checked ? '1' : '0';
  });

  // ---------- Galerie produit ----------
  document.querySelectorAll('[data-gallery]').forEach((galerie) => {
    const piste = galerie.querySelector('[data-track]');
    const vignettes = galerie.querySelectorAll('[data-thumb]');
    vignettes.forEach((v) => v.addEventListener('click', () => {
      piste.scrollTo({ left: piste.clientWidth * Number(v.dataset.thumb), behavior: 'smooth' });
    }));
    piste?.addEventListener('scroll', () => {
      const i = Math.round(piste.scrollLeft / piste.clientWidth);
      vignettes.forEach((v, j) => v.classList.toggle('is-on', i === j));
    }, { passive: true });
  });

  // ---------- Fiche produit : taille, couleur, stock, ajout au panier ----------
  document.querySelectorAll('[data-buy]').forEach((form) => {
    const stocks = JSON.parse(form.dataset.stocks || '{}');
    const bouton = form.querySelector('[data-add]');
    const info = form.querySelector('[data-stock-info]');
    const labelTaille = form.querySelector('[data-size-label]');
    const labelCouleur = form.querySelector('[data-color-label]');
    const quantite = form.querySelector('[data-qty-input]');

    const couleurChoisie = () => form.querySelector('input[name="couleur"]:checked')?.value ?? form.querySelector('input[name="couleur"]')?.value ?? '';
    const tailleChoisie = () => form.querySelector('input[name="taille"]:checked')?.value;

    function actualiser() {
      const couleur = couleurChoisie();
      // Tailles épuisées dans la couleur choisie
      form.querySelectorAll('input[name="taille"]').forEach((t) => {
        const s = stocks[`${t.value}|${couleur}`] ?? 0;
        t.closest('.size').classList.toggle('is-out', s <= 0);
        t.disabled = s <= 0;
        if (t.disabled && t.checked) t.checked = false;
      });
      if (labelCouleur) labelCouleur.textContent = couleur;
      const taille = tailleChoisie();
      if (!taille) {
        if (labelTaille) labelTaille.textContent = ': choisis ta taille';
        if (bouton) bouton.disabled = true; // RG4 : pas de taille, pas d'ajout
        info.textContent = '';
        info.className = 'stock-info';
        return;
      }
      const s = stocks[`${taille}|${couleur}`] ?? 0;
      if (labelTaille) labelTaille.textContent = ': ' + taille;
      if (bouton) bouton.disabled = s <= 0;
      if (quantite) { quantite.max = Math.min(20, s); if (+quantite.value > s) quantite.value = Math.max(1, s); }
      info.className = 'stock-info ' + (s <= 0 ? 'is-out' : s <= 3 ? 'is-low' : 'is-ok');
      info.textContent = s <= 0 ? 'Épuisé dans cette taille' : s <= 3 ? `Plus que ${s} en stock, dépêche-toi` : 'En stock, expédié sous 24 h';
    }
    form.addEventListener('change', actualiser);
    actualiser();

    form.querySelectorAll('[data-qty]').forEach((b) => b.addEventListener('click', () => {
      const max = +quantite.max || 20;
      quantite.value = Math.min(max, Math.max(1, (+quantite.value || 1) + Number(b.dataset.qty)));
    }));

    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      if (!tailleChoisie()) { afficherToast('Choisis une taille avant d\'ajouter l\'article.', null, true); return; }
      bouton.disabled = true;
      try {
        const r = await envoyer(form.action, new FormData(form));
        majCompteur('[data-cart-count]', r.count);
        const lienPanier = document.querySelector('a[aria-label="Mon panier"]')?.href;
        afficherToast(r.message, r.ok ? { href: lienPanier, texte: 'Voir le panier' } : null, !r.ok);
      } catch {
        form.submit();
      } finally {
        actualiser();
      }
    });
  });

  // ---------- Commande : livraison ou retrait, total en direct ----------
  const commande = document.querySelector('[data-checkout]');
  if (commande) {
    const sousTotal = +commande.dataset.sousTotal;
    const remise = +commande.dataset.remise;
    const seuil = +commande.dataset.seuil;
    const zone = commande.querySelector('[data-zone]');
    const champsLivraison = commande.querySelector('[data-delivery-fields]');
    const labelFrais = commande.querySelector('[data-frais-label]');
    const total = commande.querySelector('[data-total]');

    function recalculer() {
      const mode = commande.querySelector('[data-mode]:checked')?.value || 'livraison';
      champsLivraison.hidden = mode === 'retrait';
      zone.required = mode === 'livraison';
      let frais = 0;
      if (mode === 'retrait') {
        labelFrais.textContent = 'Gratuit';
      } else if (!zone.value) {
        labelFrais.textContent = 'Choisis ta zone';
      } else if (seuil > 0 && sousTotal - remise >= seuil) {
        labelFrais.textContent = 'Offerte';
      } else {
        frais = +zone.selectedOptions[0].dataset.frais;
        labelFrais.textContent = prix(frais);
      }
      total.textContent = prix(Math.max(0, sousTotal - remise) + frais);
    }
    commande.addEventListener('change', recalculer);
    recalculer();
  }

  // ---------- Confirmation : ouverture automatique de WhatsApp ----------
  const wa = document.querySelector('[data-wa-auto]');
  if (wa && !sessionStorage.getItem('wa-' + location.pathname)) {
    sessionStorage.setItem('wa-' + location.pathname, '1');
    setTimeout(() => { location.href = wa.href; }, 1500);
  }

  // ---------- Partager une image (photo de commande, statut d'un article) ----------
  // Téléphone (site en https) : menu Partager, on choisit WhatsApp puis la discussion ou « Mon statut ».
  // Sinon : on télécharge l'image et on explique comment la joindre.
  document.querySelectorAll('[data-share-img]').forEach((b) => b.addEventListener('click', async () => {
    const aide = b.closest('section, .panel, div')?.parentElement?.querySelector('[data-share-help]') || document.querySelector('[data-share-help]');
    try {
      const blob = await (await fetch(b.dataset.shareImg)).blob();
      const fichier = new File([blob], b.dataset.name, { type: 'image/jpeg' });
      if (navigator.canShare && navigator.canShare({ files: [fichier] })) {
        await navigator.share({ files: [fichier], text: b.dataset.text || '' });
        return;
      }
    } catch (err) { if (err.name === 'AbortError') return; }
    // Partage de fichier impossible (site sans https) : on envoie le LIEN sur WhatsApp.
    // La page liée déclare son image (og:image), WhatsApp l'affiche en grand dans la discussion.
    if (b.dataset.wa) { location.href = b.dataset.wa; return; }
    const a = document.createElement('a'); a.href = b.dataset.shareImg; a.download = b.dataset.name; a.click();
    if (aide) aide.hidden = false;
  }));

  // Les animations au défilement sont dans motion.js (GSAP).
})();
