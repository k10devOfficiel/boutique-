/* =====================================================================
   Ta Boutique : interactions de l'espace vendeur
   ===================================================================== */
(() => {
  // ---------- Thème clair ou sombre ----------
  document.querySelectorAll('[data-theme-toggle]').forEach((bouton) => bouton.addEventListener('click', () => {
    const racine = document.documentElement;
    const theme = racine.dataset.theme === 'dark' ? 'light' : 'dark';
    racine.dataset.theme = theme;
    try { localStorage.setItem('theme', theme); } catch (e) { /* navigation privée : le choix ne sera pas gardé */ }
  }));

  // ---------- Menu latéral sur téléphone ----------
  const menu = document.querySelector('[data-sidebar]');
  document.querySelector('[data-sidebar-open]')?.addEventListener('click', () => menu.classList.add('is-open'));
  document.querySelector('[data-sidebar-close]')?.addEventListener('click', () => menu.classList.remove('is-open'));

  // ---------- Confirmation avant une action importante ----------
  document.addEventListener('submit', (e) => {
    const message = e.target.dataset.confirm;
    if (message && !window.confirm(message)) e.preventDefault();
  }, true);

  // ---------- Lignes de tableau cliquables ----------
  document.querySelectorAll('[data-href]').forEach((ligne) => ligne.addEventListener('click', (e) => {
    if (!e.target.closest('a, button, form')) location.href = ligne.dataset.href;
  }));

  // ---------- Infobulles des graphiques ----------
  const bulle = document.querySelector('.chart-tip');
  if (bulle) {
    document.querySelectorAll('[data-tip]:not(.chart-tip)').forEach((el) => {
      el.addEventListener('mouseenter', () => { bulle.textContent = el.dataset.tip; bulle.hidden = false; });
      el.addEventListener('mousemove', (e) => { bulle.style.left = e.clientX + 'px'; bulle.style.top = e.clientY + 'px'; });
      el.addEventListener('mouseleave', () => { bulle.hidden = true; });
    });
  }

  // ---------- Variantes du produit ----------
  const variantes = document.querySelector('[data-variants]');
  if (variantes) {
    const modele = () => {
      const ligne = variantes.querySelector('[data-variant]').cloneNode(true);
      ligne.querySelectorAll('input').forEach((i) => { i.value = ''; });
      return ligne;
    };
    const ajouter = (taille = '', couleur = '', stock = '') => {
      const ligne = modele();
      const [t, c, s] = ligne.querySelectorAll('input');
      t.value = taille; c.value = couleur; s.value = stock;
      variantes.append(ligne);
      return ligne;
    };
    document.querySelector('[data-variant-add]')?.addEventListener('click', () => ajouter().querySelector('input').focus());
    variantes.addEventListener('click', (e) => {
      const b = e.target.closest('[data-variant-remove]');
      if (!b) return;
      if (variantes.querySelectorAll('[data-variant]').length > 1) b.closest('[data-variant]').remove();
      else b.closest('[data-variant]').querySelectorAll('input').forEach((i) => { i.value = ''; });
    });
    document.querySelector('[data-gen]')?.addEventListener('click', () => {
      const liste = (sel) => document.querySelector(sel).value.split(',').map((x) => x.trim()).filter(Boolean);
      const tailles = liste('[data-gen-tailles]');
      const couleurs = liste('[data-gen-couleurs]');
      const stock = document.querySelector('[data-gen-stock]').value || 0;
      if (!tailles.length) { alert('Indique au moins une taille.'); return; }
      // On garde les lignes déjà remplies et on ajoute les combinaisons manquantes
      const existantes = new Set([...variantes.querySelectorAll('[data-variant]')].map((l) => {
        const [t, c] = l.querySelectorAll('input');
        return (t.value + '|' + c.value).toLowerCase();
      }));
      variantes.querySelectorAll('[data-variant]').forEach((l) => { if (!l.querySelector('input').value) l.remove(); });
      (couleurs.length ? couleurs : ['']).forEach((c) => tailles.forEach((t) => {
        if (!existantes.has((t + '|' + c).toLowerCase())) ajouter(t, c, stock);
      }));
      if (!variantes.querySelector('[data-variant]')) ajouter();
    });
  }

  // ---------- Aperçu des photos avant envoi ----------
  const champPhotos = document.querySelector('[data-photo-input]');
  const apercu = document.querySelector('[data-photo-preview]');
  const zone = document.querySelector('[data-dropzone]');
  champPhotos?.addEventListener('change', () => {
    apercu.innerHTML = '';
    [...champPhotos.files].forEach((f) => {
      const img = document.createElement('img');
      img.src = URL.createObjectURL(f);
      img.alt = f.name;
      apercu.append(img);
    });
  });
  ['dragenter', 'dragover'].forEach((ev) => zone?.addEventListener(ev, () => zone.classList.add('is-over')));
  ['dragleave', 'drop'].forEach((ev) => zone?.addEventListener(ev, () => zone.classList.remove('is-over')));
})();
