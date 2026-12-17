// Big M — tableau de bord de l'audience (Réglages Big M → Audience, inc/audience-admin.php).
// Dessiné à partir de window.bigmAudienceAdmin : chiffres clés comparés à la période d'avant,
// courbe interactive, provenances (détail dans un panneau, par l'API), appareils, rubriques,
// heures d'affluence, restaurants (tri, recherche), pages (recherche), emplacements.
(function () {
  'use strict';

  var C = window.bigmAudienceAdmin;
  var racine = document.getElementById('bigm-aud');
  if (!C || !racine) return;
  var D = C.donnees;
  var reduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // ---------------------------------------------------------------- Outils
  var esc = function (s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  };
  var nf = new Intl.NumberFormat('fr-FR');
  var nb = function (n) { return nf.format(Math.round(+n || 0)); };
  var nb1 = function (n) { return new Intl.NumberFormat('fr-FR', { maximumFractionDigits: 1 }).format(+n || 0); };
  var duree = function (s) {
    s = Math.round(+s || 0);
    if (!s) return '—';
    return s >= 60 ? Math.floor(s / 60) + ' min ' + String(s % 60).padStart(2, '0') + ' s' : s + ' s';
  };
  var pct = function (part, tout) { return tout ? Math.round(100 * part / tout) + ' %' : '—'; };
  var date = function (j, opts) {
    return new Date(j + 'T12:00:00').toLocaleDateString('fr-FR', opts || { day: 'numeric', month: 'short' });
  };
  var ecart = function (maintenant, avant, inverse) {
    if (!avant) return maintenant ? '<span class="bga-ecart is-neutre">nouveau</span>' : '';
    var p = Math.round(100 * (maintenant - avant) / avant);
    var hausse = p >= 0;
    var bon = inverse ? !hausse : hausse;
    return '<span class="bga-ecart ' + (p === 0 ? 'is-neutre' : bon ? 'is-hausse' : 'is-baisse') + '">'
      + (p === 0 ? '=' : hausse ? '▲' : '▼') + ' ' + Math.abs(p) + ' %</span>';
  };
  var chemin = function (c) { return c === '/' ? 'Accueil' : String(c).replace(/\/$/, ''); };
  var url = function (params) {
    var u = new URL(C.page, location.href);
    Object.keys(params).forEach(function (k) { if (params[k] !== '' && params[k] != null) u.searchParams.set(k, params[k]); });
    return u.toString();
  };

  var T = D.totaux, P = D.precedent;
  var aujourdhui = D.jours === 1;
  var periodes = [[1, 'Aujourd’hui'], [7, '7 jours'], [30, '30 jours'], [90, '3 mois'], [365, '12 mois']];
  var libPeriode = aujourdhui ? 'aujourd’hui' : 'du ' + date(D.debut, { day: 'numeric', month: 'long' }) + ' au ' + date(D.fin, { day: 'numeric', month: 'long', year: 'numeric' });
  var libAvant = 'du ' + date(P.debut, { day: 'numeric', month: 'long' }) + ' au ' + date(P.fin, { day: 'numeric', month: 'long' });

  // ------------------------------------------------------------- Mini-courbe
  var mini = function (valeurs) {
    if (valeurs.length < 2) return '';
    var max = Math.max.apply(null, valeurs.concat([1]));
    var l = 120, h = 34;
    var pts = valeurs.map(function (v, i) { return (i * l / (valeurs.length - 1)).toFixed(1) + ',' + (h - 2 - (v / max) * (h - 6)).toFixed(1); });
    return '<svg class="bga-mini" viewBox="0 0 ' + l + ' ' + h + '" preserveAspectRatio="none" aria-hidden="true">'
      + '<polyline points="0,' + h + ' ' + pts.join(' ') + ' ' + l + ',' + h + '" class="bga-mini__aire"/>'
      + '<polyline points="' + pts.join(' ') + '" class="bga-mini__ligne"/></svg>';
  };
  var serie = function (cle) {
    return aujourdhui ? (cle === 'vues' ? D.heures : []) : D.par_jour.map(function (j) { return j[cle]; });
  };

  // ------------------------------------------------------------------ Page
  var kpis = [
    { cle: 'visiteurs', titre: 'Visiteurs', valeur: nb(T.visiteurs), pied: aujourdhui ? 'personnes différentes' : nb(T.visiteurs / D.jours) + ' par jour en moyenne', e: ecart(T.visiteurs, P.visiteurs), s: serie('visiteurs') },
    { cle: 'visites', titre: 'Visites', valeur: nb(T.visites), pied: nb1(T.pages_par_visite) + ' pages par visite', e: ecart(T.visites, P.visites), s: serie('visites') },
    { cle: 'vues', titre: 'Pages vues', valeur: nb(T.vues), pied: 'toutes pages confondues', e: ecart(T.vues, P.vues), s: serie('vues') },
    { cle: 'duree', titre: 'Temps par visite', valeur: duree(T.duree_visite), pied: duree(T.duree_page) + ' par page', e: ecart(T.duree_visite, P.duree_visite), s: [] }
  ];

  var html = ''
    + '<header class="bga-tete">'
    + '<div><p class="bga-surtitre">Big M · Mesure d’audience</p><h2 class="bga-titre">Audience du site</h2>'
    + '<p class="bga-sous">Tous les visiteurs, cookies acceptés ou refusés · ' + esc(libPeriode) + '</p></div>'
    + '<div class="bga-outils"><nav class="bga-seg" aria-label="Période">'
    + periodes.map(function (p) {
      return '<a href="' + esc(url({ jours: p[0] })) + '"' + (p[0] === D.jours ? ' aria-current="page" class="is-actif"' : '') + '>' + esc(p[1]) + '</a>';
    }).join('')
    + '</nav><a class="bga-bouton" href="' + esc(C.export) + '"><span aria-hidden="true">⤓</span> Exporter (CSV)</a></div>'
    + '</header>'

    + '<section class="bga-kpis" aria-label="Chiffres clés">'
    + kpis.map(function (k) {
      return '<article class="bga-carte bga-kpi"><h3>' + esc(k.titre) + '</h3>'
        + '<p class="bga-kpi__valeur">' + esc(k.valeur) + '</p>'
        + '<p class="bga-kpi__pied">' + k.e + ' <span title="Comparé à la période ' + esc(libAvant) + '">' + esc(k.pied) + '</span></p>'
        + mini(k.s) + '</article>';
    }).join('')
    + '</section>'

    + '<section class="bga-carte bga-courbe" aria-labelledby="bga-courbe-titre">'
    + '<div class="bga-carte__tete"><h3 id="bga-courbe-titre">' + (aujourdhui ? 'Pages vues heure par heure' : 'Évolution') + '</h3>'
    + (aujourdhui ? '' : '<div class="bga-onglets" role="tablist" aria-label="Mesure affichée">'
      + [['visiteurs', 'Visiteurs'], ['visites', 'Visites'], ['vues', 'Pages vues']].map(function (o, i) {
        return '<button type="button" role="tab" data-mesure="' + o[0] + '" aria-selected="' + (i === 0) + '"' + (i ? ' tabindex="-1"' : '') + '>' + o[1] + '</button>';
      }).join('') + '</div>')
    + '</div><div class="bga-graphe" data-graphe tabindex="0" role="img"></div>'
    + '<p class="bga-aide">Survolez ou parcourez la courbe avec les flèches du clavier.</p></section>'

    + '<div class="bga-grille">'
    + '<section class="bga-carte" aria-labelledby="bga-src-titre"><div class="bga-carte__tete"><h3 id="bga-src-titre">D’où viennent les visites</h3></div>'
    + '<ul class="bga-barres bga-barres--clic" data-sources></ul>'
    + '<p class="bga-aide">Cliquez sur une source pour voir les pages où ses visiteurs sont arrivés.</p></section>'
    + '<section class="bga-carte" aria-labelledby="bga-app-titre"><div class="bga-carte__tete"><h3 id="bga-app-titre">Appareils</h3></div><div data-appareils></div></section>'
    + '<section class="bga-carte" aria-labelledby="bga-rub-titre"><div class="bga-carte__tete"><h3 id="bga-rub-titre">Rubriques les plus vues</h3></div><ul class="bga-barres" data-rubriques></ul></section>'
    + '</div>'

    + '<section class="bga-carte" aria-labelledby="bga-h-titre"><div class="bga-carte__tete"><h3 id="bga-h-titre">Heures d’affluence</h3><p class="bga-carte__note" data-pic></p></div><div class="bga-heures" data-heures></div></section>'

    + '<section class="bga-carte" aria-labelledby="bga-resto-titre"><div class="bga-carte__tete"><h3 id="bga-resto-titre">Restaurants</h3>'
    + '<label class="bga-recherche"><span class="screen-reader-text">Chercher un restaurant</span><input type="search" placeholder="Chercher un restaurant…" data-filtre="restos"></label></div>'
    + '<div class="bga-table-boite"><table class="bga-table" data-table="restos"><thead><tr>'
    + [['nom', 'Restaurant', 0], ['visiteurs', 'Visiteurs', 1], ['vues', 'Vues de la fiche', 1], ['duree', 'Temps moyen', 1], ['itineraire', 'Itinéraire', 1], ['appel', 'Appeler', 1], ['commande', 'Commander', 1], ['taux', 'Taux d’action', 1], ['source', 'Provenance principale', 0]].map(function (c) {
      return '<th scope="col"' + (c[2] ? ' class="num"' : '') + ' aria-sort="' + (c[0] === 'vues' ? 'descending' : 'none') + '"><button type="button" data-tri="' + c[0] + '">' + c[1] + '<span aria-hidden="true"></span></button></th>';
    }).join('')
    + '</tr></thead><tbody></tbody></table></div>'
    + '<p class="bga-aide">Visiteurs, temps et provenance : mesure sans cookie du site. Vues et clics : StoreLocatore (<a href="' + esc(C.restos) + '">tableau de bord des restaurants</a>). Taux d’action = clics ÷ vues de la fiche.</p></section>'

    + '<div class="bga-grille bga-grille--2">'
    + '<section class="bga-carte" aria-labelledby="bga-pages-titre"><div class="bga-carte__tete"><h3 id="bga-pages-titre">Pages les plus vues</h3>'
    + '<label class="bga-recherche"><span class="screen-reader-text">Chercher une page</span><input type="search" placeholder="Chercher une page…" data-filtre="pages"></label></div>'
    + '<ul class="bga-barres bga-barres--pages" data-pages></ul></section>'
    + '<section class="bga-carte" aria-labelledby="bga-emp-titre"><div class="bga-carte__tete"><h3 id="bga-emp-titre">Emplacements (bannières, partenaires)</h3></div>'
    + '<div class="bga-table-boite"><table class="bga-table"><thead><tr><th scope="col">Emplacement</th><th scope="col" class="num">Affichages</th><th scope="col" class="num">Clics</th><th scope="col" class="num">Taux de clic</th></tr></thead><tbody data-emplacements></tbody></table></div>'
    + '<p class="bga-aide">Chaque bannière des sliders est comptée quand elle est affichée et quand on clique dessus. Pour un autre bloc : attribut <code>data-bigm-pub="Nom"</code>.</p></section>'
    + '</div>'

    + '<p class="bga-legal">Mesure anonyme faite par le site lui-même, sans cookie ni adresse IP gardée : un visiteur n’est reconnu que le jour même (un habitué venu trois jours compte trois fois). Données gardées 13 mois.'
    + (C.depuis ? ' Mesure active depuis le ' + esc(date(C.depuis, { day: 'numeric', month: 'long', year: 'numeric' })) + '.' : '')
    + ' Comptes de l’équipe jamais comptés. <a href="' + esc(C.reglages) + '">Réglages</a> · opposition des visiteurs : code court <code>[bigm_audience_opposition]</code> dans la politique de confidentialité.</p>'

    + '<div class="bga-voile" data-voile hidden></div>'
    + '<aside class="bga-panneau" data-panneau role="dialog" aria-modal="true" aria-labelledby="bga-panneau-titre" hidden>'
    + '<div class="bga-panneau__tete"><h3 id="bga-panneau-titre" tabindex="-1">Provenance</h3><button type="button" class="bga-fermer" data-fermer aria-label="Fermer le détail">×</button></div>'
    + '<div class="bga-panneau__corps" data-panneau-corps></div></aside>';

  racine.insertAdjacentHTML('beforeend', html);
  var $ = function (sel) { return racine.querySelector(sel); };

  // ------------------------------------------------------- Courbe interactive
  var graphe = $('[data-graphe]');
  var bulle = document.createElement('div');
  bulle.className = 'bga-bulle';
  bulle.setAttribute('aria-hidden', 'true');
  bulle.hidden = true;
  graphe.appendChild(bulle);
  var mesure = 'visiteurs';
  var noms = { visiteurs: 'visiteurs', visites: 'visites', vues: 'pages vues' };
  var points = [];
  var actif = -1;

  var dessiner = function () {
    var donnees = aujourdhui
      ? D.heures.map(function (v, h) { return { lib: h + ' h', court: h + ' h', v: v }; })
      : D.par_jour.map(function (j) { return { lib: date(j.jour, { weekday: 'long', day: 'numeric', month: 'long' }), court: date(j.jour), v: j[mesure] }; });
    var L = Math.max(graphe.clientWidth, 300), H = 240, g = 44, d = 12, h = 14, b = 28;
    var max = Math.max.apply(null, donnees.map(function (x) { return x.v; }).concat([1]));
    // Graduations rondes : 4 pas de 1, 2, 2,5 ou 5 × 10^n.
    var brut = max / 4, puis = Math.pow(10, Math.floor(Math.log10(brut || 1)));
    var pasG = [1, 2, 2.5, 5, 10].map(function (f) { return f * puis; }).filter(function (v) { return v >= brut; })[0] || puis * 10;
    if (pasG < 1) pasG = 1;
    var plafond = pasG * 4;
    var x = function (i) { return g + (donnees.length < 2 ? (L - g - d) / 2 : i * (L - g - d) / (donnees.length - 1)); };
    var y = function (v) { return h + (H - h - b) * (1 - v / plafond); };
    points = donnees.map(function (p, i) { return { x: x(i), y: y(p.v), p: p }; });
    var s = '<svg class="bga-svg" viewBox="0 0 ' + L + ' ' + H + '" width="' + L + '" height="' + H + '" aria-hidden="true">';
    for (var k = 0; k <= 4; k++) {
      var vv = plafond * k / 4, yy = y(vv);
      s += '<line x1="' + g + '" x2="' + (L - d) + '" y1="' + yy + '" y2="' + yy + '" class="bga-svg__grille"/>'
        + '<text x="' + (g - 8) + '" y="' + (yy + 4) + '" class="bga-svg__axe" text-anchor="end">' + nb(vv) + '</text>';
    }
    var nbLib = Math.min(donnees.length, Math.max(2, Math.floor((L - g) / 70)));
    var pasL = Math.max(1, Math.ceil((donnees.length - 1) / Math.max(1, nbLib - 1)));
    for (var i = 0; i < donnees.length; i += pasL) {
      if (i > 0 && i !== donnees.length - 1 && x(donnees.length - 1) - x(i) < 64) continue;
      s += '<text x="' + x(i) + '" y="' + (H - 8) + '" class="bga-svg__axe" text-anchor="' + (i === 0 ? 'start' : 'middle') + '">' + esc(donnees[i].court) + '</text>';
    }
    if ((donnees.length - 1) % pasL) {
      s += '<text x="' + x(donnees.length - 1) + '" y="' + (H - 8) + '" class="bga-svg__axe" text-anchor="end">' + esc(donnees[donnees.length - 1].court) + '</text>';
    }
    if (aujourdhui) {
      var lb = Math.max(2, (L - g - d) / 24 - 4);
      points.forEach(function (pt) {
        s += '<rect x="' + (pt.x - lb / 2) + '" y="' + pt.y + '" width="' + lb + '" height="' + Math.max(0, H - b - pt.y) + '" rx="3" class="bga-svg__barre"/>';
      });
    } else {
      var ligne = points.map(function (pt) { return pt.x.toFixed(1) + ',' + pt.y.toFixed(1); }).join(' ');
      s += '<polygon points="' + x(0) + ',' + (H - b) + ' ' + ligne + ' ' + x(donnees.length - 1) + ',' + (H - b) + '" class="bga-svg__aire"/>'
        + '<polyline points="' + ligne + '" class="bga-svg__ligne' + (reduit ? '' : ' is-anime') + '"/>';
    }
    s += '<line class="bga-svg__repere" y1="' + h + '" y2="' + (H - b) + '" x1="0" x2="0" hidden/><circle class="bga-svg__point" r="5" cx="0" cy="0" hidden/></svg>';
    var total = donnees.reduce(function (a, p) { return a + p.v; }, 0);
    graphe.setAttribute('aria-label', (aujourdhui ? 'Pages vues heure par heure' : 'Évolution des ' + noms[mesure]) + ' ' + libPeriode + ' : ' + nb(total) + ' au total, au plus ' + nb(max) + ' en une ' + (aujourdhui ? 'heure' : 'journée') + '.');
    graphe.querySelectorAll('svg').forEach(function (n) { n.remove(); });
    graphe.insertAdjacentHTML('afterbegin', s);
    montrer(actif >= 0 && actif < points.length ? actif : -1);
  };
  var montrer = function (i) {
    actif = i;
    var svg = graphe.querySelector('svg');
    var repere = svg.querySelector('.bga-svg__repere'), point = svg.querySelector('.bga-svg__point');
    if (i < 0) { repere.setAttribute('hidden', ''); point.setAttribute('hidden', ''); bulle.hidden = true; return; }
    var pt = points[i];
    repere.removeAttribute('hidden'); repere.setAttribute('x1', pt.x); repere.setAttribute('x2', pt.x);
    if (aujourdhui) { point.setAttribute('hidden', ''); } else { point.removeAttribute('hidden'); point.setAttribute('cx', pt.x); point.setAttribute('cy', pt.y); }
    bulle.innerHTML = '<strong>' + nb(pt.p.v) + '</strong> ' + (aujourdhui ? 'pages vues' : noms[mesure]) + '<span>' + esc(pt.p.lib) + '</span>';
    bulle.hidden = false;
    var bx = Math.min(Math.max(pt.x - bulle.offsetWidth / 2, 0), graphe.clientWidth - bulle.offsetWidth);
    bulle.style.transform = 'translate(' + bx + 'px,' + Math.max(0, pt.y - bulle.offsetHeight - 14) + 'px)';
  };
  var proche = function (clientX) {
    var r = graphe.getBoundingClientRect(), xx = clientX - r.left, meilleur = 0;
    points.forEach(function (pt, i) { if (Math.abs(pt.x - xx) < Math.abs(points[meilleur].x - xx)) meilleur = i; });
    return meilleur;
  };
  graphe.addEventListener('pointermove', function (e) { montrer(proche(e.clientX)); });
  graphe.addEventListener('pointerleave', function () { if (document.activeElement !== graphe) montrer(-1); });
  graphe.addEventListener('blur', function () { montrer(-1); });
  graphe.addEventListener('focus', function () { if (actif < 0) montrer(points.length - 1); });
  graphe.addEventListener('keydown', function (e) {
    var i = actif < 0 ? points.length - 1 : actif;
    if (e.key === 'ArrowLeft') i = Math.max(0, i - 1);
    else if (e.key === 'ArrowRight') i = Math.min(points.length - 1, i + 1);
    else if (e.key === 'Home') i = 0;
    else if (e.key === 'End') i = points.length - 1;
    else return;
    e.preventDefault();
    montrer(i);
  });
  var onglets = racine.querySelectorAll('[data-mesure]');
  onglets.forEach(function (b, n) {
    b.addEventListener('click', function () {
      onglets.forEach(function (o) { o.setAttribute('aria-selected', String(o === b)); o.tabIndex = o === b ? 0 : -1; });
      mesure = b.getAttribute('data-mesure');
      dessiner();
    });
    b.addEventListener('keydown', function (e) {
      if (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft') return;
      var o = onglets[(n + (e.key === 'ArrowRight' ? 1 : onglets.length - 1)) % onglets.length];
      o.focus(); o.click();
    });
  });
  dessiner();
  var largeur = graphe.clientWidth;
  window.addEventListener('resize', function () { if (graphe.clientWidth !== largeur) { largeur = graphe.clientWidth; dessiner(); } });

  // ---------------------------------------------------------- Listes à barres
  var barre = function (lib, valeur, max, extra, attrs) {
    var w = max ? Math.max(1.5, 100 * valeur / max) : 0;
    var tag = attrs ? 'button type="button" ' + attrs : 'div';
    var fin = attrs ? 'button' : 'div';
    return '<li><' + tag + ' class="bga-barre"><span class="bga-barre__fond" style="width:' + w.toFixed(1) + '%"></span>'
      + '<span class="bga-barre__lib">' + esc(lib) + '</span><span class="bga-barre__val">' + esc(extra) + '</span></' + fin + '></li>';
  };
  var vide = '<li class="bga-vide">Pas encore de données sur cette période.</li>';

  var totSrc = D.sources.reduce(function (a, s) { return a + s.visites; }, 0);
  var maxSrc = D.sources.length ? D.sources[0].visites : 0;
  $('[data-sources]').innerHTML = D.sources.length ? D.sources.slice(0, 12).map(function (s) {
    var lib = s.source === 'direct' ? 'Accès direct (lien enregistré, appli, QR code)' : s.nom;
    return barre(lib, s.visites, maxSrc, nb(s.visites) + ' · ' + pct(s.visites, totSrc), 'data-source="' + esc(s.source) + '" aria-haspopup="dialog" title="Voir le détail"');
  }).join('') + (D.sources.length > 12 ? '<li class="bga-plus"><button type="button" data-plus-sources>Voir les ' + D.sources.length + ' sources</button></li>' : '') : vide;
  var plus = $('[data-plus-sources]');
  if (plus) plus.addEventListener('click', function () {
    $('[data-sources]').innerHTML = D.sources.map(function (s) {
      return barre(s.source === 'direct' ? 'Accès direct (lien enregistré, appli, QR code)' : s.nom, s.visites, maxSrc, nb(s.visites) + ' · ' + pct(s.visites, totSrc), 'data-source="' + esc(s.source) + '" aria-haspopup="dialog" title="Voir le détail"');
    }).join('');
  });

  var totApp = D.appareils.reduce(function (a, s) { return a + s.visiteurs; }, 0);
  var coul = { mobile: 'var(--bga-orange)', ordinateur: 'var(--bga-brun)', tablette: 'var(--bga-jaune)' };
  var nomApp = { mobile: 'Mobile', ordinateur: 'Ordinateur', tablette: 'Tablette' };
  $('[data-appareils]').innerHTML = totApp ? '<div class="bga-pile" role="img" aria-label="' + esc(D.appareils.map(function (a) { return (nomApp[a.appareil] || a.appareil) + ' ' + pct(a.visiteurs, totApp); }).join(', ')) + '">'
    + D.appareils.map(function (a) { return '<span style="width:' + (100 * a.visiteurs / totApp).toFixed(2) + '%;background:' + (coul[a.appareil] || '#999') + '"></span>'; }).join('')
    + '</div><ul class="bga-legende">' + D.appareils.map(function (a) {
      return '<li><span class="bga-pastille" style="background:' + (coul[a.appareil] || '#999') + '"></span>' + esc(nomApp[a.appareil] || a.appareil) + '<strong>' + pct(a.visiteurs, totApp) + '</strong><small>' + nb(a.visiteurs) + ' visiteurs</small></li>';
    }).join('') + '</ul>' : '<p class="bga-vide">Pas encore de données sur cette période.</p>';

  var maxRub = D.rubriques.length ? D.rubriques[0].vues : 0;
  $('[data-rubriques]').innerHTML = D.rubriques.length ? D.rubriques.map(function (r) { return barre(r.nom, r.vues, maxRub, nb(r.vues) + ' · ' + pct(r.vues, T.vues)); }).join('') : vide;

  // ------------------------------------------------------- Heures d'affluence
  var maxH = Math.max.apply(null, D.heures.concat([1]));
  var pic = D.heures.indexOf(maxH);
  $('[data-heures]').innerHTML = '<ol aria-label="Pages vues selon l’heure de la journée">' + D.heures.map(function (v, h) {
    return '<li title="' + h + ' h – ' + (h + 1) + ' h : ' + nb(v) + ' pages vues"' + (h === pic && v ? ' class="is-pic"' : '') + '><span class="bga-heures__barre" style="height:' + Math.max(2, 100 * v / maxH).toFixed(1) + '%"></span>'
      + '<span class="bga-heures__h" aria-hidden="true">' + (h % 3 === 0 ? h + ' h' : '') + '</span><span class="screen-reader-text">' + h + ' h : ' + nb(v) + ' pages vues</span></li>';
  }).join('') + '</ol>';
  $('[data-pic]').textContent = D.heures.some(Boolean) ? 'Pic à ' + pic + ' h' : '';

  // ------------------------------------------------------------- Restaurants
  var restos = D.restaurants.map(function (r) { r.taux = r.vues ? 100 * r.actions / r.vues : 0; return r; });
  var tri = { cle: 'vues', sens: -1 }, filtreResto = '';
  var plat = function (s) { return String(s).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase(); };
  var tbodyR = $('[data-table="restos"] tbody');
  var remplirRestos = function () {
    var l = restos.filter(function (r) { return !filtreResto || plat(r.nom).indexOf(filtreResto) >= 0; });
    l.sort(function (a, b) {
      var va = a[tri.cle], vb = b[tri.cle];
      return (typeof va === 'string' ? va.localeCompare(vb, 'fr') : va - vb) * tri.sens;
    });
    tbodyR.innerHTML = l.length ? l.map(function (r) {
      return '<tr><th scope="row"><a href="' + esc(r.url) + '" target="_blank" rel="noopener">' + esc(r.nom) + '</a></th>'
        + '<td class="num">' + nb(r.visiteurs) + '</td><td class="num">' + nb(r.vues) + '</td><td class="num">' + duree(r.duree) + '</td>'
        + '<td class="num">' + nb(r.itineraire) + '</td><td class="num">' + nb(r.appel) + '</td><td class="num">' + nb(r.commande) + '</td>'
        + '<td class="num"><span class="bga-taux" style="--t:' + Math.min(100, r.taux).toFixed(0) + '%">' + (r.vues ? nb1(r.taux) + ' %' : '—') + '</span></td>'
        + '<td>' + esc(r.source || '—') + '</td></tr>';
    }).join('') : '<tr><td colspan="9" class="bga-vide">' + (restos.length ? 'Aucun restaurant ne correspond.' : 'Pas encore de données sur cette période.') + '</td></tr>';
  };
  racine.querySelectorAll('[data-tri]').forEach(function (b) {
    b.addEventListener('click', function () {
      var cle = b.getAttribute('data-tri');
      tri = { cle: cle, sens: tri.cle === cle ? -tri.sens : (cle === 'nom' || cle === 'source' ? 1 : -1) };
      racine.querySelectorAll('[data-table="restos"] th').forEach(function (th) {
        th.setAttribute('aria-sort', th.contains(b) ? (tri.sens > 0 ? 'ascending' : 'descending') : 'none');
      });
      remplirRestos();
    });
  });
  $('[data-filtre="restos"]').addEventListener('input', function (e) { filtreResto = plat(e.target.value.trim()); remplirRestos(); });
  remplirRestos();

  // ------------------------------------------------------------------- Pages
  var maxPage = D.pages.length ? +D.pages[0].vues : 0;
  var remplirPages = function (f) {
    var l = D.pages.filter(function (p) { return !f || plat(p.chemin).indexOf(f) >= 0; }).slice(0, f ? 50 : 15);
    $('[data-pages]').innerHTML = l.length ? l.map(function (p) {
      return barre(chemin(p.chemin), +p.vues, maxPage, nb(p.vues) + (p.duree ? ' · ' + duree(p.duree) : ''));
    }).join('') : (D.pages.length ? '<li class="bga-vide">Aucune page ne correspond.</li>' : vide);
  };
  $('[data-filtre="pages"]').addEventListener('input', function (e) { remplirPages(plat(e.target.value.trim())); });
  remplirPages('');

  // ------------------------------------------------------------- Emplacements
  $('[data-emplacements]').innerHTML = D.emplacements.length ? D.emplacements.map(function (e) {
    return '<tr><th scope="row">' + esc(e.nom) + '</th><td class="num">' + nb(e.affichages) + '</td><td class="num">' + nb(e.clics) + '</td><td class="num">' + (e.affichages ? nb1(100 * e.clics / e.affichages) + ' %' : '—') + '</td></tr>';
  }).join('') : '<tr><td colspan="4" class="bga-vide">Pas encore de données sur cette période.</td></tr>';

  // ------------------------------------------------- Panneau d'une provenance
  var panneau = $('[data-panneau]'), voile = $('[data-voile]'), corps = $('[data-panneau-corps]');
  var titre = $('#bga-panneau-titre');
  var declencheur = null;
  var moteurs = ['direct', 'google', 'bing', 'yahoo', 'duckduckgo', 'ecosia', 'qwant'];
  var fermer = function () {
    panneau.classList.remove('is-ouvert');
    voile.classList.remove('is-ouvert');
    document.documentElement.classList.remove('bga-bloque');
    setTimeout(function () { panneau.hidden = true; voile.hidden = true; }, reduit ? 0 : 220);
    history.replaceState(null, '', url({ jours: D.jours }));
    if (declencheur && document.contains(declencheur)) declencheur.focus();
  };
  var ouvrir = function (source, bouton) {
    declencheur = bouton || null;
    panneau.hidden = false; voile.hidden = false;
    document.documentElement.classList.add('bga-bloque');
    requestAnimationFrame(function () { panneau.classList.add('is-ouvert'); voile.classList.add('is-ouvert'); });
    titre.textContent = 'Chargement…';
    corps.innerHTML = '<p class="bga-charge" role="status">Chargement du détail…</p>';
    titre.focus();
    history.replaceState(null, '', url({ jours: D.jours, source: source }));
    fetch(C.api + (C.api.indexOf('?') >= 0 ? '&' : '?') + 'source=' + encodeURIComponent(source) + '&jours=' + D.jours, { headers: { 'X-WP-Nonce': C.nonce }, credentials: 'same-origin' })
      .then(function (r) { if (!r.ok) throw new Error(r.status); return r.json(); })
      .then(function (d) {
        titre.textContent = 'Visites depuis ' + (d.source === 'direct' ? 'un accès direct' : d.nom);
        var maxA = d.arrivees.length ? d.arrivees[0].visites : 0;
        var maxO = d.origines.length ? d.origines[0].visites : 0;
        var h = '<div class="bga-panneau__chiffre"><strong>' + nb(d.visites) + '</strong> visites ' + esc(libPeriode) + '</div>'
          + '<h4>Pages d’arrivée sur le site</h4><ul class="bga-barres">'
          + (d.arrivees.length ? d.arrivees.slice(0, 30).map(function (a) { return barre(chemin(a.chemin), a.visites, maxA, nb(a.visites) + (a.duree ? ' · ' + duree(a.duree) : '')); }).join('') : vide) + '</ul>';
        if (moteurs.indexOf(d.source) < 0) {
          h += '<h4>Pages d’origine sur ' + esc(d.nom) + '</h4>';
          h += d.origines.length ? '<ul class="bga-barres bga-barres--liens">' + d.origines.slice(0, 30).map(function (o) {
            var w = maxO ? Math.max(1.5, 100 * o.visites / maxO) : 0;
            return '<li><a class="bga-barre" href="https://' + esc(o.referent) + '" target="_blank" rel="noopener noreferrer"><span class="bga-barre__fond" style="width:' + w.toFixed(1) + '%"></span><span class="bga-barre__lib">' + esc(o.referent) + '<span class="screen-reader-text"> (nouvel onglet)</span></span><span class="bga-barre__val">' + nb(o.visites) + '</span></a></li>';
          }).join('') + '</ul>' : '<p class="bga-vide">Aucune page d’origine connue'
            + (C.origine ? ' (enregistrées depuis le ' + esc(date(C.origine, { day: 'numeric', month: 'long' })) + ')' : '') + '. Les applis et les liens de campagne ne la transmettent pas.</p>';
        }
        h += '<p class="bga-aide">Page d’arrivée : la première page vue pendant la visite.</p>';
        corps.innerHTML = h;
      })
      .catch(function () {
        titre.textContent = 'Détail indisponible';
        corps.innerHTML = '<p class="bga-vide" role="alert">Le détail n’a pas pu être chargé. Rechargez la page et réessayez.</p>';
      });
  };
  racine.addEventListener('click', function (e) {
    var b = e.target.closest('[data-source]');
    if (b) { ouvrir(b.getAttribute('data-source'), b); return; }
    if (e.target.closest('[data-fermer]') || e.target === voile) fermer();
  });
  panneau.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { e.preventDefault(); fermer(); return; }
    if (e.key !== 'Tab') return;
    var f = panneau.querySelectorAll('a[href], button, [tabindex="0"]');
    if (!f.length) return;
    var premier = f[0], dernier = f[f.length - 1];
    if (e.shiftKey && (document.activeElement === premier || document.activeElement === titre)) { e.preventDefault(); dernier.focus(); }
    else if (!e.shiftKey && document.activeElement === dernier) { e.preventDefault(); premier.focus(); }
  });
  if (C.source) {
    var b0 = racine.querySelector('[data-source="' + (window.CSS && CSS.escape ? CSS.escape(C.source) : C.source) + '"]');
    ouvrir(C.source, b0);
  }
})();
