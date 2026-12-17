// Big M — mesure d'audience sans cookie (inc/audience.php).
// Une vue par page affichée, le temps passé dessus (onglet visible seulement), et les affichages
// et clics des emplacements [data-bigm-pub] (bannières, partenaires). Rien n'est écrit dans le
// navigateur, sauf le choix de ne pas être compté (bouton [bigm_audience_opposition]).
(function () {
  'use strict';

  var c = window.bigmAudience;
  var CLE_NON = 'bigm_audience_non';
  var refus = function () { try { return localStorage.getItem(CLE_NON) === '1'; } catch (e) { return false; } };

  // Bouton d'opposition (politique de confidentialité).
  document.querySelectorAll('[data-bigm-audience-opposition]').forEach(function (bloc) {
    var etat = bloc.querySelector('[data-etat]');
    var bouton = bloc.querySelector('[data-bouton]');
    var maj = function () {
      var non = refus();
      etat.textContent = non ? 'Vous n’êtes pas compté dans la mesure d’audience sur ce navigateur.' : 'La mesure d’audience anonyme du site est active sur ce navigateur.';
      bouton.textContent = non ? 'Être de nouveau compté' : 'Ne plus être compté';
    };
    bouton.addEventListener('click', function () {
      try { if (refus()) { localStorage.removeItem(CLE_NON); } else { localStorage.setItem(CLE_NON, '1'); } } catch (e) { /* navigation privée */ }
      maj();
    });
    maj();
  });

  if (!c || !c.url || refus() || !navigator.sendBeacon) return;

  var envoyer = function (donnees) {
    try { navigator.sendBeacon(c.url, new Blob([JSON.stringify(donnees)], { type: 'text/plain' })); } catch (e) { /* tant pis */ }
  };
  var hasard = function () {
    var o = new Uint8Array(8);
    (window.crypto || window.msCrypto).getRandomValues(o);
    return Array.prototype.map.call(o, function (x) { return ('0' + x.toString(16)).slice(-2); }).join('');
  };
  var utm = (location.search.match(/[?&]utm_source=([^&#]*)/) || [])[1] || '';

  var vue = '', visible = 0, depuis = 0, envoye = 0;
  var commencer = function () {
    vue = hasard();
    visible = 0;
    envoye = 0;
    depuis = document.visibilityState === 'visible' ? Date.now() : 0;
    envoyer({ t: 'vue', v: vue, p: location.pathname, ty: c.ty || '', o: c.o || 0, r: document.referrer || '', l: window.innerWidth || 0, u: decodeURIComponent(utm) });
  };
  // Temps passé : seulement onglet visible, envoyé quand la page est cachée ou quittée.
  var finir = function () {
    if (!vue) return;
    if (depuis) { visible += Date.now() - depuis; depuis = 0; }
    var s = Math.round(visible / 1000);
    if (s > envoye) { envoye = s; envoyer({ t: 'fin', v: vue, s: s }); }
  };
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'hidden') { finir(); } else if (vue && !depuis) { depuis = Date.now(); }
  });
  window.addEventListener('pagehide', finir);
  // Retour arrière depuis le cache du navigateur : une nouvelle vue.
  window.addEventListener('pageshow', function (e) { if (e.persisted) { commencer(); vuesEmplacements = {}; } });

  // Page préchargée par le navigateur : comptée seulement quand elle s'affiche vraiment.
  if (document.prerendering) {
    document.addEventListener('prerenderingchange', commencer, { once: true });
  } else {
    commencer();
  }

  // Emplacements : un affichage par page (moitié visible au moins 1 s), chaque clic.
  var vuesEmplacements = {}, enAttente = [], minuteur = 0;
  var vider = function () {
    if (enAttente.length) { envoyer({ t: 'affichage', e: enAttente }); enAttente = []; }
  };
  var noter = function (nom) {
    if (!nom || vuesEmplacements[nom]) return;
    vuesEmplacements[nom] = 1;
    enAttente.push(nom);
    clearTimeout(minuteur);
    minuteur = setTimeout(vider, 1500);
  };
  window.addEventListener('pagehide', vider);
  if ('IntersectionObserver' in window) {
    var chronos = new WeakMap();
    var obs = new IntersectionObserver(function (entrees) {
      entrees.forEach(function (e) {
        var el = e.target;
        if (e.isIntersecting && e.intersectionRatio >= 0.5 && document.visibilityState === 'visible') {
          if (!chronos.get(el)) { chronos.set(el, setTimeout(function () { noter(el.getAttribute('data-bigm-pub')); }, 1000)); }
        } else if (chronos.get(el)) {
          clearTimeout(chronos.get(el));
          chronos.delete(el);
        }
      });
    }, { threshold: [0, 0.5] });
    var suivre = function (racine) {
      (racine.querySelectorAll ? racine.querySelectorAll('[data-bigm-pub]') : []).forEach(function (el) {
        if (!el.__bigmPub) { el.__bigmPub = 1; obs.observe(el); }
      });
    };
    suivre(document);
    // Blocs ajoutés après coup (popup, fenêtres, sliders qui recopient leurs slides).
    new MutationObserver(function (m) {
      m.forEach(function (x) { x.addedNodes.forEach(function (n) { if (n.nodeType === 1) { if (n.hasAttribute('data-bigm-pub')) { suivre(n.parentNode); } else { suivre(n); } } }); });
    }).observe(document.documentElement, { childList: true, subtree: true });
  }
  document.addEventListener('click', function (e) {
    var el = e.target.closest && e.target.closest('[data-bigm-pub]');
    if (el && e.target.closest('a, button')) { envoyer({ t: 'clic', e: [el.getAttribute('data-bigm-pub')] }); }
  }, true);
})();
