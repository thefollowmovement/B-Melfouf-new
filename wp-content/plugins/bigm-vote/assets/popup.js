// Big M — popup de la page d'accueil vers la page du vote (inc/popup.php).
// Montrée pendant le vote (dates lues dans le HTML : page en cache), après le bandeau des cookies,
// à qui n'a pas encore voté depuis ce navigateur, au plus une fois par jour (réglage « jours » ;
// 0 = une fois par visite).
(function () {
  'use strict';

  var modele = document.querySelector('template[data-bvp]');
  if (!modele || typeof HTMLDialogElement !== 'function') return;

  var CLE_VUE = 'bigm_vote_popup', CLE_CHOIX = 'bigm_vote_choix';
  var lire = function (stock, cle) { try { return window[stock].getItem(cle) || ''; } catch (e) { return ''; } };
  var ecrire = function (stock, cle, v) { try { window[stock].setItem(cle, v); } catch (e) { /* navigation privée */ } };

  var maintenant = Date.now();
  var debut = (+modele.dataset.debut || 0) * 1000;
  var fin = (+modele.dataset.fin || 0) * 1000;
  var jours = +modele.dataset.jours || 0;
  if ((debut && maintenant < debut) || (fin && maintenant >= fin)) return;
  if (lire('localStorage', CLE_CHOIX)) return; // a déjà voté
  if (jours > 0) {
    var vue = +lire('localStorage', CLE_VUE) || 0;
    if (vue && maintenant - vue < jours * 86400000) return;
  } else if (lire('sessionStorage', CLE_VUE)) {
    return;
  }

  var reduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var html = document.documentElement;
  var dialogue = null;

  var fermer = function () {
    if (!dialogue || !dialogue.open) return;
    dialogue.classList.remove('is-ouvert');
    html.classList.remove('bvp-ouvert');
    window.setTimeout(function () { dialogue.close(); }, reduit ? 0 : 220);
  };

  var ouvrir = function () {
    if (dialogue || html.classList.contains('bigm-cookies-ouvert')) return;
    // Une autre fenêtre est déjà ouverte (menu, fenêtre Commander…) : pas par-dessus.
    if (document.querySelector('dialog[open]')) return;
    dialogue = modele.content.firstElementChild.cloneNode(true);
    document.body.appendChild(dialogue);
    var img = dialogue.querySelector('img');
    var montrer = function () {
      if (dialogue.open) return;
      ecrire('localStorage', CLE_VUE, String(Date.now()));
      ecrire('sessionStorage', CLE_VUE, '1');
      dialogue.showModal();
      html.classList.add('bvp-ouvert');
      window.requestAnimationFrame(function () { window.requestAnimationFrame(function () { dialogue.classList.add('is-ouvert'); }); });
    };
    // L'affiche entière d'un coup : on attend qu'elle soit chargée (6 s au plus, sinon rien).
    var attente = window.setTimeout(function () { dialogue.remove(); }, 6000);
    var pret = function () { window.clearTimeout(attente); if (dialogue.isConnected) montrer(); };
    if (img.complete && img.naturalWidth) { pret(); } else {
      img.addEventListener('load', pret, { once: true });
      img.addEventListener('error', function () { window.clearTimeout(attente); dialogue.remove(); }, { once: true });
    }

    dialogue.querySelector('[data-bvp-fermer]').addEventListener('click', fermer);
    // Échap : même fermeture, avec l'animation.
    dialogue.addEventListener('cancel', function (e) { e.preventDefault(); fermer(); });
    // Clic sur le fond (hors de l'affiche).
    dialogue.addEventListener('click', function (e) { if (e.target === dialogue) fermer(); });
    dialogue.addEventListener('close', function () { html.classList.remove('bvp-ouvert'); });
  };

  // Après le bandeau des cookies, et une fois la page posée.
  var plusTard = function () { window.setTimeout(ouvrir, 1200); };
  if (html.classList.contains('bigm-cookies-ouvert')) {
    var o = new MutationObserver(function () {
      if (!html.classList.contains('bigm-cookies-ouvert')) { o.disconnect(); plusTard(); }
    });
    o.observe(html, { attributes: true, attributeFilter: ['class'] });
  } else if (document.readyState === 'complete') {
    plusTard();
  } else {
    window.addEventListener('load', plusTard, { once: true });
  }
})();
