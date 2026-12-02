/* Big M — Vote des Box.
   1. Trajet : le défilement de la page fait avancer le van sur la carte (Paris → Big M Chambéry
      → Tignes). Vu une fois, il ne s'affiche plus : la page s'ouvre sur le vote.
   2. Vote : un vote par navigateur, confirmé, envoyé à l'API ; décompte, compte à rebours et
      box gagnante viennent de l'API (la page est en cache, rien n'y dépend du visiteur). */
(function () {
  'use strict';

  var racine = document.querySelector('[data-bv]');
  if (!racine) { return; }

  var html = document.documentElement;
  var CLE_VU = 'bigm_vote_vu', CLE_ID = 'bigm_vote_id', CLE_CHOIX = 'bigm_vote_choix';
  var memoire = {};
  function lire(cle) {
    try { var v = window.localStorage.getItem(cle); return v === null ? (memoire[cle] || '') : v; } catch (e) { return memoire[cle] || ''; }
  }
  function ecrire(cle, valeur) {
    memoire[cle] = valeur;
    try { if (valeur === '') { window.localStorage.removeItem(cle); } else { window.localStorage.setItem(cle, valeur); } } catch (e) { /* navigation privée */ }
  }
  function borne(v, a, b) { return v < a ? a : (v > b ? b : v); }
  function lisse(u) { u = borne(u, 0, 1); return u * u * (3 - 2 * u); }
  function entre(a, b, u) { return a + (b - a) * u; }

  /* ------------------------------------------------------------------ trajet */

  var trajet = racine.querySelector('[data-bv-trajet]');
  var revoir = racine.querySelector('[data-bv-revoir]');
  var reduit = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  var majTrajet = null;

  function trajetVu() {
    if (lire(CLE_VU)) { return; }
    ecrire(CLE_VU, '1');
    if (revoir && !reduit) { revoir.hidden = false; }
  }

  function demarrerTrajet() {
    if (majTrajet) { majTrajet(true); return; }

    var scene = trajet.querySelector('.bv-scene');
    var svg = trajet.querySelector('[data-bv-carte]');
    var route = svg.querySelector('[data-bv-route]');
    var fait = svg.querySelector('[data-bv-fait]');
    var van = trajet.querySelector('[data-bv-van]');
    var caisse = van.querySelector('.bv-van__caisse');
    var roues = van.querySelectorAll('[data-bv-roue]');
    var colis = Array.prototype.slice.call(van.querySelectorAll('[data-bv-colis]'));
    var etapes = Array.prototype.slice.call(trajet.querySelectorAll('[data-bv-etape]'));
    var neige = trajet.querySelector('[data-bv-neige]');
    var fil = trajet.querySelector('[data-bv-fil]');
    var km = trajet.querySelector('[data-bv-km]');
    var reperes = Array.prototype.slice.call(trajet.querySelectorAll('[data-bv-repere]')).map(function (el) {
      return {
        el: el, x: +el.getAttribute('data-x'), y: +el.getAttribute('data-y'), zoom: +el.getAttribute('data-zoom'),
        grand: /--(depart|bigm|arrivee)/.test(el.className)
      };
    });
    var nombres = function (s) { return String(s).split(',').map(Number); };
    var centre = nombres(svg.getAttribute('data-centre'));
    var fr = nombres(svg.getAttribute('data-france'));
    var cham = nombres(svg.getAttribute('data-chambery'));

    // Part du tracé déjà parcourue à Chambéry.
    var L = route.getTotalLength();
    var tC = 0, dmin = Infinity, i, pt, d;
    for (i = 0; i <= 800; i++) {
      pt = route.getPointAtLength(L * i / 800);
      d = (pt.x - cham[0]) * (pt.x - cham[0]) + (pt.y - cham[1]) * (pt.y - cham[1]);
      if (d < dmin) { dmin = d; tC = i / 800; }
    }
    var KM_ARRET = 565, KM_TOTAL = 700;

    // Découpage du défilement : départ, route, arrêt à Chambéry, montée, arrivée.
    var P1 = 0.07, P2 = 0.50, P3 = 0.66, P4 = 0.93;
    var W = 0, H = 0, large = false, haut = 0, bas = 0, s0 = 1, cles = [];

    function mesurer() {
      W = scene.clientWidth; H = scene.clientHeight; large = W >= 900;
      haut = large ? 170 : 150;
      bas = large ? 60 : H * 0.36;
      s0 = Math.min(W * 0.94 / (fr[2] - fr[0]), (H - haut - bas) / (fr[3] - fr[1]));
      var m = Math.min(W, H);
      // Échelle (pixels par unité de carte) selon l'avancée du défilement.
      cles = [[0, s0], [0.03, s0], [0.17, m / 300], [0.38, m / 300], [0.50, m / 80], [0.66, m / 80], [0.76, m / 62], [1, m / 62]];
    }
    function echelle(p) {
      for (var k = 1; k < cles.length; k++) {
        if (p <= cles[k][0]) {
          var u = lisse((p - cles[k - 1][0]) / (cles[k][0] - cles[k - 1][0]));
          return Math.exp(entre(Math.log(cles[k - 1][1]), Math.log(cles[k][1]), u));
        }
      }
      return cles[cles.length - 1][1];
    }
    function avancee(p) {
      if (p <= P1) { return 0; }
      if (p < P2) { return tC * lisse((p - P1) / (P2 - P1)); }
      if (p <= P3) { return tC; }
      if (p < P4) { return tC + (1 - tC) * lisse((p - P3) / (P4 - P3)); }
      return 1;
    }

    var tAvant = -1, arret = 0, etapeLa = 0, prevu = false;

    function maj(force) {
      prevu = false;
      if (force === true) { mesurer(); }
      if (!W || !H) { mesurer(); if (!W || !H) { return; } }
      var cadre = trajet.getBoundingClientRect();
      var course = cadre.height - window.innerHeight;
      var p = course > 0 ? borne(-cadre.top / course, 0, 1) : 0;
      var t = avancee(p);
      var s = echelle(p);
      var pos = route.getPointAtLength(L * t);
      var devant = route.getPointAtLength(Math.min(L, L * t + 4));
      var derriere = route.getPointAtLength(Math.max(0, L * t - 4));

      // Caméra : vue de la France au départ, puis elle suit le van.
      var w = lisse((p - 0.03) / 0.13);
      var camX = entre(centre[0], pos.x, w), camY = entre(centre[1], pos.y, w);
      var fx = W * entre(0.5, large ? 0.6 : 0.5, w);
      var fy = haut + (H - haut - bas) * entre(0.5, large ? 0.56 : 0.5, w);
      svg.setAttribute('viewBox', (camX - fx / s).toFixed(2) + ' ' + (camY - fy / s).toFixed(2) + ' ' + (W / s).toFixed(2) + ' ' + (H / s).toFixed(2));
      svg.style.setProperty('--bv-u', (1 / s).toFixed(4));
      // Les sommets grossissent moins vite que la carte (une douzaine de pixels de loin, 70 de près).
      svg.style.setProperty('--bv-m', (1.05 * Math.pow(s, -0.4)).toFixed(4));
      fait.style.strokeDashoffset = (1000 * (1 - t)).toFixed(1);

      // Van : position, légère inclinaison selon la pente du tracé, roues.
      var vx = (pos.x - camX) * s + fx, vy = (pos.y - camY) * s + fy;
      var angle = Math.atan2(devant.y - derriere.y, devant.x - derriere.x) * 180 / Math.PI;
      van.style.transform = 'translate3d(' + vx.toFixed(1) + 'px,' + vy.toFixed(1) + 'px,0)';
      caisse.style.transform = 'translate(-50%,-62%) rotate(' + (borne(angle, -40, 70) * 0.1).toFixed(1) + 'deg)';
      var tour = 'rotate(' + (t * L * 16).toFixed(0) + ')';
      for (i = 0; i < roues.length; i++) { roues[i].setAttribute('transform', tour); }
      if (tAvant >= 0 && Math.abs(t - tAvant) > 0.00002) {
        van.classList.add('is-roule');
        window.clearTimeout(arret);
        arret = window.setTimeout(function () { van.classList.remove('is-roule'); }, 180);
      }
      tAvant = t;

      // Repères.
      var rapport = s / s0, largeurVan = van.offsetWidth;
      reperes.forEach(function (r) {
        var x = (r.x - camX) * s + fx, y = (r.y - camY) * s + fy;
        var vu = rapport >= r.zoom && x > -80 && x < W + 80 && y > haut - 60 && y < H + 40;
        r.el.style.transform = 'translate3d(' + x.toFixed(1) + 'px,' + y.toFixed(1) + 'px,0)';
        r.el.classList.toggle('is-vu', vu);
        if (r.grand) {
          r.el.classList.toggle('is-loin', rapport < 6);
          // Le van est dessus : le repère se range sous lui (au lieu de disparaître derrière).
          r.el.classList.toggle('is-sous', Math.abs(x - vx) < largeurVan * 0.75 && Math.abs(y - vy) < largeurVan * 0.42);
        }
      });

      // Arrêt à Chambéry : les box sortent du restaurant, puis montent dans le van.
      var q = borne((p - (P2 - 0.015)) / (P3 - P2), 0, 1);
      var pas = Math.min(86, W * 0.21), hauteurVan = van.offsetWidth * 0.48;
      colis.forEach(function (el, n) {
        var a = lisse((q - (0.10 + n * 0.09)) / 0.16), b = lisse((q - (0.80 + n * 0.02)) / 0.14);
        var k = a * (1 - b);
        var x = (n - (colis.length - 1) / 2) * pas * k;
        var y = -(hauteurVan + 44 + Math.sin((n + 0.5) / colis.length * Math.PI) * 26) * a * (1 - b * 0.82);
        el.style.transform = 'translate(calc(-50% + ' + x.toFixed(1) + 'px), calc(-50% + ' + y.toFixed(1) + 'px)) scale(' + k.toFixed(3) + ') rotate(' + ((n - (colis.length - 1) / 2) * 5 * k).toFixed(1) + 'deg)';
      });

      // Texte de l'étape, neige, fil et kilomètres.
      var e = p < 0.10 ? 0 : (p < 0.47 ? 1 : (p < 0.68 ? 2 : (p < 0.90 ? 3 : 4)));
      if (e !== etapeLa || force === true) {
        etapes.forEach(function (el, n) { el.classList.toggle('is-la', n === e); });
        etapeLa = e;
      }
      if (neige) { neige.style.opacity = lisse((p - 0.42) / 0.3).toFixed(2); }
      var parcouru = t <= tC ? KM_ARRET * t / tC : KM_ARRET + (KM_TOTAL - KM_ARRET) * (t - tC) / (1 - tC);
      if (km) { km.textContent = String(Math.round(parcouru)); }
      if (fil) { fil.style.transform = 'scaleX(' + (parcouru / KM_TOTAL).toFixed(4) + ')'; }

      if (p > 0.985) { trajetVu(); }
    }
    function demander() { if (!prevu) { prevu = true; window.requestAnimationFrame(maj); } }

    majTrajet = maj;
    window.addEventListener('scroll', demander, { passive: true });
    window.addEventListener('resize', function () { W = 0; demander(); });
    window.addEventListener('orientationchange', function () { W = 0; demander(); });
    maj(true);
  }

  var dejaVu = !!lire(CLE_VU);
  html.classList.toggle('bv-vu', dejaVu);
  if (trajet && !reduit) {
    if (!dejaVu) { demarrerTrajet(); }
    if (revoir) {
      revoir.hidden = !dejaVu;
      revoir.querySelector('button').addEventListener('click', function () {
        html.classList.remove('bv-vu');
        window.scrollTo(0, trajet.getBoundingClientRect().top + window.pageYOffset);
        demarrerTrajet();
      });
    }
  }
  Array.prototype.forEach.call(racine.querySelectorAll('[data-bv-passer]'), function (lien) {
    lien.addEventListener('click', trajetVu);
  });

  /* -------------------------------------------------------------------- vote */

  var api = racine.getAttribute('data-api') || '';
  var quand = racine.getAttribute('data-quand') || '';
  var message = racine.querySelector('[data-bv-message]');
  var total = racine.querySelector('[data-bv-total]');
  var partage = racine.querySelector('[data-bv-partage]');
  var gagnant = racine.querySelector('[data-bv-gagnant]');
  var gagnantTitre = racine.querySelector('[data-bv-gagnant-titre]');
  var reste = racine.querySelector('[data-bv-reste]');
  var compte = racine.querySelector('[data-bv-compte]');
  var boxes = {};
  Array.prototype.forEach.call(racine.querySelectorAll('[data-bv-box]'), function (el) {
    var defenseur = el.querySelector('.bv-inf__nom strong');
    boxes[el.getAttribute('data-bv-box')] = {
      el: el,
      nom: el.getAttribute('data-nom') || '',
      defenseur: defenseur ? defenseur.textContent : '',
      badge: el.querySelector('[data-bv-badge]'),
      action: el.querySelector('[data-bv-action]'),
      voter: el.querySelector('[data-bv-voter]'),
      confirmer: el.querySelector('[data-bv-confirmer]'),
      oui: el.querySelector('[data-bv-oui]'),
      resultat: el.querySelector('[data-bv-resultat]'),
      barre: el.querySelector('[data-bv-barre]'),
      pct: el.querySelector('[data-bv-pct]'),
      voix: el.querySelector('[data-bv-voix]')
    };
  });
  if (!api || !Object.keys(boxes).length) { return; }

  var etat = null, decalage = 0, envoi = false, dernierAppel = 0;

  function electeur() {
    var id = lire(CLE_ID);
    if (!id) {
      id = (window.crypto && window.crypto.randomUUID) ? window.crypto.randomUUID() : ('v' + Date.now().toString(36) + Math.random().toString(36).slice(2) + Math.random().toString(36).slice(2));
      ecrire(CLE_ID, id);
    }
    return id;
  }
  function appel(methode, corps) {
    dernierAppel = Date.now();
    var url = api + (api.indexOf('?') < 0 ? '?' : '&') + 'e=' + encodeURIComponent(electeur()) + '&_=' + dernierAppel;
    var options = { method: methode, credentials: 'omit', cache: 'no-store' };
    if (corps) { options.headers = { 'Content-Type': 'application/json' }; options.body = JSON.stringify(corps); }
    return window.fetch(url, options).then(function (r) {
      return r.json().then(function (d) { return { ok: r.ok, d: d }; });
    });
  }
  function dire(texte) { if (message) { message.textContent = texte; } }
  function nombre(n) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, ' '); }
  function fermerConfirmations() {
    Object.keys(boxes).forEach(function (id) { boxes[id].confirmer.hidden = true; boxes[id].voter.hidden = false; });
  }

  function appliquer(e) {
    etat = e;
    decalage = e.maintenant - Date.now() / 1000;
    var choix = e.choix || '';
    ecrire(CLE_CHOIX, choix);
    var aVote = choix !== '';
    var montrer = !!e.boxes && (aVote || e.termine);

    Object.keys(boxes).forEach(function (id) {
      var b = boxes[id];
      var gagne = e.termine && e.gagnants.indexOf(id) >= 0;
      b.el.classList.toggle('is-choix', choix === id);
      b.el.classList.toggle('is-gagnant', gagne);
      b.action.hidden = aVote || e.termine;
      b.resultat.hidden = !montrer;
      if (montrer && e.boxes[id]) {
        b.barre.style.width = e.boxes[id].pct + '%';
        b.pct.textContent = e.boxes[id].pct + ' %';
        b.voix.textContent = nombre(e.boxes[id].votes) + (e.boxes[id].votes > 1 ? ' votes' : ' vote');
      }
      var etiquette = gagne ? (e.gagnants.length > 1 ? 'Ex æquo' : 'La Box du peuple') : (choix === id ? 'Votre vote' : '');
      if (gagne && choix === id) { etiquette += ' · votre vote'; }
      b.badge.textContent = etiquette;
      b.badge.hidden = etiquette === '';
    });

    if (total) {
      total.hidden = !montrer;
      if (montrer) { total.textContent = nombre(e.total) + (e.total > 1 ? ' votes au total' : ' vote au total'); }
    }
    if (partage) { partage.hidden = !aVote || e.termine; }

    if (gagnant) {
      gagnant.hidden = !e.termine;
      if (e.termine) {
        var noms = e.gagnants.map(function (id) { return boxes[id] ? boxes[id].nom : ''; }).filter(Boolean);
        var texte = 'Aucun vote n’a été enregistré.';
        if (noms.length === 1) {
          var b1 = boxes[e.gagnants[0]];
          texte = 'La Box du peuple, c’est la ' + noms[0] + (b1 && b1.defenseur ? ', défendue par ' + b1.defenseur : '') + ' !';
        } else if (noms.length > 1) {
          texte = 'Égalité entre ' + noms.slice(0, -1).join(', ') + ' et ' + noms[noms.length - 1] + '.';
        }
        gagnantTitre.textContent = texte;
      }
    }
    if (compte && e.termine) { compte.hidden = true; }
    if (e.termine) {
      dire('');
    } else if (aVote) {
      dire(montrer ? 'Merci, votre vote est enregistré.' : 'Merci, votre vote est enregistré. Résultat ' + quand + '.');
    }
    rebours();
  }

  function charger() {
    return appel('GET').then(function (r) {
      if (r.ok) { appliquer(r.d); }
      return r;
    }).catch(function () {
      // Hors ligne : on garde au moins le rappel du vote déjà fait sur cet appareil.
      var local = lire(CLE_CHOIX);
      if (local && boxes[local] && !etat) {
        boxes[local].el.classList.add('is-choix');
        boxes[local].badge.textContent = 'Votre vote';
        boxes[local].badge.hidden = false;
        Object.keys(boxes).forEach(function (id) { boxes[id].action.hidden = true; });
      }
    });
  }

  function envoyer(id, deuxieme) {
    if (envoi && !deuxieme) { return; }
    envoi = true;
    var b = boxes[id];
    b.oui.disabled = true;
    b.oui.textContent = 'Envoi…';
    var fin = function () { envoi = false; b.oui.disabled = false; b.oui.textContent = 'Confirmer mon vote'; };
    appel('POST', { box: id, e: electeur(), jeton: etat ? etat.jeton : '', site: '' }).then(function (r) {
      if (r.ok) { fin(); fermerConfirmations(); appliquer(r.d); return; }
      var code = r.d && r.d.code;
      if (code === 'bigm_vote_jeton' && !deuxieme) {
        // Page ouverte depuis longtemps : nouveau jeton, puis second essai (2 s d'âge minimum).
        charger().then(function () { window.setTimeout(function () { envoyer(id, true); }, 2300); });
        return;
      }
      fin();
      if (r.d && r.d.data && r.d.data.etat) { fermerConfirmations(); appliquer(r.d.data.etat); }
      if (code !== 'bigm_vote_deja') { dire((r.d && r.d.message) || 'Le vote n’a pas pu être enregistré. Réessayez.'); }
    }).catch(function () {
      fin();
      dire('Pas de connexion : le vote n’a pas pu être envoyé. Réessayez.');
    });
  }

  racine.addEventListener('click', function (ev) {
    var cible = ev.target.closest ? ev.target.closest('[data-bv-voter],[data-bv-oui],[data-bv-non]') : null;
    if (!cible) { return; }
    var carte = cible.closest('[data-bv-box]');
    var id = carte ? carte.getAttribute('data-bv-box') : '';
    var b = boxes[id];
    if (!b) { return; }
    if (cible.hasAttribute('data-bv-voter')) {
      fermerConfirmations();
      dire('');
      b.voter.hidden = true;
      b.confirmer.hidden = false;
      b.oui.focus();
    } else if (cible.hasAttribute('data-bv-non')) {
      fermerConfirmations();
      b.voter.focus();
    } else {
      envoyer(id, false);
    }
  });

  if (partage) {
    partage.querySelector('button').addEventListener('click', function () {
      var lien = window.location.origin + window.location.pathname;
      var donnees = { title: racine.getAttribute('data-titre') || document.title, text: 'Je viens de voter pour la prochaine Box du peuple Big M. À toi de choisir !', url: lien };
      if (navigator.share) {
        navigator.share(donnees).catch(function () { /* partage annulé */ });
      } else if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(lien).then(function () { dire('Lien copié : collez-le dans un message.'); }, function () { dire(lien); });
      } else {
        dire(lien);
      }
    });
  }

  // Compte à rebours jusqu'au résultat (heure du serveur).
  function rebours() {
    if (!reste || !etat || !etat.fin || etat.termine) { if (reste) { reste.textContent = ''; } return; }
    var s = Math.floor(etat.fin - (Date.now() / 1000 + decalage));
    if (s <= 0) {
      reste.textContent = 'dans un instant';
      if (Date.now() - dernierAppel > 4000) { charger(); }
      return;
    }
    var j = Math.floor(s / 86400), h = Math.floor(s % 86400 / 3600), m = Math.floor(s % 3600 / 60), sec = s % 60;
    var deux = function (n) { return (n < 10 ? '0' : '') + n; };
    reste.textContent = 'dans ' + (j ? j + ' j ' + h + ' h ' + deux(m) + ' min' : (h ? h + ' h ' + deux(m) + ' min ' + deux(sec) + ' s' : m + ' min ' + deux(sec) + ' s'));
  }
  window.setInterval(rebours, 1000);

  // Suivi en direct : le décompte se rafraîchit tant que la page est à l'écran.
  window.setInterval(function () {
    if (document.visibilityState === 'visible' && etat && !etat.termine && etat.choix && !envoi) { charger(); }
  }, 30000);
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'visible' && Date.now() - dernierAppel > 15000) { charger(); }
  });

  charger();
})();
