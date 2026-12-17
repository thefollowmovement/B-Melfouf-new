/* Big M — Vote des Box : écran d'administration.
   Images de la médiathèque, lignes à ajouter et à ordonner, liste des influenceurs tenue à jour
   dans les box, décompte rafraîchi toutes les 20 secondes, confirmation de la remise à zéro. */
(function () {
  'use strict';

  var ecran = document.querySelector('[data-bva]');
  if (!ecran) { return; }
  var conf = window.BIGM_VOTE_ADMIN || {};

  /* ----------------------------------------------------- médiathèque */

  var cadre = null, cible = null;
  function poser(bloc, id, url) {
    var champ = bloc.querySelector('[data-bva-media-id]');
    var apercu = bloc.querySelector('.bva-media__apercu');
    var retirer = bloc.querySelector('[data-bva-media-retirer]');
    champ.value = id ? String(id) : '0';
    var adresse = url || bloc.getAttribute('data-defaut') || '';
    apercu.innerHTML = '';
    if (adresse) {
      var img = document.createElement('img');
      img.src = adresse;
      img.alt = '';
      apercu.appendChild(img);
    }
    retirer.hidden = !id;
  }
  ecran.addEventListener('click', function (ev) {
    var bouton = ev.target.closest('[data-bva-media-choisir],[data-bva-media-retirer]');
    if (!bouton) { return; }
    var bloc = bouton.closest('[data-bva-media]');
    if (bouton.hasAttribute('data-bva-media-retirer')) {
      poser(bloc, 0, '');
      bloc.querySelector('[data-bva-media-choisir]').focus();
      return;
    }
    if (!window.wp || !window.wp.media) { return; }
    cible = bloc;
    if (!cadre) {
      cadre = window.wp.media({ title: 'Choisir une image', button: { text: 'Utiliser cette image' }, library: { type: 'image' }, multiple: false });
      cadre.on('select', function () {
        var media = cadre.state().get('selection').first().toJSON();
        var tailles = media.sizes || {};
        var url = (tailles.thumbnail || tailles.medium || tailles.full || {}).url || media.url;
        if (cible) { poser(cible, media.id, url); }
      });
    }
    cadre.open();
  });

  /* --------------------------------------- influenceurs dans les box */

  function majInfluenceurs() {
    var noms = [];
    Array.prototype.forEach.call(ecran.querySelectorAll('[data-bva-ligne="influenceur"]'), function (ligne) {
      var nom = ligne.querySelector('[data-bva-nom]').value.trim();
      var retire = ligne.querySelector('input[type="checkbox"]');
      if (nom && !(retire && retire.checked)) { noms.push([ligne.getAttribute('data-id'), nom]); }
    });
    Array.prototype.forEach.call(ecran.querySelectorAll('[data-bva-influenceur]'), function (liste) {
      var choisi = liste.value;
      while (liste.options.length > 1) { liste.remove(1); }
      noms.forEach(function (n) { liste.add(new Option(n[1], n[0])); });
      liste.value = noms.some(function (n) { return n[0] === choisi; }) ? choisi : '';
    });
  }
  ecran.addEventListener('input', function (ev) {
    if (ev.target.closest('[data-bva-ligne="influenceur"]') && ev.target.hasAttribute('data-bva-nom')) { majInfluenceurs(); }
  });
  ecran.addEventListener('change', function (ev) {
    if (ev.target.closest('[data-bva-ligne="influenceur"]') && ev.target.type === 'checkbox') { majInfluenceurs(); }
  });

  /* ------------------------------------------- lignes : ordre, ajout */

  var suite = (parseInt(conf.seq, 10) || 4) + 1; // Les lignes vides de la page portent ce numéro.
  ecran.addEventListener('click', function (ev) {
    var bouton = ev.target.closest('[data-bva-monter],[data-bva-descendre],[data-bva-ajouter]');
    if (!bouton) { return; }
    if (bouton.hasAttribute('data-bva-ajouter')) {
      var genre = bouton.getAttribute('data-bva-ajouter');
      var liste = ecran.querySelector('[data-bva-liste="' + genre + '"]');
      var vides = liste.querySelectorAll('[data-bva-nouveau]');
      var modele = vides[vides.length - 1];
      var ancien = modele.getAttribute('data-id');
      var neuf = ancien.charAt(0) + (++suite);
      var ligne = modele.cloneNode(true);
      ligne.setAttribute('data-id', neuf);
      Array.prototype.forEach.call(ligne.querySelectorAll('[name],[id],[for]'), function (el) {
        ['name', 'id', 'for'].forEach(function (attr) {
          var v = el.getAttribute(attr);
          if (v) { el.setAttribute(attr, v.replace('[' + ancien + ']', '[' + neuf + ']').replace('bva-' + ancien + '-', 'bva-' + neuf + '-')); }
        });
      });
      Array.prototype.forEach.call(ligne.querySelectorAll('input[type="text"]'), function (el) { el.value = ''; });
      Array.prototype.forEach.call(ligne.querySelectorAll('select'), function (el) { el.value = ''; });
      ligne.querySelector('input[type="hidden"][name$="[id]"]').value = neuf;
      Array.prototype.forEach.call(ligne.querySelectorAll('[data-bva-media]'), function (bloc) { poser(bloc, 0, ''); });
      liste.appendChild(ligne);
      ligne.querySelector('input[type="text"]').focus();
      return;
    }
    var rang = bouton.closest('tr');
    if (bouton.hasAttribute('data-bva-monter') && rang.previousElementSibling) {
      rang.parentNode.insertBefore(rang, rang.previousElementSibling);
    } else if (bouton.hasAttribute('data-bva-descendre') && rang.nextElementSibling) {
      rang.parentNode.insertBefore(rang.nextElementSibling, rang);
    }
    bouton.focus();
  });

  /* ------------------------------------------------- remise à zéro */

  var vider = ecran.querySelector('[data-bva-vider]');
  if (vider) {
    vider.addEventListener('submit', function (ev) {
      if (!window.confirm('Effacer tous les votes ? Cette action ne peut pas être annulée.')) { ev.preventDefault(); }
    });
  }

  /* ------------------------------------------------ suivi en direct */

  if (ecran.getAttribute('data-bva') === 'suivi' && conf.suivi && window.fetch) {
    var direct = ecran.querySelector('[data-bva-direct]');
    var nombre = function (n) { return String(n).replace(/\B(?=(\d{3})+(?!\d))/g, ' '); };
    var rafraichir = function () {
      if (document.visibilityState !== 'visible') { return; }
      window.fetch(conf.suivi + (conf.suivi.indexOf('?') < 0 ? '?' : '&') + '_=' + Date.now(), { headers: { 'X-WP-Nonce': conf.nonce }, credentials: 'same-origin', cache: 'no-store' })
        .then(function (r) { if (!r.ok) { throw new Error(String(r.status)); } return r.json(); })
        .then(function (s) {
          var total = ecran.querySelector('[data-bva-total]');
          var connexions = ecran.querySelector('[data-bva-connexions]');
          if (total) { total.textContent = nombre(s.total); }
          if (connexions) { connexions.textContent = nombre(s.connexions); }
          (s.boxes || []).forEach(function (b) {
            var rang = ecran.querySelector('[data-bva-box="' + b.id + '"]');
            if (!rang) { return; }
            var tete = (s.gagnants || []).indexOf(b.id) >= 0;
            rang.querySelector('[data-bva-votes]').textContent = nombre(b.votes);
            rang.querySelector('[data-bva-pct]').textContent = b.pct + ' %';
            rang.querySelector('[data-bva-barre]').style.width = b.pct + '%';
            rang.querySelector('[data-bva-tete]').hidden = !tete;
            rang.classList.toggle('bva-tete', tete);
          });
          if (direct) {
            var d = new Date();
            direct.textContent = 'mis à jour à ' + d.getHours() + ' h ' + (d.getMinutes() < 10 ? '0' : '') + d.getMinutes();
          }
        })
        .catch(function () { if (direct) { direct.textContent = 'mise à jour interrompue : rechargez la page'; } });
    };
    window.setInterval(rafraichir, 20000);
  }
})();
