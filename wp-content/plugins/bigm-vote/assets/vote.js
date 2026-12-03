/* Big M — Vote des Box.
   1. Trajet : le défilement de la page fait avancer la ligne de temps du trajet (trajet.js :
      Paris → panne → Big M Chambéry → Tignes). Vu une fois, il ne s'affiche plus : la page
      s'ouvre sur le vote.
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

  /* ----------------------------------------------------------------- attente */

  // Avant l'ouverture, la page n'est qu'un flyer et un compte à rebours. À zéro, elle se recharge
  // pour laisser la place au trajet et au vote.
  if (racine.hasAttribute('data-bv-attente')) {
    var apiAttente = racine.getAttribute('data-api') || '';
    var debut = +racine.getAttribute('data-debut') || 0;
    var titreRebours = racine.querySelector('[data-bv-rebours-sur]');
    var cases = {};
    ['j', 'h', 'm', 's'].forEach(function (cle) { cases[cle] = racine.querySelector('[data-bv-rebours-' + cle + ']'); });
    var avance = 0, parti = false;
    var deux = function (n) { return (n < 10 ? '0' : '') + n; };

    var ouvrir = function () {
      if (parti) { return; }
      parti = true;
      racine.classList.add('is-parti');
      if (titreRebours) { titreRebours.textContent = 'C’est parti !'; }
      // Une adresse jamais demandée : aucun cache ne peut rendre l'écran d'attente à sa place.
      var essais = +lire('bigm_vote_ouverture') || 0;
      ecrire('bigm_vote_ouverture', String(essais + 1));
      window.setTimeout(function () {
        var adresse = window.location.pathname + '?ouvert=' + Date.now();
        window.location.replace(adresse);
      }, essais < 3 ? 900 : 20000);
    };
    var tic = function () {
      var s = Math.ceil(debut - (Date.now() / 1000 + avance));
      if (s <= 0) { s = 0; }
      if (cases.j) { cases.j.textContent = deux(Math.floor(s / 86400)); }
      if (cases.h) { cases.h.textContent = deux(Math.floor(s % 86400 / 3600)); }
      if (cases.m) { cases.m.textContent = deux(Math.floor(s % 3600 / 60)); }
      if (cases.s) { cases.s.textContent = deux(s % 60); }
      racine.classList.toggle('is-bientot', s > 0 && s <= 60);
      if (s === 0 && debut) { verifier(); }
    };
    // L'heure du serveur fait foi (l'horloge du téléphone peut être fausse) : c'est lui qui ouvre.
    var enCours = false;
    var verifier = function () {
      if (enCours || parti || !apiAttente) { return; }
      enCours = true;
      window.fetch(apiAttente + (apiAttente.indexOf('?') < 0 ? '?' : '&') + '_=' + Date.now(), { credentials: 'omit', cache: 'no-store' })
        .then(function (r) { return r.json(); })
        .then(function (e) {
          enCours = false;
          avance = e.maintenant - Date.now() / 1000;
          if (e.debut) { debut = e.debut; }
          if (e.commence) { ouvrir(); } else { tic(); }
        })
        .catch(function () { enCours = false; });
    };
    tic();
    window.setInterval(tic, 1000);
    window.setInterval(verifier, 60000);
    document.addEventListener('visibilitychange', function () { if (document.visibilityState === 'visible') { verifier(); } });
    verifier();
    return;
  }
  // Page ouverte : l'adresse de rechargement de l'écran d'attente redevient l'adresse normale.
  if (/[?&]ouvert=/.test(window.location.search) && window.history.replaceState) {
    ecrire('bigm_vote_ouverture', '');
    window.history.replaceState(null, '', window.location.pathname + window.location.hash);
  }

  /* ------------------------------------------------------------------ trajet */

  var trajet = racine.querySelector('[data-bv-trajet]');
  var revoir = racine.querySelector('[data-bv-revoir]');
  var reduit = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
  var compo = null, cible = 0, courant = 0, enBoucle = false;

  function trajetVu() {
    if (lire(CLE_VU)) { return; }
    ecrire(CLE_VU, '1');
    if (revoir && !reduit) { revoir.hidden = false; }
  }

  // Part du trajet déjà défilée, de 0 à 1.
  function avancement() {
    var cadre = trajet.getBoundingClientRect();
    var course = cadre.height - window.innerHeight;
    return course > 0 ? borne(-cadre.top / course, 0, 1) : 0;
  }
  // La ligne de temps rattrape le défilement en douceur (elle ne saute pas d'une image à l'autre).
  function boucle() {
    var ecart = cible - courant;
    courant = Math.abs(ecart) < 0.012 ? cible : courant + ecart * 0.22;
    compo.aller(courant);
    if (courant > compo.duree * 0.985) { trajetVu(); }
    if (courant !== cible) { window.requestAnimationFrame(boucle); } else { enBoucle = false; }
  }
  function suivre(direct) {
    if (!compo) { return; }
    cible = avancement() * compo.duree;
    if (direct === true) { courant = cible; }
    if (!enBoucle) { enBoucle = true; window.requestAnimationFrame(boucle); }
  }

  function demarrerTrajet() {
    if (!window.bigmVoteTrajet || !window.gsap) {
      // Les scripts du trajet (GSAP, trajet.js) arrivent après celui-ci : on attend la fin du chargement.
      if (document.readyState !== 'complete') { window.addEventListener('load', demarrerTrajet, { once: true }); }
      return;
    }
    if (!compo) {
      compo = window.bigmVoteTrajet.construire(trajet.querySelector('[data-bv-scene]'), { interactif: true });
      window.addEventListener('scroll', suivre, { passive: true });
      var taille = 0;
      var remesurer = function () {
        window.clearTimeout(taille);
        taille = window.setTimeout(function () { compo.remesurer(avancement() * compo.duree); suivre(true); }, 120);
      };
      window.addEventListener('resize', remesurer);
      window.addEventListener('orientationchange', remesurer);
      // Les textes changent de hauteur quand les polices arrivent : la place de la carte aussi.
      if (document.fonts && document.fonts.ready) { document.fonts.ready.then(remesurer); }
    } else {
      compo.remesurer(avancement() * compo.duree);
    }
    suivre(true);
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
  var quandDebut = racine.getAttribute('data-quand-debut') || '';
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
      b.action.hidden = aVote || e.termine || e.commence === false;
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
    if (e.commence === false) {
      // Aperçu d'un administrateur avant l'ouverture.
      dire('Les votes ouvrent ' + quandDebut + '.');
    } else if (e.termine) {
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
