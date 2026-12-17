/* Big M — Vote des Box : le trajet, en composition HyperFrames.
   Une seule ligne de temps GSAP, en pause, de 40 secondes : Paris, la panne en Bourgogne, Lyon,
   l'arrêt chez Big M Chambéry, la montée, puis la piste de Tignes. Tout ce qui est à l'écran ne
   dépend que du temps : la page fait avancer la ligne de temps avec le défilement (vote.js), et
   HyperFrames la rend en vidéo image par image (ops/vote/film/).
   - rendre(t) : la caméra, le van, les repères et les skieurs, calculés à partir du temps ;
   - la ligne de temps : les gags (roue, vache, fumée, bulles, marmotte, bannière). */
(function () {
  'use strict';

  var D = 40;
  var T = { depart: 2.4, panne: 9.5, pop: 9.9, coup: 12.75, clac: 14.6, repart: 16.5, arret: 22.5, monte: 27.5, tignes: 33.5, piste: 33.9, ski: 34.7 };
  var DESCENTE = 3.2, ECART = 0.3;
  var KM_ARRET = 565, KM_TOTAL = 700;

  function borne(v, a, b) { return v < a ? a : (v > b ? b : v); }
  function lisse(u) { u = borne(u, 0, 1); return u * u * (3 - 2 * u); }
  function entre(a, b, u) { return a + (b - a) * u; }
  function rampe(t, a, b) { return lisse((t - a) / (b - a)); }
  function rebond(x) {
    x = borne(x, 0, 1);
    var n = 7.5625, d = 2.75;
    if (x < 1 / d) { return n * x * x; }
    if (x < 2 / d) { x -= 1.5 / d; return n * x * x + 0.75; }
    if (x < 2.5 / d) { x -= 2.25 / d; return n * x * x + 0.9375; }
    x -= 2.625 / d; return n * x * x + 0.984375;
  }
  function tous(racine, sel) { return Array.prototype.slice.call(racine.querySelectorAll(sel)); }
  function nombres(s) { return String(s).split(',').map(Number); }

  function construire(scene, options) {
    options = options || {};
    var gsap = window.gsap;
    var svg = scene.querySelector('[data-bv-carte]');
    var route = svg.querySelector('[data-bv-route]');
    var fait = svg.querySelector('[data-bv-fait]');
    var van = scene.querySelector('[data-bv-van]');
    var caisse = van.querySelector('[data-bv-van-caisse]');
    var roues = tous(caisse, '[data-bv-roue]');
    var roueAr = caisse.querySelector('[data-bv-roue-ar]');
    var colis = tous(van, '[data-bv-colis]');
    var etapes = tous(scene, '[data-bv-etape]');
    var hud = scene.querySelector('.bv-hud');
    var listeEtapes = scene.querySelector('.bv-etapes');
    var neige = scene.querySelector('[data-bv-neige]');
    var fil = scene.querySelector('[data-bv-fil]');
    var km = scene.querySelector('[data-bv-km]');
    var reperes = tous(scene, '[data-bv-repere]').map(function (el) {
      return {
        el: el, x: +el.getAttribute('data-x'), y: +el.getAttribute('data-y'), zoom: +el.getAttribute('data-zoom'),
        grand: /--(depart|bigm|arrivee)/.test(el.className)
      };
    });
    var vache = scene.querySelector('[data-bv-vache]');
    var vacheIn = vache.querySelector('[data-bv-vache-in]');
    var vacheTete = vache.querySelector('[data-bv-vache-tete]');
    var marmotte = scene.querySelector('[data-bv-marmotte]');
    var marmotteCorps = marmotte.querySelector('[data-bv-marmotte-corps]');
    var roueFolle = van.querySelector('[data-bv-roue-folle]');
    var fumees = tous(van, '[data-bv-fumee] i');
    var triangle = van.querySelector('[data-bv-triangle]');
    var piste = scene.querySelector('[data-bv-piste]');
    var skieurs = tous(piste, '[data-bv-skieur]').map(function (el) {
      return { el: el, dedans: el.querySelector('.bv-skieur__in'), nom: el.querySelector('[data-bv-skieur-nom]') };
    });
    var traces = tous(piste, '[data-bv-trace]');
    var svgTraces = piste.querySelector('[data-bv-traces]');
    var sapins = tous(piste, '[data-bv-sapin]');
    var portes = tous(piste, '[data-bv-porte]');
    var pisteVan = piste.querySelector('[data-bv-piste-van]');
    var panneau = piste.querySelector('[data-bv-panneau]');
    var banniere = piste.querySelector('[data-bv-banniere]');
    var pouf = piste.querySelector('[data-bv-pouf]');
    var bulles = {};
    tous(scene, '[data-bv-bulle]').forEach(function (b) { bulles[b.getAttribute('data-bv-bulle')] = b; });

    var centre = nombres(svg.getAttribute('data-centre'));
    var fr = nombres(svg.getAttribute('data-france'));
    var L = route.getTotalLength();
    function fraction(pt) {
      var mieux = 0, dmin = Infinity, i, p, d;
      for (i = 0; i <= 900; i++) {
        p = route.getPointAtLength(L * i / 900);
        d = (p.x - pt[0]) * (p.x - pt[0]) + (p.y - pt[1]) * (p.y - pt[1]);
        if (d < dmin) { dmin = d; mieux = i / 900; }
      }
      return mieux;
    }
    var tC = fraction(nombres(svg.getAttribute('data-chambery')));   // Chambéry
    var tP = fraction(nombres(svg.getAttribute('data-panne')));      // la panne
    var tM = entre(tC, fraction(nombres(svg.getAttribute('data-marmotte'))), 0.6);   // la marmotte
    var ptPanne = route.getPointAtLength(L * tP), ptMarmotte = route.getPointAtLength(L * tM);

    /* ---- le temps : où est le van, à quelle échelle est la carte ---- */

    function avancee(t) {
      if (t <= T.depart) { return 0; }
      if (t < T.panne) { return tP * lisse((t - T.depart) / (T.panne - T.depart)); }
      if (t <= T.repart) { return tP; }
      if (t < T.arret) { return tP + (tC - tP) * lisse((t - T.repart) / (T.arret - T.repart)); }
      if (t <= T.monte) { return tC; }
      if (t < T.tignes) { return tC + (1 - tC) * lisse((t - T.monte) / (T.tignes - T.monte)); }
      return 1;
    }
    // Moment où le van passe devant la marmotte.
    var tempsM = T.monte;
    while (tempsM < T.tignes && avancee(tempsM) < tM) { tempsM += 0.02; }

    // Début de chaque texte d'étape (le suivant le remplace).
    var ETAPES = [0, 2.6, T.panne - 0.2, T.repart + 0.1, T.arret - 0.3, T.monte + 0.1, T.tignes + 0.1];
    var W = 0, H = 0, large = false, haut = 0, bas = 0, s0 = 1, u = 13, cles = [], sPanne = 1, sMonte = 1;
    var Z = null, sk = 50, departSki = null, arrivees = [], yArrivee = 0, horizon = 0;

    function mesurer() {
      W = scene.clientWidth; H = scene.clientHeight; large = W >= 900;
      // Place prise en haut par le bandeau (logo, fil du trajet) et, sur écran étroit, en bas par le texte.
      haut = hud ? hud.offsetTop + hud.offsetHeight + 14 : 150;
      bas = 60;
      // La liste des textes a la hauteur du plus long : son bord haut est la limite de la carte.
      if (!large && listeEtapes) { bas = H - listeEtapes.offsetTop + 14; }
      u = van.offsetWidth / 10;
      s0 = Math.min(W * 0.94 / (fr[2] - fr[0]), (H - haut - bas) / (fr[3] - fr[1]));
      var m = Math.min(W, H), route0 = m / 300;
      sPanne = m / 170; sMonte = m / 62;
      // Échelle (pixels par unité de carte) selon le temps : vue d'ensemble, route, gros plans.
      cles = [[0, s0], [1.2, s0], [5.6, route0], [8.7, route0], [9.8, sPanne], [15.9, sPanne], [17.7, route0], [19.6, route0],
        [T.arret, m / 80], [T.monte, m / 80], [T.monte + 2.6, sMonte], [D, sMonte]];

      // La piste : zone libre entre le bandeau du haut et le texte du bas (à droite sur grand écran).
      Z = large ? { x0: W * 0.44, x1: W - 48, y0: haut + 6, y1: H - 70 } : { x0: 14, x1: W - 14, y0: haut + 4, y1: H - bas - 14 };
      Z.w = Z.x1 - Z.x0; Z.h = Z.y1 - Z.y0;
      horizon = Z.y0 + Z.h * 0.2;
      sk = borne(Z.w * 0.15, 44, 80);
      yArrivee = Z.y1 - 34;
      departSki = { x: Z.x0 + Z.w * 0.36, y: horizon + Z.h * 0.13 };
      arrivees = skieurs.map(function (s, i) { return Z.x0 + Z.w * (i + 0.5) / skieurs.length; });
    }

    function echelle(t) {
      for (var k = 1; k < cles.length; k++) {
        if (t <= cles[k][0]) {
          var v = lisse((t - cles[k - 1][0]) / (cles[k][0] - cles[k - 1][0]));
          return Math.exp(entre(Math.log(cles[k - 1][1]), Math.log(cles[k][1]), v));
        }
      }
      return cles[cles.length - 1][1];
    }

    // Posture du van : la roue qui manque, le « clac », le poids des box, les virages enneigés.
    function posture(t, roule) {
      var incline = 0, dy = Math.sin(t * 31) * 0.9 * roule;
      if (t > T.pop && t < T.clac + 0.7) {
        incline -= 7.5 * rebond((t - T.pop) / 0.5) * (1 - rampe(t, T.clac, T.clac + 0.16));
        if (t > T.clac) { dy -= Math.sin(borne((t - T.clac) / 0.5, 0, 1) * Math.PI) * 0.5 * u; }
      }
      var charge = T.arret - 0.3 + (T.monte - T.arret) * 0.9;
      if (t > charge - 0.35 && t < charge + 0.55) { dy += Math.sin(borne((t - charge + 0.35) / 0.9, 0, 1) * Math.PI) * 0.34 * u; }
      if (t > T.monte + 0.5 && t < T.tignes) {
        incline += Math.sin((t - T.monte) * 5.3) * 2.6 * rampe(t, T.monte + 0.5, T.monte + 1.5) * (1 - rampe(t, T.tignes - 0.8, T.tignes));
      }
      return [incline, dy];
    }

    /* ---- la piste ---- */

    function positionSkieur(i, uu) {
      uu = borne(uu, 0, 1);
      var onde = Math.sin(Math.PI * Math.pow(uu, 0.8));
      var x = entre(departSki.x + i * sk * 0.28, arrivees[i], lisse(uu)) + Math.sin(uu * Math.PI * 3.2 + i * 1.7) * Z.w * 0.17 * onde;
      var y = entre(departSki.y, yArrivee, uu * (1.55 - 0.55 * uu));
      return [borne(x, Z.x0 + sk * 0.5, Z.x1 - sk * 0.5), y];
    }
    var CHUTE = 2, CHUTE0 = 0.44, CHUTE1 = 0.6;   // le skieur n° 3 fait un tonneau à mi-pente

    function placerPiste() {
      piste.style.setProperty('--bv-horizon', horizon.toFixed(1) + 'px');
      piste.style.setProperty('--bv-sk', sk.toFixed(1) + 'px');
      svgTraces.setAttribute('viewBox', '0 0 ' + W + ' ' + H);
      traces.forEach(function (trace, i) {
        var d = '', n, p;
        for (n = 0; n <= 44; n++) { p = positionSkieur(i, n / 44); d += (n ? 'L' : 'M') + p[0].toFixed(1) + ' ' + p[1].toFixed(1); }
        trace.setAttribute('d', d);
      });
      var place = function (el, x, y) { el.style.left = x.toFixed(1) + 'px'; el.style.top = y.toFixed(1) + 'px'; };
      var sap = [[0.03, 0.02], [0.14, -0.03], [0.93, 0.0], [0.99, 0.2], [0.02, 0.46], [0.97, 0.62]];
      sapins.forEach(function (el, i) { place(el, Z.x0 + Z.w * sap[i % sap.length][0], horizon + Z.h * (0.08 + sap[i % sap.length][1])); });
      portes.forEach(function (el, i) {
        place(el, Z.x0 + Z.w * (i % 2 ? 0.7 : 0.28), entre(departSki.y, yArrivee, 0.22 + i * 0.17));
      });
      place(pisteVan, Z.x0 + Z.w * 0.17, horizon + Z.h * 0.085);
      place(panneau, Z.x0 + Z.w * 0.17, horizon + Z.h * 0.085);
      place(banniere, Z.x0 + Z.w * 0.5, yArrivee - sk * 1.5 - 54);
      var chute = positionSkieur(Math.min(CHUTE, skieurs.length - 1), 0.53);
      place(pouf, chute[0], chute[1]);
      place(bulles.oups, chute[0], chute[1] - sk * 1.15);
    }

    function rendreSkieurs(t) {
      skieurs.forEach(function (s, i) {
        var debut = T.ski + i * ECART;
        var uu = (t - debut) / DESCENTE;
        var p = positionSkieur(i, uu), q = positionSkieur(i, borne(uu, 0, 1) + 0.02);
        var penche = uu > 0 && uu < 1 ? borne((q[0] - p[0]) / sk * 34, -22, 22) : 0;
        var saut = 0, tour = 0;
        if (i === CHUTE && uu > CHUTE0 && uu < CHUTE1) {
          var v = (uu - CHUTE0) / (CHUTE1 - CHUTE0);
          tour = 360 * lisse(v); saut = Math.sin(Math.PI * v) * sk * 0.4;
        }
        if (uu >= 1) {
          var apres = t - debut - DESCENTE;
          saut = Math.abs(Math.sin(apres * 7)) * sk * 0.16 * Math.max(0, 1 - apres / 1.5);
        }
        var taille = entre(0.58, 1, borne(uu, 0, 1));
        s.el.style.transform = 'translate3d(' + p[0].toFixed(1) + 'px,' + (p[1] - saut).toFixed(1) + 'px,0)';
        s.el.style.opacity = rampe(uu, -0.07, 0).toFixed(2);
        s.el.style.zIndex = String(10 + Math.round(p[1]));
        s.dedans.style.transform = 'rotate(' + (penche + tour).toFixed(1) + 'deg) scale(' + taille.toFixed(3) + ')';
        if (traces[i]) { traces[i].style.strokeDashoffset = (1 - borne(uu, 0, 1)).toFixed(4); }
      });
    }

    /* ---- une image : tout l'écran à l'instant t ---- */

    var etapeLa = -1, tAvant = -1, fracAvant = 0;

    function rendre(t) {
      t = borne(t, 0, D);
      if (!W || !H) { mesurer(); if (!W || !H) { return; } }
      var f = avancee(t), s = echelle(t), i;
      var pos = route.getPointAtLength(L * f);
      var devant = route.getPointAtLength(Math.min(L, L * f + 4));
      var derriere = route.getPointAtLength(Math.max(0, L * f - 4));

      // Caméra : vue de la France au départ, puis elle suit le van.
      var w = rampe(t, 1.2, 5.2);
      var camX = entre(centre[0], pos.x, w), camY = entre(centre[1], pos.y, w);
      var fx = W * entre(0.5, large ? 0.6 : 0.5, w);
      var fy = haut + (H - haut - bas) * entre(0.5, large ? 0.56 : 0.5, w);
      svg.setAttribute('viewBox', (camX - fx / s).toFixed(2) + ' ' + (camY - fy / s).toFixed(2) + ' ' + (W / s).toFixed(2) + ' ' + (H / s).toFixed(2));
      svg.style.setProperty('--bv-u', (1 / s).toFixed(4));
      // Les sommets grossissent moins vite que la carte (une douzaine de pixels de loin, 70 de près).
      svg.style.setProperty('--bv-m', (1.05 * Math.pow(s, -0.4)).toFixed(4));
      fait.style.strokeDashoffset = (1000 * (1 - f)).toFixed(1);
      var surCarte = function (x, y) { return [(x - camX) * s + fx, (y - camY) * s + fy]; };

      // Van : position, inclinaison (pente du tracé quand il roule, gags), roues.
      var v = surCarte(pos.x, pos.y), vx = v[0], vy = v[1];
      var roule = borne(Math.abs(avancee(t + 0.05) - avancee(t - 0.05)) * 260, 0, 1);
      var angle = Math.atan2(devant.y - derriere.y, devant.x - derriere.x) * 180 / Math.PI;
      var pose = posture(t, roule);
      van.style.transform = 'translate3d(' + vx.toFixed(1) + 'px,' + vy.toFixed(1) + 'px,0)';
      caisse.style.transform = 'translate(-50%,-62%) rotate(' + (borne(angle, -40, 70) * 0.1 * roule + pose[0]).toFixed(2) + 'deg) translateY(' + pose[1].toFixed(1) + 'px)';
      var tourRoue = 'rotate(' + (f * L * 16).toFixed(0) + ')';
      for (i = 0; i < roues.length; i++) { roues[i].setAttribute('transform', tourRoue); }
      roueAr.style.opacity = t >= T.pop && t < T.clac ? '0' : '1';

      // Repères.
      var rapport = s / s0;
      reperes.forEach(function (r) {
        var p = surCarte(r.x, r.y);
        var vu = rapport >= r.zoom && p[0] > -80 && p[0] < W + 80 && p[1] > haut - 60 && p[1] < H + 40;
        r.el.style.transform = 'translate3d(' + p[0].toFixed(1) + 'px,' + p[1].toFixed(1) + 'px,0)';
        r.el.classList.toggle('is-vu', vu);
        if (r.grand) {
          r.el.classList.toggle('is-loin', rapport < 6);
          // Le van est dessus : le repère se range sous lui (au lieu de disparaître derrière).
          r.el.classList.toggle('is-sous', Math.abs(p[0] - vx) < u * 7.5 && Math.abs(p[1] - vy) < u * 4.2);
        }
      });

      // La vache attend au bord de la route, là où le van tombe en panne ; la marmotte, dans la montée.
      var pv = surCarte(ptPanne.x + 10.6 * u / sPanne, ptPanne.y + 1.56 * u / sPanne);
      vache.style.transform = 'translate3d(' + pv[0].toFixed(1) + 'px,' + pv[1].toFixed(1) + 'px,0)';
      vache.style.opacity = (rampe(t, T.panne - 2.2, T.panne - 1.4) * (1 - rampe(t, T.repart + 1.6, T.repart + 2.4))).toFixed(2);
      var pm = surCarte(ptMarmotte.x, ptMarmotte.y - 5.2 * u / sMonte);
      marmotte.style.transform = 'translate3d(' + pm[0].toFixed(1) + 'px,' + pm[1].toFixed(1) + 'px,0)';
      marmotte.style.opacity = (rampe(t, tempsM - 1.6, tempsM - 1.2) * (1 - rampe(t, tempsM + 2, tempsM + 2.5))).toFixed(2);

      // Arrêt à Chambéry : les box sortent du restaurant, puis montent dans le van.
      var q = borne((t - (T.arret - 0.3)) / (T.monte - T.arret), 0, 1);
      var pas = Math.min(86, W * 0.21), hauteurVan = u * 4.8;
      colis.forEach(function (el, n) {
        var a = lisse((q - (0.10 + n * 0.09)) / 0.16), b = lisse((q - (0.80 + n * 0.02)) / 0.14);
        var k = a * (1 - b);
        var x = (n - (colis.length - 1) / 2) * pas * k;
        // Les box volent au-dessus du van, sans passer sous le bandeau du haut quand la place manque.
        var y = -(Math.min(hauteurVan + 44, Math.max(hauteurVan + 8, vy - haut - 64)) + Math.sin((n + 0.5) / colis.length * Math.PI) * 26) * a * (1 - b * 0.82);
        el.style.transform = 'translate(calc(-50% + ' + x.toFixed(1) + 'px), calc(-50% + ' + y.toFixed(1) + 'px)) scale(' + k.toFixed(3) + ') rotate(' + ((n - (colis.length - 1) / 2) * 5 * k).toFixed(1) + 'deg)';
      });

      // Texte de l'étape, neige, fil et kilomètres.
      var e = 0;
      while (e < ETAPES.length - 1 && t >= ETAPES[e + 1]) { e++; }
      e = Math.min(e, etapes.length - 1);
      if (e !== etapeLa) {
        etapes.forEach(function (el, n) { el.classList.toggle('is-la', n === e); });
        etapeLa = e;
      }
      if (neige) { neige.style.opacity = rampe(t, 20, 29).toFixed(2); }
      var parcouru = f <= tC ? KM_ARRET * f / tC : KM_ARRET + (KM_TOTAL - KM_ARRET) * (f - tC) / (1 - tC);
      if (km) { km.textContent = String(Math.round(parcouru)); }
      if (fil) { fil.style.transform = 'scaleX(' + (parcouru / KM_TOTAL).toFixed(4) + ')'; }

      if (t > T.piste - 0.2) { rendreSkieurs(t); }
      tAvant = t; fracAvant = f;
    }

    /* ---- la ligne de temps : les gags ---- */

    var tl = null, etat = { t: 0 };
    var animes = [roueFolle, triangle, vacheIn, vacheTete, marmotteCorps, piste, banniere, pouf].concat(fumees).concat(etapes)
      .concat(Object.keys(bulles).map(function (k) { return bulles[k]; }))
      .concat(skieurs.map(function (s) { return s.nom; }).filter(Boolean));

    function batir() {
      tl = gsap.timeline({ paused: true });
      // L'horloge : en vidéo, c'est elle qui redessine la carte à chaque image.
      tl.to(etat, { t: D, duration: D, ease: 'none', onUpdate: function () { rendre(etat.t); } }, 0);

      var bulle = function (nom, debut, fin) {
        if (!bulles[nom]) { return; }
        tl.fromTo(bulles[nom], { scale: 0, opacity: 0, rotation: -8 }, { scale: 1, opacity: 1, rotation: 0, duration: 0.34, ease: 'back.out(2.4)' }, debut)
          .to(bulles[nom], { scale: 0, opacity: 0, duration: 0.2, ease: 'power2.in' }, fin - 0.2);
      };

      // Les textes des étapes : chacun monte en place, puis s'efface devant le suivant.
      etapes.forEach(function (el, n) {
        var debut = ETAPES[n], fin = n + 1 < ETAPES.length && n + 1 < etapes.length ? ETAPES[n + 1] : D + 1;
        if (debut === undefined) { return; }
        if (n === 0) { tl.set(el, { opacity: 1, y: 0 }, 0); } else { tl.fromTo(el, { opacity: 0, y: 18 }, { opacity: 1, y: 0, duration: 0.42, ease: 'power3.out' }, debut); }
        if (fin <= D) { tl.to(el, { opacity: 0, duration: 0.22, ease: 'power1.in' }, fin - 0.22); }
      });

      // Départ.
      bulle('depart', 0.5, 2.3);

      // La panne : la roue arrière s'échappe, roule jusqu'à la vache, qui la renvoie d'un coup de tête.
      bulle('psch', T.pop + 0.05, T.pop + 1.4);
      bulle('ohnon', T.pop + 0.7, T.coup - 0.3);
      tl.set(roueFolle, { opacity: 1 }, T.pop)
        .fromTo(roueFolle, { x: 0 }, { x: 8.7 * u, duration: 2.1, ease: 'power2.out' }, T.pop)
        .fromTo(roueFolle, { rotation: 0 }, { rotation: 1080, duration: 2.1, ease: 'power2.out' }, T.pop)
        .fromTo(roueFolle, { y: 0 }, { y: -1.7 * u, duration: 0.2, ease: 'power2.out' }, T.pop)
        .to(roueFolle, { y: 0, duration: 0.62, ease: 'bounce.out' }, T.pop + 0.2)
        .to(roueFolle, { x: 0, duration: T.clac - T.coup, ease: 'sine.inOut' }, T.coup)
        .to(roueFolle, { rotation: 360, duration: T.clac - T.coup, ease: 'none' }, T.coup)
        .to(roueFolle, { y: -6.6 * u, duration: (T.clac - T.coup) / 2, ease: 'power2.out' }, T.coup)
        .to(roueFolle, { y: 0, duration: (T.clac - T.coup) / 2, ease: 'power2.in' }, T.coup + (T.clac - T.coup) / 2)
        .set(roueFolle, { opacity: 0 }, T.clac);
      fumees.forEach(function (el, n) {
        var d = T.pop + 0.05 + n * 0.24;
        tl.fromTo(el, { x: 0, y: 0, scale: 0.3 }, { x: -(1.6 + n * 0.9) * u, y: -(1.2 + n * 0.7) * u, scale: 1.5 + n * 0.3, duration: 1.2, ease: 'power1.out' }, d)
          .fromTo(el, { opacity: 0 }, { opacity: 0.85, duration: 0.1 }, d)
          .to(el, { opacity: 0, duration: 0.9, ease: 'power1.in' }, d + 0.3);
      });
      tl.fromTo(triangle, { scale: 0, rotation: -50 }, { scale: 1, rotation: 0, duration: 0.4, ease: 'back.out(2.2)' }, T.pop + 1.0)
        .to(triangle, { scale: 0, duration: 0.22, ease: 'power2.in' }, T.repart - 0.6);
      // La vache : sursaut à l'arrivée de la roue, tête baissée, coup de tête.
      tl.fromTo(vacheIn, { x: 0 }, { x: 0.35 * u, duration: 0.12, ease: 'power2.out' }, T.pop + 2.05)
        .to(vacheIn, { x: 0, duration: 0.3, ease: 'power1.inOut' }, T.pop + 2.2)
        .fromTo(vacheTete, { rotation: 0, svgOrigin: '36 46' }, { rotation: -24, duration: 0.4, ease: 'power2.inOut' }, T.coup - 0.5)
        .to(vacheTete, { rotation: 20, duration: 0.11, ease: 'power3.in' }, T.coup - 0.1)
        .to(vacheTete, { rotation: 0, duration: 0.7, ease: 'elastic.out(1, 0.4)' }, T.coup + 0.05)
        .to(vacheIn, { x: -0.45 * u, duration: 0.1, ease: 'power3.in' }, T.coup - 0.1)
        .to(vacheIn, { x: 0, duration: 0.45, ease: 'power2.out' }, T.coup + 0.02);
      bulle('meuh', T.coup - 0.05, T.coup + 1.5);
      bulle('clac', T.clac, T.clac + 0.8);
      bulle('reparti', T.clac + 0.7, T.repart + 0.3);

      // Chambéry, la montée, l'arrivée.
      bulle('miam', T.monte - 0.75, T.monte + 0.35);
      bulle('glisse', T.monte + 0.5, T.monte + 1.7);
      tl.fromTo(marmotteCorps, { y: 36 }, { y: 0, duration: 0.36, ease: 'back.out(2)' }, tempsM - 1.0)
        .to(marmotteCorps, { y: 36, duration: 0.25, ease: 'power2.in' }, tempsM + 1.6);
      bulle('fiit', tempsM - 0.55, tempsM + 0.75);
      bulle('tignes', T.tignes - 0.35, T.piste + 0.15);

      // La piste monte comme un décor, puis les skieurs descendent (rendre) jusqu'à la bannière.
      tl.fromTo(piste, { yPercent: 102 }, { yPercent: 0, duration: 0.8, ease: 'power3.out' }, T.piste);
      var tChute = T.ski + Math.min(CHUTE, skieurs.length - 1) * ECART + DESCENTE * CHUTE0;
      if (skieurs.length > CHUTE) {
        tl.fromTo(pouf, { scale: 0.2, opacity: 0 }, { scale: 1, opacity: 0.95, duration: 0.18, ease: 'power2.out' }, tChute + 0.2)
          .to(pouf, { scale: 1.9, opacity: 0, duration: 0.6, ease: 'power1.out' }, tChute + 0.38);
        bulle('oups', tChute + 0.25, tChute + 1.25);
      }
      var tFin = T.ski + (skieurs.length - 1) * ECART + DESCENTE;
      tl.fromTo(banniere, { xPercent: -50, scale: 0, rotation: -6 }, { xPercent: -50, scale: 1, rotation: 0, duration: 0.5, ease: 'back.out(1.8)' }, Math.min(tFin - 0.2, D - 1.6));
      skieurs.forEach(function (s, i) {
        if (s.nom) {
          tl.fromTo(s.nom, { xPercent: -50, scale: 0, opacity: 0 }, { xPercent: -50, scale: 1, opacity: 1, duration: 0.3, ease: 'back.out(2)' }, Math.min(T.ski + i * ECART + DESCENTE + 0.1, D - 0.9));
        }
      });

      // Convention HyperFrames : la ligne de temps de la composition « trajet ».
      window.__timelines = window.__timelines || {};
      window.__timelines.trajet = tl;
    }

    function preparer() {
      // On repart de zéro (écran tourné, polices arrivées) : styles posés par l'ancienne ligne de temps retirés d'abord.
      if (tl) { tl.kill(); gsap.set(animes, { clearProps: 'all' }); }
      mesurer();
      placerPiste();
      batir();
      scene.classList.add('is-pret');
    }

    /* ---- petites interactions (page seulement) : toucher le van, la vache, la marmotte, un skieur ---- */

    if (options.interactif) {
      var audio = null;
      var son = function (type, f0, f1, debut, duree, volume) {
        try {
          audio = audio || new (window.AudioContext || window.webkitAudioContext)();
          if (audio.state === 'suspended') { audio.resume(); }
          var osc = audio.createOscillator(), gain = audio.createGain(), t0 = audio.currentTime + debut;
          osc.type = type;
          osc.frequency.setValueAtTime(f0, t0);
          osc.frequency.linearRampToValueAtTime(f1, t0 + duree);
          gain.gain.setValueAtTime(0.0001, t0);
          gain.gain.linearRampToValueAtTime(volume, t0 + 0.02);
          gain.gain.exponentialRampToValueAtTime(0.0001, t0 + duree);
          osc.connect(gain); gain.connect(audio.destination);
          osc.start(t0); osc.stop(t0 + duree + 0.05);
        } catch (err) { /* pas de son : l'animation suffit */ }
      };
      var rejouer = function (el, classe) { el.classList.remove(classe); void el.offsetWidth; el.classList.add(classe); };
      caisse.addEventListener('click', function () {
        rejouer(van, 'is-clic');
        son('square', 392, 392, 0, 0.13, 0.05); son('square', 494, 494, 0.16, 0.2, 0.05);
      });
      vache.addEventListener('click', function () { rejouer(vache, 'is-clic'); son('sawtooth', 150, 96, 0, 0.6, 0.06); });
      marmotte.addEventListener('click', function () { rejouer(marmotte, 'is-clic'); son('sine', 1900, 2700, 0, 0.22, 0.05); });
      skieurs.forEach(function (s) { s.el.addEventListener('click', function () { rejouer(s.el, 'is-clic'); }); });
    }

    preparer();
    rendre(0);

    return {
      duree: D,
      tl: tl,
      // Aller à l'instant t : les gags (ligne de temps) puis la carte (rendre).
      aller: function (t) { t = borne(t, 0, D); tl.time(t, true); rendre(t); },
      remesurer: function (t) { W = 0; preparer(); this.tl = tl; this.aller(t || 0); },
      rendre: rendre
    };
  }

  window.bigmVoteTrajet = { duree: D, construire: construire };

  // Vidéo (HyperFrames) : la scène est seule dans la page, la ligne de temps est créée tout de suite.
  var film = document.querySelector('[data-bv-film] [data-bv-scene]');
  if (film && window.gsap) {
    // Après les polices : la hauteur des textes règle la place de la carte et de la piste.
    var lancer = function () {
      var compo = construire(film, {});
      window.addEventListener('hf-seek', function (e) { compo.rendre(e.detail.time); });
    };
    if (document.fonts && document.fonts.ready) { document.fonts.ready.then(lancer); } else { lancer(); }
  }
})();
