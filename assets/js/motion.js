/**
 * Motion design de la boutique avec GSAP (gsap.com).
 * Règles suivies : arrivée lente (expo.out), sortie courte et nette (power3.in),
 * changement de couleur du fond en power2.inOut, titres qui apparaissent mot à mot avec un flou,
 * rien qui flotte ou clignote en boucle. Tout est coupé si l'utilisateur préfère moins d'animations.
 */
(() => {
  const gsap = window.gsap;
  if (!gsap) return; // GSAP absent : la page reste normale, rien n'est caché
  const calme = matchMedia('(prefers-reduced-motion: reduce)').matches;
  if (window.ScrollTrigger) gsap.registerPlugin(window.ScrollTrigger);
  if (window.SplitText) gsap.registerPlugin(window.SplitText);
  document.documentElement.classList.add('js-motion');

  // Filet de sécurité : si une animation ne part pas, tout redevient visible
  const toutMontrer = () => gsap.set('[data-reveal-grid] > *, [data-reveal-steps] > li, [data-reveal-cats] > *', { autoAlpha: 1 });
  if (calme) { toutMontrer(); }
  setTimeout(() => document.querySelectorAll('[data-reveal-grid] > *, [data-reveal-steps] > li, [data-reveal-cats] > *').forEach((el) => {
    if (getComputedStyle(el).visibility === 'hidden') gsap.set(el, { autoAlpha: 1, clearProps: 'transform,filter' });
  }), 4000);

  // ---------- Souris : boutons aimantés, cartes qui s'inclinent ----------
  if (!calme && matchMedia('(hover: hover) and (pointer: fine)').matches) {
    // « Voir » : une pastille qui suit la souris, seulement au-dessus d'un article
    const voir = document.createElement('div'); voir.className = 'voir-pastille'; voir.textContent = 'Voir';
    document.body.append(voir);
    gsap.set(voir, { xPercent: -50, yPercent: -50, scale: 0, autoAlpha: 0 });
    const vx = gsap.quickTo(voir, 'x', { duration: .35, ease: 'power3.out' }), vy = gsap.quickTo(voir, 'y', { duration: .35, ease: 'power3.out' });
    let surArticle = false;
    addEventListener('pointermove', (e) => { vx(e.clientX); vy(e.clientY); });
    document.addEventListener('pointerover', (e) => {
      const sur = !!e.target.closest('.card-media, .stage-item, .cat');
      if (sur === surArticle) return;
      surArticle = sur;
      gsap.to(voir, { scale: sur ? 1 : 0, autoAlpha: sur ? 1 : 0, duration: .3, ease: sur ? 'back.out(2)' : 'power2.in' });
    });

    // Boutons aimantés : ils suivent un peu la souris
    document.querySelectorAll('.btn-lg, .stage-nav button, .btn-light').forEach((b) => {
      const bx = gsap.quickTo(b, 'x', { duration: .4, ease: 'power3.out' }), by = gsap.quickTo(b, 'y', { duration: .4, ease: 'power3.out' });
      b.addEventListener('pointermove', (e) => { const r = b.getBoundingClientRect(); bx((e.clientX - r.left - r.width / 2) * .25); by((e.clientY - r.top - r.height / 2) * .35); });
      b.addEventListener('pointerleave', () => { bx(0); by(0); });
    });

    // Cartes produit : elles s'inclinent vers la souris, la photo glisse en sens inverse
    document.addEventListener('pointermove', (e) => {
      const media = e.target.closest?.('.card-media');
      if (!media) return;
      const r = media.getBoundingClientRect();
      const dx = (e.clientX - r.left) / r.width - .5, dy = (e.clientY - r.top) / r.height - .5;
      gsap.to(media, { rotationY: dx * 10, rotationX: -dy * 10, transformPerspective: 700, duration: .4, ease: 'power3.out', overwrite: 'auto' });
      gsap.to(media.querySelectorAll('img'), { x: -dx * 12, y: -dy * 12, duration: .4, ease: 'power3.out', overwrite: 'auto' });
    });
    document.addEventListener('pointerout', (e) => {
      const media = e.target.closest?.('.card-media');
      if (!media || media.contains(e.relatedTarget)) return;
      gsap.to(media, { rotationY: 0, rotationX: 0, duration: .6, ease: 'power3.out' });
      gsap.to(media.querySelectorAll('img'), { x: 0, y: 0, duration: .6, ease: 'power3.out' });
    });
  }

  // ---------- Titres : mot à mot, du flou au net ----------
  const titreMots = (el, delai = 0) => {
    if (calme || !window.SplitText) return null;
    const split = new window.SplitText(el, { type: 'words', wordsClass: 'w' });
    return gsap.from(split.words, { autoAlpha: 0, filter: 'blur(8px)', y: 8, duration: .5, ease: 'expo.out', stagger: .07, delay: delai });
  };

  // ---------- Vitrine de l'accueil ----------
  const stage = document.querySelector('[data-stage]');
  if (stage) {
    const slides = [...stage.querySelectorAll('[data-slide]')];
    const nom = stage.querySelector('[data-stage-name]');
    const cat = stage.querySelector('[data-stage-cat]');
    const prix = stage.querySelector('[data-stage-price]');
    const ancien = stage.querySelector('[data-stage-old]');
    const remise = stage.querySelector('[data-stage-off]');
    const index = stage.querySelector('[data-stage-index]');
    const lien = stage.querySelector('[data-stage-link]');
    const barre = stage.querySelector('[data-stage-bar]');
    const visuel = stage.querySelector('[data-stage-visual]');
    const DUREE = 5.5; // secondes par article
    const fcfa = (n) => Math.round(n).toLocaleString('fr-FR').replace(/ | /g, ' ') + ' F';
    let actuel = 0;
    let occupe = false;
    let minuteur = null;
    let tweenPrix = null;

    gsap.set(slides, { autoAlpha: 0 });
    gsap.set(slides[0], { autoAlpha: 1 });

    // Entrée de la page : titre mot à mot, puis l'article monte et se pose
    if (!calme) {
      titreMots(stage.querySelector('[data-split-title]'), .1);
      gsap.timeline({ delay: .15 })
        .from(stage.querySelector('.stage-eyebrow'), { autoAlpha: 0, y: 10, duration: .5, ease: 'expo.out' }, 0)
        .from(stage.querySelectorAll('.stage-sub, .stage-cta'), { autoAlpha: 0, y: 14, duration: .8, ease: 'expo.out', stagger: .08 }, .35)
        .from(slides[0], { yPercent: 18, scale: .82, autoAlpha: 0, filter: 'blur(10px)', duration: 1.3, ease: 'expo.out' }, .2)
        .from(stage.querySelectorAll('.stage-side > *'), { autoAlpha: 0, x: 16, duration: .7, ease: 'expo.out', stagger: .06 }, .55);
    }

    const majTextes = (s, i) => {
      const nouveau = +s.dataset.price;
      const depart = { v: parseInt(prix.textContent.replace(/\D/g, ''), 10) || nouveau };
      nom.textContent = s.dataset.name;
      cat.textContent = s.dataset.cat;
      ancien.textContent = s.dataset.old ? fcfa(+s.dataset.old) : '';
      remise.hidden = !+s.dataset.off;
      remise.textContent = '-' + s.dataset.off + ' %';
      index.textContent = String(i + 1).padStart(2, '0');
      lien.href = s.href;
      if (calme) { prix.textContent = fcfa(nouveau); return; }
      // Le prix défile jusqu'à sa nouvelle valeur
      tweenPrix?.kill();
      tweenPrix = gsap.to(depart, { v: nouveau, duration: .7, ease: 'power2.out',
        onUpdate: () => { prix.textContent = fcfa(depart.v); },
        onComplete: () => { prix.textContent = fcfa(nouveau); } }); // toujours le prix exact à la fin
      gsap.fromTo([cat, nom, ancien, remise], { autoAlpha: 0, filter: 'blur(6px)', y: 8 },
        { autoAlpha: 1, filter: 'blur(0px)', y: 0, duration: .5, ease: 'expo.out', stagger: .06, delay: .25 });
    };

    const aller = (i, sens = 1) => {
      if (occupe || i === actuel) return;
      occupe = true;
      const sortant = slides[actuel];
      const entrant = slides[i];
      sortant.setAttribute('aria-hidden', 'true'); sortant.tabIndex = -1;
      entrant.setAttribute('aria-hidden', 'false'); entrant.tabIndex = 0;
      actuel = i;
      majTextes(entrant, i);

      if (calme) {
        gsap.set(sortant, { autoAlpha: 0 }); gsap.set(entrant, { autoAlpha: 1 });
        stage.style.setProperty('--stage', entrant.dataset.color);
        occupe = false; relancer(); return;
      }
      gsap.timeline({ onComplete: () => { occupe = false; } })
        // 1. L'article actuel s'envole (sortie courte, qui accélère)
        .to(sortant, { yPercent: -22 * sens, xPercent: -10 * sens, scale: .62, rotation: -8 * sens, autoAlpha: 0, filter: 'blur(8px)', duration: .55, ease: 'power3.in' }, 0)
        // 2. Le fond prend la couleur du nouvel article
        .to(stage, { '--stage': entrant.dataset.color, duration: .7, ease: 'power2.inOut' }, .15)
        // 3. Le nouvel article arrive d'en bas à droite et se pose (arrivée longue)
        .fromTo(entrant,
          { xPercent: 36 * sens, yPercent: 26, scale: .38, rotation: 10 * sens, autoAlpha: 0, filter: 'blur(10px)' },
          { xPercent: 0, yPercent: 0, scale: 1, rotation: 0, autoAlpha: 1, filter: 'blur(0px)', duration: 1.15, ease: 'expo.out' }, .3);
      relancer();
    };

    const suivant = () => aller((actuel + 1) % slides.length, 1);
    const precedent = () => aller((actuel - 1 + slides.length) % slides.length, -1);

    // Défilement automatique avec barre de progression ; pause au survol et quand l'onglet est caché
    function relancer() {
      if (slides.length < 2) return;
      if (minuteur) minuteur.kill();
      minuteur = gsap.fromTo(barre, { scaleX: 0 }, { scaleX: 1, duration: DUREE, ease: 'none', onComplete: suivant });
      if (calme) minuteur.pause();
    }
    stage.querySelector('[data-stage-next]')?.addEventListener('click', suivant);
    stage.querySelector('[data-stage-prev]')?.addEventListener('click', precedent);
    stage.addEventListener('mouseenter', () => minuteur?.pause());
    stage.addEventListener('mouseleave', () => { if (!calme) minuteur?.resume(); });
    stage.addEventListener('focusin', () => minuteur?.pause());
    document.addEventListener('visibilitychange', () => (document.hidden ? minuteur?.pause() : !calme && minuteur?.resume()));
    stage.addEventListener('keydown', (e) => { if (e.key === 'ArrowRight') suivant(); if (e.key === 'ArrowLeft') precedent(); });

    // Glisser du doigt sur téléphone
    let x0 = null;
    visuel.addEventListener('pointerdown', (e) => { x0 = e.clientX; });
    visuel.addEventListener('pointerup', (e) => {
      if (x0 === null) return;
      const dx = e.clientX - x0; x0 = null;
      if (Math.abs(dx) > 40) { e.preventDefault(); dx < 0 ? suivant() : precedent(); }
    });
    visuel.addEventListener('click', (e) => { if (x0 === null && occupe) e.preventDefault(); });

    // L'article suit légèrement la souris (seulement quand on bouge : rien ne flotte tout seul)
    if (!calme && matchMedia('(pointer: fine)').matches) {
      const px = gsap.quickTo(visuel, 'x', { duration: .8, ease: 'power3.out' });
      const py = gsap.quickTo(visuel, 'y', { duration: .8, ease: 'power3.out' });
      stage.addEventListener('pointermove', (e) => {
        const r = stage.getBoundingClientRect();
        px(((e.clientX - r.left) / r.width - .5) * 24);
        py(((e.clientY - r.top) / r.height - .5) * 16);
      });
      stage.addEventListener('pointerleave', () => { px(0); py(0); });
    }
    relancer();
  }

  if (calme || !window.ScrollTrigger) return;
  const ST = window.ScrollTrigger;

  // Toutes les animations ci-dessous rejouent à chaque passage, en descendant comme en remontant.
  const REJOUE = 'restart reset restart reset'; // entrée, sortie, retour, sortie par le haut

  // ---------- Titres de section : mot à mot, du flou au net ----------
  document.querySelectorAll('[data-split-title]').forEach((t) => {
    if (t.closest('[data-stage]') || !window.SplitText) return;
    const split = new window.SplitText(t, { type: 'words', wordsClass: 'w' });
    gsap.timeline({ scrollTrigger: { trigger: t, start: 'top 90%', end: 'bottom top', toggleActions: REJOUE } })
      .from(split.words, { autoAlpha: 0, filter: 'blur(8px)', y: 10, duration: .6, ease: 'expo.out', stagger: .07 });
  });

  // ---------- Fiche produit : la photo se dévoile, les infos suivent ----------
  const galerie = document.querySelector('.product .gallery');
  if (galerie) {
    gsap.timeline({ delay: .05 })
      .fromTo(galerie, { clipPath: 'inset(6% 6% 6% 6% round 28px)', autoAlpha: 0 }, { clipPath: 'inset(0% 0% 0% 0% round 0px)', autoAlpha: 1, duration: 1.1, ease: 'expo.out', clearProps: 'clipPath' }, 0)
      .from(document.querySelectorAll('.product-info > :not(h1)'), { autoAlpha: 0, y: 16, duration: .8, ease: 'expo.out', stagger: .05, clearProps: 'transform' }, .2);
  }

  // ---------- Cartes produit : elles montent quand on descend, descendent quand on remonte ----------
  const entrer = (lot, sens) => gsap.fromTo(lot, { autoAlpha: 0, y: 46 * sens, filter: 'blur(6px)' },
    { autoAlpha: 1, y: 0, filter: 'blur(0px)', duration: .9, ease: 'expo.out', stagger: .07, overwrite: true });
  const sortir = (lot) => gsap.set(lot, { autoAlpha: 0, overwrite: true });
  document.querySelectorAll('[data-reveal-grid]').forEach((grille) => {
    ST.batch(grille.children, {
      start: 'top 94%', end: 'bottom 6%',
      onEnter: (lot) => entrer(lot, 1), onEnterBack: (lot) => entrer(lot, -1),
      onLeave: sortir, onLeaveBack: sortir,
    });
  });

  // ---------- Catégories : rideau qui se lève à chaque passage ----------
  document.querySelectorAll('[data-reveal-cats]').forEach((bloc) => {
    const cartes = [...bloc.children];
    gsap.timeline({ scrollTrigger: { trigger: bloc, start: 'top 88%', end: 'bottom 8%', toggleActions: REJOUE } })
      .fromTo(cartes, { autoAlpha: 1, clipPath: 'inset(100% 0% 0% 0% round 22px)' },
        { clipPath: 'inset(0% 0% 0% 0% round 22px)', duration: 1, ease: 'expo.out', stagger: .08 }, 0)
      .fromTo(cartes.map((c) => c.querySelector('img')), { scale: 1.25 }, { scale: 1, duration: 1.4, ease: 'expo.out', stagger: .08 }, 0);
  });

  // ---------- Comment commander : le trait se remplit avec le défilement et allume les étapes ----------
  document.querySelectorAll('[data-how]').forEach((bloc) => {
    const etapes = [...bloc.querySelectorAll('.how2-steps li')];
    const trait = bloc.querySelector('[data-how-fill]');
    ST.create({
      trigger: bloc.querySelector('.how2-steps'), start: 'top 70%', end: 'bottom 55%', scrub: .5,
      animation: gsap.fromTo(trait, { scaleY: 0 }, { scaleY: 1, ease: 'none' }),
      onUpdate: (st) => etapes.forEach((li, i) => li.classList.toggle('is-on', st.progress >= i / (etapes.length - 1) - .02)),
      onLeaveBack: () => etapes.forEach((li) => li.classList.remove('is-on')),
    });
  });

  // ---------- Bandeau promo : il s'ouvre en suivant le défilement ----------
  document.querySelectorAll('[data-flood]').forEach((bloc) => {
    gsap.fromTo(bloc, { clipPath: 'inset(8% 4% 8% 4% round 32px)' },
      { clipPath: 'inset(0% 0% 0% 0% round 0px)', ease: 'none', scrollTrigger: { trigger: bloc, start: 'top 95%', end: 'top 35%', scrub: .6 } });
  });

  // ---------- Vitrine : l'article recule doucement quand on descend (suit le défilement) ----------
  const vis = document.querySelector('[data-stage-visual]');
  if (vis) {
    gsap.to(vis.querySelectorAll('[data-slide] img'), { yPercent: 12, scale: .94, ease: 'none',
      scrollTrigger: { trigger: '[data-stage]', start: 'top top', end: 'bottom top', scrub: .4 } });
  }

  // ---------- Le look : la tenue se décompose puis le modèle se rhabille pièce par pièce ----------
  const look = document.querySelector('[data-look]');
  if (look) {
    const fig = look.querySelector('[data-look-figure]');
    const calque = (n) => fig.querySelector(`[data-layer="${n}"]`);
    const tag = (n) => look.querySelector(`[data-tag="${n}"]`);
    const item = (n) => look.querySelector(`[data-look-item="${n}"]`);
    const totalEl = look.querySelector('[data-look-total]');
    const totalMax = +totalEl.dataset.total;
    const prixDe = (n) => parseInt(item(n).querySelector('.look-price').textContent.replace(/\D/g, ''), 10) || 0;
    // Où chaque pièce s'éloigne pendant la décomposition (en % de la taille du modèle)
    const k = innerWidth < 900 ? .62 : 1; // sur téléphone les pièces restent dans l'écran
    const eclate = {
      haut: { xPercent: -78 * k, yPercent: -6, rotation: -12, scale: .92 },
      jean: { xPercent: 82 * k, yPercent: 4, rotation: 9, scale: .92 },
      baskets: { xPercent: -64 * k, yPercent: 8, rotation: -14, scale: 1.05 },
    };
    const ordre = ['baskets', 'jean', 'haut']; // on se rhabille par les pieds
    const compteur = { v: totalMax };
    const majTotal = () => { totalEl.textContent = Math.round(compteur.v).toLocaleString('fr-FR').replace(/ | /g, ' ') + ' F'; };

    const photo = calque('photo'), fantome = calque('fantome');
    const pieces = Object.keys(eclate).map(calque);
    const tl = gsap.timeline({
      defaults: { ease: 'power2.inOut' },
      scrollTrigger: { trigger: look, start: 'top top', end: '+=260%', pin: true, scrub: .6, anticipatePin: 1,
        onUpdate: (st) => {
          // La liste suit : une pièce est « posée » quand elle est revenue sur le modèle
          const p = st.progress;
          item('baskets').classList.toggle('is-on', p < .12 || p > .55);
          item('jean').classList.toggle('is-on', p < .12 || p > .72);
          item('haut').classList.toggle('is-on', p < .12 || p > .89);
        } },
    });
    // 1. Décomposition : la vraie photo s'efface, il reste le modèle en fantôme gris et les vêtements en couleur s'en détachent
    tl.set(pieces, { opacity: 0 }, 0)
      .set(pieces, { opacity: 1 }, .06)
      .to(fantome, { opacity: .22, duration: .1 }, .06)
      .to(photo, { opacity: 0, duration: .04 }, .06);
    Object.entries(eclate).forEach(([n, v], i) => {
      tl.to(calque(n), { ...v, duration: .2, ease: 'power3.inOut' }, .08 + i * .03)
        .fromTo(tag(n), { autoAlpha: 0, scale: .8, xPercent: -50, yPercent: -50, x: 0, y: 0 },
          { autoAlpha: 1, scale: 1, x: () => fig.offsetWidth * v.xPercent / 100 * .9, y: () => fig.offsetHeight * (n === 'haut' ? -.2 : n === 'jean' ? .08 : .4), duration: .16 }, .16 + i * .03);
    });
    tl.to(compteur, { v: 0, duration: .15, onUpdate: majTotal }, .1);
    // 2. Habillage : chaque pièce revient se poser pile à sa place, l'étiquette s'efface, le prix s'ajoute
    let cumul = 0;
    ordre.forEach((n, i) => {
      const t = .42 + i * .17;
      cumul += prixDe(n);
      const cible = cumul;
      tl.to(calque(n), { xPercent: 0, yPercent: 0, rotation: 0, scale: 1, duration: .15, ease: 'power3.out' }, t)
        .to(tag(n), { autoAlpha: 0, scale: .8, duration: .08 }, t + .02)
        .to(compteur, { v: cible, duration: .12, onUpdate: majTotal }, t + .04);
    });
    // 3. La vraie photo revient : le modèle est habillé, sans aucun raccord visible
    tl.to(photo, { opacity: 1, duration: .07 }, .93)
      .to(fantome, { opacity: 0, duration: .05 }, .97)
      .set(pieces, { opacity: 0 }, 1);

    // Souris : les calques bougent à des profondeurs différentes (effet de relief)
    if (matchMedia('(pointer: fine)').matches) {
      const prof = { fantome: 6, photo: 6, baskets: 14, jean: 18, haut: 24 };
      const suiveurs = Object.entries(prof).map(([n, d]) => [d, gsap.quickTo(calque(n), 'x', { duration: .7, ease: 'power3.out' }), gsap.quickTo(calque(n), 'y', { duration: .7, ease: 'power3.out' })]);
      const zone = look.querySelector('[data-look-stage]');
      zone.addEventListener('pointermove', (e) => {
        const r = zone.getBoundingClientRect();
        const dx = (e.clientX - r.left) / r.width - .5, dy = (e.clientY - r.top) / r.height - .5;
        suiveurs.forEach(([d, fx, fy]) => { fx(dx * d * 2); fy(dy * d * 1.4); });
      });
      zone.addEventListener('pointerleave', () => suiveurs.forEach(([, fx, fy]) => { fx(0); fy(0); }));
      // Survoler une pièce dans la liste la met en avant sur le modèle
      look.querySelectorAll('[data-look-item]').forEach((li) => {
        const n = li.dataset.lookItem;
        // seulement quand le modèle est au repos (habillé), pas pendant la séquence
        const auRepos = () => [0, 1].includes(Math.round(tl.scrollTrigger.progress * 1000) / 1000);
        li.addEventListener('pointerenter', () => {
          if (!auRepos()) return;
          gsap.to(photo, { opacity: 0, duration: .3 });
          gsap.to(fantome, { opacity: .22, duration: .3 });
          pieces.forEach((el) => gsap.to(el, { opacity: el === calque(n) ? 1 : 0, duration: .3 }));
        });
        li.addEventListener('pointerleave', () => {
          if (!auRepos()) return;
          gsap.to(photo, { opacity: 1, duration: .3 });
          gsap.to([fantome, ...pieces], { opacity: 0, duration: .3, delay: .25 });
        });
      });
    }
  }

  // ---------- Cartes : la grille se penche selon la vitesse du défilement ----------
  const grilles = gsap.utils.toArray('[data-reveal-grid]');
  if (grilles.length) {
    const penche = gsap.quickTo(grilles, 'skewY', { duration: .5, ease: 'power3.out' });
    ST.create({ onUpdate: (s) => penche(gsap.utils.clamp(-4, 4, s.getVelocity() / -400)) });
  }

  // ---------- Catégories : léger parallaxe des photos ----------
  gsap.utils.toArray('.cat img').forEach((img) => {
    gsap.fromTo(img, { yPercent: -6 }, { yPercent: 6, ease: 'none', scrollTrigger: { trigger: img.closest('.cat'), start: 'top bottom', end: 'bottom top', scrub: true } });
  });

  // ---------- En-tête : se cache quand on descend, revient quand on remonte ----------
  const entete = document.querySelector('.header');
  if (entete) {
    const montrer = gsap.quickTo(entete, 'yPercent', { duration: .35, ease: 'power3.out' });
    ST.create({ start: 120, end: 'max', onUpdate: (s) => montrer(s.direction === 1 && s.scroll() > 200 ? -100 : 0) });
  }
})();
