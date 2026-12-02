# Vote des Box (extension bigm-vote)

Page « La Box du peuple » de la campagne Fuze Tea × Big M (décembre 2026) : un trajet animé au défilement, puis un vote entre les box. Code : `wp-content/plugins/bigm-vote/`. Menu **Vote des Box** de l'admin.

## Ce que voit le visiteur

1. **Première visite : le trajet.** La page est une carte de France. En faisant défiler, un van avec quatre passagers part de Paris, s'arrête chez Big M Chambéry (les box sortent du restaurant et montent à bord), puis grimpe jusqu'à Tignes. Cinq textes accompagnent le trajet, un bouton « Passer » mène au vote.
2. **Le vote.** Une carte par box : visuel, nom, contenu, et l'influenceur qui la défend (photo ronde ou initiales, nom, icônes TikTok, Instagram, Snapchat vers ses comptes). « Voter pour cette box », puis « Confirmer mon vote ». Un vote par navigateur.
3. **Visites suivantes.** Le trajet ne s'affiche plus : la page s'ouvre sur le vote, avec le décompte (pourcentages et nombre de votes) et le rappel de son vote. Un lien « Revoir le trajet » le relance.
4. **À la date de fin** (par défaut vendredi 4 décembre 2026 à 12 h, heure de Paris) : les votes se ferment et la page annonce la box gagnante (« La Box du peuple, c'est la … »), ou l'égalité.

Avec « animations réduites » réglé sur l'appareil, le trajet n'est jamais montré.

## Admin : Vote des Box

| Onglet | Contenu |
|---|---|
| Suivi des votes | Total, connexions différentes, votes par box (mis à jour toutes les 20 s), par heure sur 48 h, par jour, connexions de 5 votes ou plus, export CSV, remise à zéro (après les essais) |
| Box et influenceurs | Influenceurs : photo, nom, TikTok, Instagram, Snapchat (adresse du profil ou `@identifiant`). Box : visuel, nom, contenu, influenceur. Flèches pour l'ordre, « Retirer », lignes à ajouter |
| Réglages | Date de fin et d'annonce, résultats visibles après le vote ou cachés jusqu'à l'annonce, trajet animé, votes par connexion et par jour, page du vote, titre, accroche, marque partenaire et son logo, lien « Suivez l'aventure », fiche du restaurant de l'arrêt, mentions |

- Un nouvel influenceur peut être choisi pour une box dans le même enregistrement.
- Retirer un influenceur laisse ses box sans influenceur (pas de pastille). Retirer une box retire ses votes du décompte ; son identifiant n'est jamais redonné à une autre.
- Les quatre visuels livrés (`assets/img/box-1…4.webp`) servent tant qu'aucune image n'est choisie.

## Mise en place

1. Téléverser `bigm-vote.zip` (Extensions → Ajouter → Téléverser) et l'activer.
2. Vote des Box → Réglages → « Créer la page » (`/box-du-peuple/`). N'importe quelle page choisie dans « Page du vote » s'affiche en pleine largeur avec le trajet et le vote ; ailleurs, code court `[bigm_vote]`.
3. Box et influenceurs : noms des box, photos des influenceurs, qui défend quoi.
4. Après les essais : Suivi → « Remettre les votes à zéro ».

## Fonctionnement

- **Réglages** : option `bigm_vote` (`inc/reglages.php`). `bigm_vote_nettoyer()` sert à l'écran et à l'API : seules les clés envoyées changent, les listes `boxes` et `influenceurs` sont remplacées en entier. Liens des réseaux en `https` sur le domaine du réseau seulement (`bigm_vote_lien_reseau()`).
- **Votes** : table `{prefix}bigm_votes` (`box`, `electeur`, `ip_hash`, `cree` en UTC). `electeur` = empreinte de l'identifiant tiré au hasard par la page et gardé dans le navigateur (`localStorage` `bigm_vote_id`), index unique. `ip_hash` = empreinte de l'adresse IP, jamais gardée en clair.
- **Contre le bourrage** : un vote par navigateur ; `limite_ip` votes par connexion et par 24 h (20 par défaut : un Wi-Fi ou un réseau mobile est partagé par beaucoup de monde) ; jeton daté et signé remis avec l'état du vote, accepté entre 2 secondes et 12 heures ; champ piège `site`. Ce n'est pas un scrutin : quelqu'un de décidé peut voter depuis plusieurs navigateurs. L'onglet Suivi montre les connexions qui votent beaucoup.
- **Page en cache** : rien de ce qui dépend du visiteur ou de l'heure n'est dans le HTML. `assets/vote.js` lit `GET bigm/v1/vote` (jamais en cache) : vote ouvert ou clos, choix du navigateur, décompte, gagnants. Enregistrer les réglages vide LiteSpeed Cache.
- **Résultats** : `resultats` = `direct` (décompte donné à tous par l'API, affiché après avoir voté) ou `fin` (aucun chiffre dans l'API avant la date de fin : seul l'admin les voit).
- **Trajet** (`inc/rendu.php`, `assets/vote.js`, `assets/vote.css`) : section de 520 vh, scène collante. La carte est un SVG dont le `viewBox` suit le van (net à tous les zooms) ; van et repères sont en HTML par-dessus. Vu une fois (`localStorage` `bigm_vote_vu`, posé en fin de trajet ou par « Passer »), il est masqué dès le premier affichage par un script en ligne dans l'en-tête de la page.
- **Données personnelles** : aucun cookie. Dans le navigateur (`localStorage`) : identifiant du vote, box choisie, trajet déjà vu. Sur le serveur : la box, l'heure et deux empreintes (identifiant, adresse IP), sans nom ni e-mail.
- **Boutons flottants** : celui des promos (StoreLocatore) et celui du jeu concours ne s'affichent pas sur la page du vote.
- **Carte** : `inc/carte-donnees.php` est fabriqué par `ops/vote/carte.mjs` (contours Natural Earth, domaine public ; itinéraire Paris, Auxerre, Beaune, Mâcon, Lyon, Chambéry, Albertville, Bourg-Saint-Maurice, Tignes). Ne pas le modifier à la main.

## API REST

| Route | Accès | Rôle |
|---|---|---|
| `GET bigm/v1/vote?e=<identifiant>` | public | État : `ouvert`, `termine`, `fin`, `choix`, `jeton`, `total`, `boxes` { id : { votes, pct } }, `gagnants` |
| `POST bigm/v1/vote` `{ box, e, jeton }` | public | Enregistre un vote. 409 `bigm_vote_deja`, 403 `bigm_vote_clos`, 429 `bigm_vote_limite`, 400 `bigm_vote_jeton` / `bigm_vote_box` / `bigm_vote_electeur` |
| `GET bigm/v1/vote/suivi` | administrateurs | Suivi détaillé |
| `GET`, `POST bigm/v1/vote/reglages` | administrateurs | Lecture, modification partielle (`creer_page: true` crée la page) |

## Tests

- `wp eval-file tests/wp/test-bigm-vote.php --user=<admin>` : 57 vérifications (réglages, identifiants jamais réutilisés, liens des réseaux, pourcentages, jeton, vote, plafond par connexion, résultats cachés, clôture, box retirée, API REST, page). Les réglages et les votes du site sont remis à la fin.
- Navigateur (Chromium, 1440 et 390 px) : trajet à dix moments du défilement, « Passer », visite suivante sans trajet, « Revoir le trajet », vote et rechargement, résultats cachés, annonce de la gagnante, animations réduites, écran d'administration (ajout, ordre, retrait, réglages, export, remise à zéro, suivi en direct) ; axe-core sans violation.

## À retirer après la campagne

Désactiver l'extension suffit (la page affiche alors son contenu, vide). Pour tout enlever : supprimer la page, l'extension, l'option `bigm_vote` et la table `{prefix}bigm_votes`.
