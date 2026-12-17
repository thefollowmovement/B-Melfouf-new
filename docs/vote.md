# Vote des Box (extension bigm-vote)

Page « La Box du peuple » de la campagne Fuze Tea × Big M (décembre 2026) : un trajet animé au défilement, puis un vote entre les box. Code : `wp-content/plugins/bigm-vote/`. Menu **Vote des Box** de l'admin.

## Ce que voit le visiteur

0. **Avant l'ouverture** (par défaut vendredi 4 décembre 2026 à 12 h, heure de Paris) : un écran d'attente. Le flyer de la campagne, un compte à rebours (jours, heures, minutes, secondes), le van qui attend moteur en marche, la date du rendez-vous. Ni le trajet ni les box ne sont dans la page, et aucun vote n'est pris. À zéro, la page se recharge seule sur le trajet.
1. **Première visite : le trajet.** La page est une carte de France. En faisant défiler, un van avec quatre passagers part de Paris. En Bourgogne, une roue s'échappe : une vache charolaise la renvoie d'un coup de tête. Le van passe Lyon, s'arrête chez Big M Chambéry (les box sortent du restaurant et montent à bord), grimpe sous la neige devant une marmotte qui siffle, et arrive à Tignes : la piste apparaît et un skieur par box descend en slalom (l'un d'eux fait un tonneau) jusqu'à la bannière « À vous de voter ! ». Chaque skieur porte le dossard de sa box et a pour tête la photo de son influenceur. Sept textes accompagnent le trajet, un bouton « Passer » mène au vote.
   - **Au toucher** (ou au clic) : le van klaxonne (« Pouet ! », avec un son), la vache meugle, la marmotte siffle, un skieur saute.
2. **Le vote.** Une carte par box : visuel, nom, contenu, et l'influenceur qui la défend (photo ronde ou initiales, nom, icônes TikTok, Instagram, Snapchat vers ses comptes). « Voter pour cette box », puis « Confirmer mon vote ». Un vote par navigateur.
3. **Visites suivantes.** Le trajet ne s'affiche plus : la page s'ouvre sur le vote, avec le décompte (pourcentages seulement : ni nombre de votes par box ni total sur la page, depuis 1.3.2 ; les chiffres restent dans l'onglet Suivi) et le rappel de son vote. Un lien « Revoir le trajet » le relance.
4. **À la date de fin** (par défaut lundi 7 décembre 2026 à 12 h, heure de Paris) : les votes se ferment et la page annonce la box gagnante (« La Box du peuple, c'est la … »), ou l'égalité.
5. **Sur la page d'accueil, pendant le vote** (de l'ouverture à la fin) : une popup montre l'affiche de la campagne ; un clic dessus mène à la page du vote. Elle s'ouvre un peu après le chargement, une fois le bandeau des cookies fermé, au plus une fois par jour, et jamais pour un visiteur qui a déjà voté depuis ce navigateur. Croix, touche Échap ou clic à côté : elle se ferme.

Avec « animations réduites » réglé sur l'appareil, le trajet n'est jamais montré.

## Admin : Vote des Box

| Onglet | Contenu |
|---|---|
| Suivi des votes | Total, connexions différentes, votes par box (mis à jour toutes les 20 s), par heure sur 48 h, par jour, connexions de 5 votes ou plus, export CSV, remise à zéro (après les essais) |
| Box et influenceurs | Influenceurs : photo, nom, TikTok, Instagram, Snapchat (adresse du profil ou `@identifiant`). Box : visuel, nom, contenu, influenceur. Flèches pour l'ordre, « Retirer », lignes à ajouter |
| Réglages | Date d'ouverture de la page, flyer de la campagne (et case pour le montrer au-dessus du titre du vote), titre et texte de l'écran d'attente, date de fin et d'annonce, résultats visibles après le vote ou cachés jusqu'à l'annonce, trajet animé, votes par connexion et par jour, page du vote, titre, accroche, marque partenaire, logo de la campagne, lien « Suivez l'aventure », fiche du restaurant de l'arrêt, mentions, popup de la page d'accueil (case, affiche, texte pour les lecteurs d'écran, jours avant de la remontrer) |

- Un nouvel influenceur peut être choisi pour une box dans le même enregistrement.
- Retirer un influenceur laisse ses box sans influenceur (pas de pastille). Retirer une box retire ses votes du décompte ; son identifiant n'est jamais redonné à une autre.
- Les quatre visuels livrés (`assets/img/box-1…4.webp`) servent tant qu'aucune image n'est choisie.
- Le flyer livré (`assets/img/flyer.webp`, format 2:1) sert tant qu'aucun n'est choisi. Choisi dans la médiathèque, il devient aussi l'image de partage du lien.
- Avant l'ouverture, l'onglet Suivi donne un lien « Voir la page telle qu'elle sera à l'ouverture » (`?apercu=1`, administrateurs connectés seulement ; les votes y restent fermés).
- Le logo de la campagne livré (`assets/img/logo-campagne.webp`, « Big M × Fuze Tea ») sert tant qu'aucun n'est choisi ; sans marque partenaire, la page montre le logo de Big M seul.
- L'affiche de la popup livrée (`assets/img/popup.webp`, carrée, « Vote pour ta box préférée ! ») sert tant qu'aucune n'est choisie.

## Mise en place

1. Téléverser `bigm-vote.zip` (Extensions → Ajouter → Téléverser) et l'activer.
2. Vote des Box → Réglages → « Créer la page » (`/box-du-peuple/`). N'importe quelle page choisie dans « Page du vote » s'affiche en pleine largeur avec le trajet et le vote ; ailleurs, code court `[bigm_vote]`.
3. Box et influenceurs : noms des box, photos des influenceurs, qui défend quoi.
4. Après les essais : Suivi → « Remettre les votes à zéro ».

## Fonctionnement

- **Réglages** : option `bigm_vote` (`inc/reglages.php`). `bigm_vote_nettoyer()` sert à l'écran et à l'API : seules les clés envoyées changent, les listes `boxes` et `influenceurs` sont remplacées en entier. Liens des réseaux en `https` sur le domaine du réseau seulement (`bigm_vote_lien_reseau()`).
- **Votes** : table `{prefix}bigm_votes` (`box`, `electeur`, `ip_hash`, `cree` en UTC). `electeur` = empreinte de l'identifiant tiré au hasard par la page et gardé dans le navigateur (`localStorage` `bigm_vote_id`), index unique. `ip_hash` = empreinte de l'adresse IP, jamais gardée en clair.
- **Ouverture programmée** (`debut`) : avant cette date, `bigm_vote_rendu()` ne rend que l'écran d'attente (`bigm_vote_attente()`), `GET bigm/v1/vote` ne donne ni jeton ni chiffre (`commence: false`) et `POST` répond 403 `bigm_vote_pas_ouvert`. La page étant en cache, trois mécanismes la font basculer à l'heure dite : sa durée de cache s'arrête à l'ouverture (`litespeed_control_set_ttl`), une tâche planifiée vide le cache (`bigm_vote_ouverture`), et le script de l'écran d'attente, à zéro, demande l'heure au serveur puis recharge la page à une adresse neuve (`?ouvert=…`, retirée de la barre d'adresse une fois la page ouverte). Champ vide : page ouverte tout de suite.
- **Contre le bourrage** : un vote par navigateur ; `limite_ip` votes par connexion et par 24 h (20 par défaut : un Wi-Fi ou un réseau mobile est partagé par beaucoup de monde) ; jeton daté et signé remis avec l'état du vote, accepté entre 2 secondes et 12 heures ; champ piège `site`. Ce n'est pas un scrutin : quelqu'un de décidé peut voter depuis plusieurs navigateurs. L'onglet Suivi montre les connexions qui votent beaucoup.
- **Page en cache** : rien de ce qui dépend du visiteur ou de l'heure n'est dans le HTML. `assets/vote.js` lit `GET bigm/v1/vote` (jamais en cache) : vote ouvert ou clos, choix du navigateur, décompte, gagnants. Enregistrer les réglages vide LiteSpeed Cache.
- **Résultats** : `resultats` = `direct` (décompte donné à tous par l'API, affiché après avoir voté) ou `fin` (aucun chiffre dans l'API avant la date de fin : seul l'admin les voit).
- **Trajet** (`inc/scene.php`, `assets/trajet.js`, `assets/vote.js`, `assets/vote.css`) : section de 780 vh, scène collante. La scène est une **composition HyperFrames** : une seule ligne de temps GSAP en pause, de 40 secondes, inscrite dans `window.__timelines.trajet`. Tout ce qui est à l'écran ne dépend que du temps :
  - `rendre(t)` calcule la caméra (le `viewBox` de la carte SVG suit le van, net à tous les zooms), le van (position sur le tracé, posture : roue manquante, poids des box, virages), les repères, la vache et la marmotte (posées sur la carte), les box de l'arrêt et les skieurs (slalom, tonneau, traces) ;
  - la ligne de temps joue les gags : roue qui s'échappe et revient, fumée, triangle, coup de tête de la vache, bulles, marmotte, piste qui monte, bannière, textes des étapes.
  - Sur la page, `vote.js` fait avancer la ligne de temps avec le défilement (`aller(t)`, rattrapage en douceur) ; la scène est reconstruite quand l'écran change de taille et quand les polices sont chargées. Vu une fois (`localStorage` `bigm_vote_vu`, posé en fin de trajet ou par « Passer »), le trajet est masqué dès le premier affichage par un script en ligne dans l'en-tête de la page.
  - GSAP 3.15 (licence standard, gratuite) est servi par le site (`assets/gsap.min.js`), chargé seulement quand le trajet est activé.
- **En vidéo** : la même scène se rend avec HyperFrames, image par image. `python3 ops/vote/film.py <adresse de la page> <dossier>` écrit le projet (scène seule sur 1080 × 1920, images copiées, liens retirés), puis `npx hyperframes check` et `npx hyperframes render` dans ce dossier. En vidéo (classe `bv--film`), pas de transition ni d'animation sans fin.
- **Données personnelles** : aucun cookie. Dans le navigateur (`localStorage`) : identifiant du vote, box choisie, trajet déjà vu, heure où la popup a été vue. Sur le serveur : la box, l'heure et deux empreintes (identifiant, adresse IP), sans nom ni e-mail.
- **Boutons flottants** : celui des promos (StoreLocatore) et celui du jeu concours ne s'affichent pas sur la page du vote.
- **Popup de la page d'accueil** (`inc/popup.php`, `assets/popup.js`, `assets/popup.css`, depuis 1.3.0) : imprimée en bas de l'accueil (`wp_footer`, `bigm_vote_popup_pied()`) quand la case `popup` est cochée, la page du vote publiée et le vote pas terminé (`bigm_vote_popup_active()` ; jamais dans l'éditeur d'Elementor). Le balisage est dans un `<template data-bvp>` avec les dates (`data-debut`, `data-fin`) et le délai (`data-jours`) : l'accueil est en cache, le script décide. Il n'ouvre la popup (`<dialog>` modal : focus sur « Fermer », Échap, page derrière bloquée) qu'entre les deux dates, après le bandeau des cookies, si le navigateur n'a pas voté (`localStorage` `bigm_vote_choix`) et ne l'a pas vue depuis `popup_jours` jours (`bigm_vote_popup`, 1 par défaut ; 0 = une fois par visite, `sessionStorage`), et une fois l'affiche chargée (rien n'est téléchargé avant). Style et script chargés en fin de page, seulement sur l'accueil. Animations réduites : ni glissement ni fondu.
- **Carte** : `inc/carte-donnees.php` est fabriqué par `ops/vote/carte.mjs` (contours Natural Earth, domaine public ; itinéraire Paris, Auxerre, Beaune, Mâcon, Lyon, Chambéry, Albertville, Bourg-Saint-Maurice, Tignes ; la panne est à Tournus). Ne pas le modifier à la main.

## API REST

| Route | Accès | Rôle |
|---|---|---|
| `GET bigm/v1/vote?e=<identifiant>` | public | État : `commence`, `debut`, `ouvert`, `termine`, `fin`, `choix`, `jeton`, `total`, `boxes` { id : { votes, pct } }, `gagnants` |
| `POST bigm/v1/vote` `{ box, e, jeton }` | public | Enregistre un vote. 409 `bigm_vote_deja`, 403 `bigm_vote_pas_ouvert` ou `bigm_vote_clos`, 429 `bigm_vote_limite`, 400 `bigm_vote_jeton` / `bigm_vote_box` / `bigm_vote_electeur` |
| `GET bigm/v1/vote/suivi` | administrateurs | Suivi détaillé |
| `GET`, `POST bigm/v1/vote/reglages` | administrateurs | Lecture, modification partielle (`creer_page: true` crée la page) |

## Tests

- `wp eval-file tests/wp/test-bigm-vote.php --user=<admin>` : 90 vérifications (popup de la page d'accueil, ouverture programmée, écran d'attente sans box ni trajet, aperçu administrateur, réglages, identifiants jamais réutilisés, liens des réseaux, pourcentages, jeton, vote, plafond par connexion, résultats cachés, clôture, box retirée, API REST, page, scène du trajet, skieurs, logo de campagne). Les réglages et les votes du site sont remis à la fin.
- Navigateur (Chromium, 1440 et 390 px) : écran d'attente (compte à rebours, vote refusé avant l'heure), passage automatique au trajet à l'heure dite, aperçu réservé à l'administrateur, trajet à 24 instants de la ligne de temps (panne, vache, box, marmotte, piste), toucher du van, de la vache, de la marmotte et d'un skieur, écran tourné, « Passer », visite suivante sans trajet, « Revoir le trajet », vote et rechargement, résultats cachés, annonce de la gagnante, animations réduites, écran d'administration (ajout, ordre, retrait, réglages, export, remise à zéro, suivi en direct) ; axe-core sans violation.
- Popup (Chromium, iPhone 13, 1440 × 900, 844 × 390 en paysage) : pas par-dessus le bandeau des cookies, affiche non chargée avant l'ouverture, centrée et entière à l'écran, focus sur « Fermer » (44 px), Échap, clic à côté, croix, page derrière bloquée puis rendue, pas remontrée le jour même, remontrée le lendemain, jamais après un vote, clic sur l'affiche vers la page du vote, animations réduites ; axe-core sans violation ; réglages enregistrés dans l'admin.
- HyperFrames 0.9.56 : `check` sans erreur (lint, exécution, mise en page, mouvement), images relues à dix instants, rendu MP4 de 40 s.

## À retirer après la campagne

Désactiver l'extension suffit (la page affiche alors son contenu, vide). Pour tout enlever : supprimer la page, l'extension, l'option `bigm_vote` et la table `{prefix}bigm_votes`.
