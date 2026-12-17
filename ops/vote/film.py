#!/usr/bin/env python3
"""Exporte le trajet de la page « Box du peuple » en projet HyperFrames, pour le rendre en vidéo.

La scène de la page est déjà une composition HyperFrames (une ligne de temps GSAP en pause,
assets/trajet.js). Ce script la sort de la page et la pose seule sur une scène de 1080 × 1920 :

    python3 ops/vote/film.py https://exemple.fr/box-du-peuple/ /chemin/du/projet
    cd /chemin/du/projet && npx hyperframes check && npx hyperframes render

La page doit être servie par l'extension bigm-vote 1.1 ou plus, trajet animé activé.
"""
import html
import pathlib
import re
import shutil
import sys
import urllib.parse
import urllib.request

RACINE = pathlib.Path(__file__).resolve().parents[2]
EXTENSION = RACINE / 'wp-content/plugins/bigm-vote'
POLICES = RACINE / 'wp-content/themes/bigm-child/assets/fonts'
LARGEUR, HAUTEUR, DUREE = 1080, 1920, 40
BASE = 390  # largeur de la scène en pixels CSS (un téléphone), agrandie à 1080


def lire(url: str) -> bytes:
    requete = urllib.request.Request(url, headers={'User-Agent': 'Mozilla/5.0 film-bigm-vote'})
    with urllib.request.urlopen(requete, timeout=60) as reponse:
        return reponse.read()


def main() -> None:
    if len(sys.argv) != 3:
        sys.exit(__doc__)
    adresse, sortie = sys.argv[1], pathlib.Path(sys.argv[2])
    page = lire(adresse).decode('utf-8', 'replace')
    trouve = re.search(r'<section class="bv-trajet"[^>]*>(.*?)</section>', page, re.S)
    if not trouve:
        sys.exit('Scène du trajet introuvable dans la page (extension 1.1, trajet animé activé ?).')
    scene = trouve.group(1)

    (sortie / 'assets/img').mkdir(parents=True, exist_ok=True)
    (sortie / 'assets/fonts').mkdir(parents=True, exist_ok=True)
    for fichier in ('gsap.min.js', 'trajet.js', 'vote.css'):
        shutil.copy(EXTENSION / 'assets' / fichier, sortie / 'assets' / fichier)
    for police in POLICES.glob('*.woff2'):
        shutil.copy(police, sortie / 'assets/fonts' / police.name)

    # Les images de la scène (logo, box, photos) sont copiées dans le projet : rien ne vient du réseau au rendu.
    copies = {}

    def locale(m: 're.Match') -> str:
        url = html.unescape(m.group(2))
        if url not in copies:
            nom = re.sub(r'[^A-Za-z0-9._-]', '-', pathlib.PurePosixPath(urllib.parse.urlparse(url).path).name)
            (sortie / 'assets/img' / nom).write_bytes(lire(urllib.parse.urljoin(adresse, url)))
            copies[url] = 'assets/img/' + nom
        return m.group(1) + '="' + copies[url] + '"'

    scene = re.sub(r'\b(src|href)="(https?://[^"]+\.(?:webp|png|jpe?g|svg|avif)[^"]*)"', locale, scene)
    # Une vidéo ne se clique pas : les liens deviennent du texte, le bouton donne l'adresse.
    scene = re.sub(r'<a class="btn bv-btn"[^>]*>[^<]*</a>', '<span class="btn bv-btn">Votez sur bigm-burger.fr</span>', scene)
    scene = re.sub(r'<p><a class="bv-etape__lien"[^>]*>[^<]*</a></p>', '', scene)
    scene = re.sub(r'<a class="bv-passer".*?</a>', '', scene, flags=re.S)
    scene = scene.replace(' decoding="async"', '').replace(' loading="lazy"', '')
    # Les noms de villes sont du décor de carte : ils peuvent se chevaucher ou passer sous un texte.
    scene = scene.replace('<div class="bv-reperes"', '<div class="bv-reperes" data-layout-ignore', 1)

    polices = ''.join(
        '@font-face { font-family: "%s"; font-weight: %s; src: url("assets/fonts/%s-latin-%s-normal.woff2") format("woff2"); }\n      ' % (f, w, f.lower(), w)
        for f, w in (('Fredoka', 500), ('Fredoka', 600), ('Figtree', 400), ('Figtree', 600))
    )
    echelle = LARGEUR / BASE
    (sortie / 'index.html').write_text('''<!doctype html>
<html lang="fr" data-resolution="portrait">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=%(l)d, height=%(h)d" />
    <title>Big M × Fuze Tea — le trajet de la Box du peuple</title>
    <script src="assets/gsap.min.js"></script>
    <link rel="stylesheet" href="assets/vote.css" />
    <style>
      %(polices)s:root { --font-display: "Fredoka", system-ui, sans-serif; --font-text: "Figtree", system-ui, sans-serif; }
      * { box-sizing: border-box; }
      html, body { margin: 0; width: %(l)dpx; height: %(h)dpx; overflow: hidden; background: #d9eaf2; }
      #root { position: relative; width: %(l)dpx; height: %(h)dpx; overflow: hidden; }
      /* La scène est dessinée à la taille d'un téléphone, puis agrandie : mêmes proportions que sur la page. */
      #echelle { position: absolute; left: 0; top: 0; width: %(b)dpx; height: %(bh).2fpx; transform: scale(%(e).5f); transform-origin: 0 0; }
      #echelle .bv, #echelle .bv-trajet { width: 100%%; height: 100%%; }
      ol { margin: 0; padding: 0; list-style: none; }
    </style>
  </head>
  <body>
    <div id="root" data-composition-id="trajet" data-start="0" data-duration="%(d)d" data-width="%(l)d" data-height="%(h)d">
      <div id="echelle"><div class="bv bv--film" data-bv-film><div class="bv-trajet">%(scene)s</div></div></div>
    </div>
    <script src="assets/trajet.js"></script>
  </body>
</html>
''' % {'l': LARGEUR, 'h': HAUTEUR, 'b': BASE, 'bh': HAUTEUR / echelle, 'e': echelle, 'd': DUREE, 'polices': polices, 'scene': scene}, encoding='utf-8')
    print('Projet écrit dans', sortie, ':', len(copies), 'image(s) copiée(s).')


if __name__ == '__main__':
    main()
