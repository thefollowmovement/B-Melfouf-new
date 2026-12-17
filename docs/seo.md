# Redirections, référencement, performance, sécurité

Étape 7 du brief (§ 10 à 12). Tout est dans `bigm-core` (`inc/redirections.php`, `inc/seo.php`, `inc/performance.php`, `inc/reprise.php`) et dans le socle (`mu-plugins/bigm-socle.php`). Aucune extension de plus n'est nécessaire, sauf LiteSpeed Cache sur le serveur.

## Redirections 301

**Réglages Big M → Redirections**, une règle par ligne :

```
/nos-restaurants/ /restaurants/      adresse exacte
/boutiques/* /restaurants/*          début d'adresse ; « * » reprend la suite
/app/ [commander]                    lien Commander des Réglages Big M
# commentaire
```

- Une règle ne joue **que si l'adresse n'existe pas** sur le nouveau site : une page créée plus tard à la même adresse reste visible.
- Majuscules et barre finale ne comptent pas. La première règle qui correspond l'emporte.
- Une règle dont la cible est l'adresse elle-même est ignorée, pour éviter les boucles.

Les règles par défaut viennent du plan du site de l'ancien bigm-burger.fr et du brief :

| Ancienne adresse | Nouvelle |
|---|---|
| `/nos-restaurants/`, `/boutique/`, `/storelocator-test/`, `/template-boutique/` | `/restaurants/` |
| `/boutique/{nom}-{ville}/`, `/boutiques/{restaurant}/` (fiches de l'ancien site) | fiche du restaurant, retrouvée automatiquement (0.16.2), sinon page de sa ville, sinon `/restaurants/` |
| `/contact/`, `/recrutement/` | `/nous-rejoindre/` |
| `/news/`, `/presse/` | `/actualites/` |
| `/category/presse/…` | `/actualites/presse/` |
| `/category/…`, `/tag/…`, `/type/…` | `/actualites/` |
| `/concours/` | `/jeu-concours/` |
| `/app/` | lien Commander |
| `/offre-deliveroo/` | `/promos/` |
| `/le-big/`, `/menu-test/`, `/menu-test-2/`, `/produit/…`, `/categorie-de-produit/…` | `/carte/` (`/categorie-de-produit/burger/` → `/carte/burgers/`) |
| `/privacy-policy/` | `/mentions-legales/` |
| `/accueil-2/` | `/` |

**Fiches restaurants de l'ancien site (0.16.2).** L'ancien site donnait aux fiches l'adresse `/boutique/{nom}-{ville}/`, accents remplacés par un tiret : `/boutique/soissons-soissons/`, `/boutique/saint-tienne-saint-tienne/` (Saint-Étienne), `/boutique/pont-de-ch-ruy-pont-de-ch-ruy/` (Pont-de-Chéruy). `bigm_redirection_restaurant()` (`inc/redirections.php`) les retrouve avant les règles, quelles que soient les règles enregistrées : adresse refaite à partir du nom et de la ville de chaque restaurant (`bigm_redirection_ancien_slug()`), nom seul ou adresse actuelle ; sinon le restaurant dont les mots ressemblent le plus (au moins la moitié des mots en commun, sans ex aequo) ; sinon la page de sa ville (StoreLocatore 2.16, deux restaurants à égalité : `/boutique/lyon-lyon/` → `/restaurants/ville/lyon/`) ; sinon `/restaurants/` (restaurant fermé : Sarreguemines, Le Creusot). Filtre `bigm_redirection_restaurant`. Essai sans rediriger et journal des adresses introuvables : `GET bigm/v1/redirections?chemins[]=/boutique/soissons-soissons/` (administrateurs).

**Articles et liens vides (0.16.3).** Avant les règles, `bigm_redirection_article()` traite les adresses d'articles introuvables : article publié de même adresse sous `/presse/` ou `/news/` (ancien site) ; article mis à la corbeille (des articles de presse du type « le fast-food qui copie McDonald's » ont été retirés sur l'ancien site en 2024-2025, puis repris à la corbeille) → page de sa catégorie (Presse), sans republier l'article ; variante d'un article publié (« …-2 », au moins 75 % des mots en commun) → l'article ; autre adresse d'article de presse de l'ancien site (`web-`, `print-`, `tv-`, `radio-`, `rs-`…) → `/actualites/presse/`. Filtre `bigm_redirection_article`. Adresses terminées par `/null` ou `/undefined` (lien fabriqué par un script à partir d'une valeur vide, visites isolées sur presque toutes les fiches et les articles, origine non trouvée dans le code du site) → la page d'avant. Le journal des adresses introuvables garde, pour la dernière visite, la page d'où vient le lien (« Venant de ») et le navigateur ou robot (infobulle ; `depuis`, `agent` dans `GET bigm/v1/redirections`).

`/devenir-franchise/` garde la même adresse. Les articles repris gardent leur adresse (`/{article}/`).

**Adresses introuvables.** Sous le formulaire de Réglages Big M, un journal liste les 100 dernières adresses demandées qui n'existent pas, les plus fréquentes en premier. Les fichiers (images, scripts) et les sondes de robots (`wp-…`, `xmlrpc`) n'y figurent pas. Après la bascule, une adresse de l'ancien site qui revient souvent mérite une règle.

## Référencement

Le référencement Big M s'efface de lui-même si une extension SEO est active (Yoast, Rank Math, SEOPress, The SEO Framework, All in One SEO, Slim SEO). On peut aussi le couper par le filtre `bigm_seo_actif`.

| Sujet | Où |
|---|---|
| Titre et description | Bloc **Référencement** des pages, articles et produits ; champs en bas des catégories de produits et d'articles. Sans saisie : le titre de WordPress, et l'extrait ou le début du texte (155 caractères). Produit sans texte (boissons, sauces, menus : 85 sur 163 au 9 novembre 2026) : phrase tirée de ses ingrédients, sinon de sa catégorie (`bigm_seo_description_produit()`, aussi dans le `MenuItem`). `/carte/` reprend le texte de Réglages Big M → La carte. |
| Ne pas indexer | Case du bloc Référencement : balise `noindex`, page retirée du plan du site |
| Partage (Open Graph, Twitter) | Image du bloc Référencement, sinon image à la une, image de la catégorie, puis **Réglages Big M → Référencement → Image de partage** (1200 × 630), puis le logo |
| Adresse canonique | Celle de WordPress sur les pages ; ajoutée sur la carte, les catégories et les listes d'articles |
| Données structurées | Accueil : `Organization` (logo, réseaux) et `WebSite`. Produits : `MenuItem` (halal, valeurs nutritionnelles par portion) et fil d'Ariane. Catégories : fil d'Ariane. Restaurants : `Restaurant` par le plugin StoreLocatore (`docs/restaurants.md`). |
| Plan du site | Celui de WordPress : `/wp-sitemap.xml`, sans la liste des comptes ni les formats d'articles. Le plugin StoreLocatore ajoute `/tfmsl-sitemap.xml`. |
| Zoom | Autorisé : `width=device-width, initial-scale=1`, sans `maximum-scale` |

Les fiches restaurants gardent le référencement du plugin (onglet SEO de la fiche). Depuis StoreLocatore 2.15, leurs données structurées `Restaurant` donnent aussi les moyens de paiement, les services, les réseaux et la fiche Google (`sameAs`, `hasMap`), les horaires exceptionnels des 60 prochains jours (`specialOpeningHoursSpecification`) et le lien de commande ; `bigm-core/inc/restaurants.php` (filtre `tfmsl_store_schema`) les rattache à l'organisation Big M de l'accueil (`parentOrganization`, même `@id` `#organisation`) et donne la carte du site comme menu (`hasMenu`, `/carte/`).

**Pages par ville et par département** (StoreLocatore 2.16, activées pour Big M) : `/restaurants/ville/{ville}/` et `/restaurants/departement/{nom-code}/`, avec leur titre (« Burger halal à Bondy : 1 restaurant Big M »), description, adresse canonique, Open Graph et données structurées (`BreadcrumbList`, `ItemList`, `FAQPage`) écrits par StoreLocatore (le module de bigm-core ne s'y applique pas) ; plan du site `wp-sitemap-tfmslareas-1.xml` (dans `/wp-sitemap.xml`) ; envoyées à IndexNow avec le reste du site et quand un restaurant change. Liées depuis la liste sous la carte de `/restaurants/`.

À la bascule, déclarer `https://bigm-burger.fr/wp-sitemap.xml` dans Google Search Console. En préprod, tout est en `noindex` (socle).

## IndexNow (Bing, Copilot, ChatGPT)

[IndexNow](https://www.indexnow.org) prévient Bing, Yandex, Seznam et Naver dès qu'une page change, au lieu d'attendre leur prochain passage. Bing alimente aussi Copilot et la recherche de ChatGPT. Google ne s'en sert pas (il lit le plan du site).

- `bigm-core/inc/indexnow.php` (0.15.0) : à la publication, la modification, la dépublication, la mise à la corbeille ou la suppression d'un contenu public (page, article, produit, restaurant…, sauf « ne pas indexer » et mot de passe), son adresse (et l'ancienne si elle a changé) part en file (`bigm_indexnow_file`) ; la file est envoyée une minute plus tard (tâche `bigm_indexnow_envoi`) à `https://api.indexnow.org/indexnow`. Refus temporaire (429, erreur du serveur ou du réseau, premier refus de la clé) : nouvel essai 10 minutes plus tard ; deux refus de la clé de suite : file abandonnée (0.15.1). À la mise en service (19 novembre 2026), le premier envoi a reçu un 403 puis la clé a été acceptée une minute plus tard : 375 adresses envoyées. Une modification en lot de restaurants (StoreLocatore 2.14) les signale tous.
- Clé : 32 caractères, option `bigm_indexnow_cle`, servie en texte brut à `https://bigm-burger.fr/{clé}.txt` (WordPress répond avant tout le reste).
- Actif seulement en production (`wp_get_environment_type()`, site visible des moteurs) et si la case **Réglages Big M → Référencement → IndexNow** est cochée (par défaut) ; s'efface avec une extension SEO. Filtre `bigm_indexnow_actif`. Le dernier envoi s'affiche sous la case ; journal des 20 derniers (`bigm_indexnow_journal`).
- `GET /wp-json/bigm/v1/indexnow` : état, adresse de la clé, file, journal. `POST /wp-json/bigm/v1/indexnow` avec `urls` (adresses du site) ou `tout: true` (accueil, toutes les pages publiques, la carte et ses catégories, les catégories d'articles) : envoi immédiat. Faire un `tout: true` après la mise à jour.
- Bing Webmaster Tools (facultatif) montre les adresses reçues par IndexNow.

## llms.txt (assistants d'IA)

`https://bigm-burger.fr/llms.txt` ([llmstxt.org](https://llmstxt.org)) résume le site en Markdown pour ChatGPT, Claude, Perplexity… : présentation (Réglages Big M → Référencement, « llms.txt : présentation »), informations clés (100 % halal, pas de prix, 14 allergènes, commande), la carte par catégorie avec chaque produit (description, badge) dans l'ordre des pages, les restaurants (adresse, téléphone), la franchise (chiffres des réglages), le recrutement, les 10 derniers articles, puis les pages légales (section « Optional »). Les produits sans catégorie (absents de la carte) n'y sont pas.

- `bigm-core/inc/llms.php` écrit un vrai fichier à la racine (`ABSPATH/llms.txt`, filtre `bigm_llms_chemin`), servi sans WordPress. Réécrit à la fin d'une requête qui modifie un produit, un restaurant, une page, un article, une catégorie de la carte ou les réglages ; vérifié chaque jour (`bigm_llms_quotidien`) et au passage d'un administrateur (au plus une fois par heure).
- L'extension Hostinger écrit aussi un `llms.txt` (articles seulement, accroche mal encodée) : désactiver son option LLMs.txt. Si elle réécrit le fichier, le nôtre (repéré par le commentaire de la dernière ligne) revient à la vérification suivante, et Réglages Big M → Référencement le signale.
- Case « Fichier llms.txt » (cochée) ; décochée, le fichier en place n'est plus touché. `POST /wp-json/bigm/v1/llms` réécrit le fichier tout de suite. Filtre `bigm_llms_txt` sur le contenu.

## Reprise des articles

**Outils → Reprise des articles.** Elle lit l'API publique de l'ancien site (`/wp-json/wp/v2/posts`), 5 articles par lot ; la page se recharge seule jusqu'au dernier lot.

- Titre, adresse (même slug), date, extrait et texte sont repris. Les vidéos YouTube et Vimeo deviennent leur adresse seule sur une ligne, que WordPress intègre lui-même. Scripts et styles sont retirés.
- Les images de l'ancien site (`/wp-content/uploads/`) sont copiées dans la médiathèque, l'image à la une comprise ; leur texte de remplacement est gardé. Une image à la une sans texte de remplacement prend le titre de l'article (la vignette est un lien, qui a besoin d'un nom).
- Catégories : **Presse** pour les anciennes rubriques Presse, Print, Web, Radio et TV, **News** pour les autres. Print, Web, Radio et TV et les anciennes étiquettes deviennent des étiquettes.
- On peut relancer : un article déjà repris (même identifiant d'origine ou même adresse) n'est pas recréé, une image déjà copiée n'est pas recopiée.

L'ancien site doit être en ligne. La reprise ne fait que le lire.

## Performance

| Sujet | Réglage |
|---|---|
| Images | Les tailles générées par WordPress (vignettes, `srcset`) sont en **WebP** quand le serveur sait en produire ; l'original reste tel quel. Les images déjà téléversées gardent leurs tailles JPEG : les régénérer par SSH avec `wp media regenerate --yes`. |
| Chargement différé | WordPress et Elementor posent `loading="lazy"`, sauf sur la première slide du slider (`fetchpriority="high"`) |
| Vidéos | `preload="none"`, chargées quand elles deviennent visibles ; image d'aperçu limitée à 1536 px |
| Fichiers inutiles | Emojis de WordPress retirés, sur le site et dans l'admin (le navigateur les affiche seul ; dans l'admin, le script les remplaçait par des images cassées : icônes des menus de StoreLocatore) ; CSS de l'éditeur de blocs chargé seulement sur les articles et les contenus écrits en blocs |
| Cache | LiteSpeed Cache, réglé par `bigm-core` (ci-dessous). Vidé automatiquement quand on enregistre un slider ou les Réglages Big M, et **aux dates de début et de fin des slides programmées** |

### LiteSpeed Cache (Hostinger)

Installé en production le 9 novembre 2026 (version 7.9). `bigm-core` le règle seul (`inc/cache.php`) : rien à cocher dans l'admin.

**Réglages appliqués une fois**, au premier passage d'un administrateur après l'activation de LiteSpeed Cache (ou par `POST /wp-json/bigm/v1/litespeed`, qui renvoie les valeurs relues) :

| Réglage LiteSpeed | Valeur | Pourquoi |
|---|---|---|
| Cache (`cache`) | oui | pages servies sans PHP aux visiteurs |
| Cache des connectés (`cache-priv`), des commentateurs | non | l'équipe voit toujours la page à jour |
| Cache de l'API REST (`cache-rest`) | non | fenêtre Commander, recherche des restaurants : toujours à jour |
| Cache du navigateur (`cache-browser`) | non | Hostinger envoie déjà `Cache-Control: max-age=604800` sur les fichiers |
| Cache mobile séparé | non | mêmes pages, mise en page en CSS |
| Tout vider à la mise à jour d'une extension ou du thème (`purge-upgrade`) | oui | les pages appellent les nouvelles versions des CSS et JS |
| Tout vider quand un contenu est publié ou modifié (`purge-post_all`) | oui | un produit, un restaurant ou un article s'affiche sur plusieurs pages (accueil, carte, catégories, « Ça va bien avec ») |
| Réduire, combiner, CSS critique (UCSS), HTML | non | Elementor et Big M ne chargent déjà que le nécessaire ; réécrire les CSS et JS casse facilement les widgets |
| Chargement différé des images | non | WordPress et Elementor le font, sauf sur la première slide |
| ESI, mode invité, robot (crawler), QUIC.cloud | non | inutiles ici ; QUIC.cloud enverrait des données à un service tiers |

Ils restent modifiables dans **LiteSpeed Cache → Réglages** : `bigm-core` ne les réécrit que si la liste change (constante `BIGM_LITESPEED_REGLAGES`, filtre `bigm_litespeed_reglages`).

**Règles posées page par page** (`bigm_cache_regle_page()`, sur `template_redirect`, visiteurs seulement) :

- **Pages à formulaire** (WPForms ou formulaire Elementor Pro : franchise, recrutement…) : jamais en cache (`DONOTCACHEPAGE` et `litespeed_control_set_nocache`), pour que le jeton anti-spam du formulaire reste valable. Reconnues seules (`bigm_page_a_formulaire()`), quelle que soit leur adresse.
- **Fiches restaurants** : en cache jusqu'au prochain changement d'horaire (ouverture, pause, fermeture) ou au prochain minuit, plus une minute (`bigm_restaurant_duree_cache()`), pour que « Ouvert / Fermé » et la ligne du jour restent justes. Les horaires exceptionnels du jour (fermeture, horaires spéciaux) sont comptés depuis StoreLocatore 2.14 (bigm-core 0.14.6), et la fiche est vidée quand ils changent. StoreLocatore lit le jour en UTC (`date( 'N' )`) : la fiche est aussi régénérée à minuit UTC (1 h ou 2 h à Paris).
- **Collecte d'avis** (`/avis/…`) : StoreLocatore pose déjà `DONOTCACHEPAGE`.

**Vidages automatiques** :

| Quand | Ce qui est vidé |
|---|---|
| Contenu publié, modifié ou supprimé ; menus ; catégories et étiquettes ; page Elementor ou modèle enregistré ; mise à jour d'une extension ou du thème | tout (LiteSpeed Cache) |
| Réglages Big M, slider enregistré, dates de début et de fin des slides | tout (`inc/performance.php`) |
| Horaires d'un restaurant changés sans enregistrer la fiche (import de Google la nuit) | la fiche |
| Réglages de StoreLocatore enregistrés dans l'admin (promos, traductions, style) ; personnalisateur | tout |
| Réglages → Cookies | tout (`bigm-cookies`, le bandeau est dans le HTML) |

À la main : **LiteSpeed Cache → Purger tout** (barre d'admin), et vider le CDN Hostinger (hPanel) s'il garde un ancien fichier.

**Vérifier** : en-tête `x-litespeed-cache` (`miss` puis `hit` au second appel) ; page à formulaire : pas d'en-tête `hit`, `x-litespeed-cache-control: no-cache` ; fiche restaurant : `x-litespeed-cache-control: public,max-age=…` (secondes jusqu'au prochain changement). Test : `tests/wp/test-bigm-cache.php`.

**WP-Cron** : les pages servies par le cache ne lancent plus les tâches planifiées de WordPress (vidage aux dates des slides, appels à Google, `llms.txt`). Une tâche cron du compte Hostinger (hPanel → Avancé → Tâches cron, créée le 9 novembre 2026) les lance toutes les 5 minutes : `*/5 * * * *` `wget -q -O /dev/null "https://bigm-burger.fr/wp-cron.php?doing_wp_cron"`. WordPress garde aussi son propre déclenchement (pas de `DISABLE_WP_CRON`).

### Mesures

Lighthouse mobile sur la préprod, avant cette étape :

| Page | Performance | LCP | CLS | Accessibilité |
|---|---|---|---|---|
| Accueil | 74 | 6,3 s | 0 | 99 |
| Carte | 99 | 1,7 s | 0 | 100 |
| Fiche produit | 98 | 1,8 s | 0 | 94 |

- La carte et la fiche produit tiennent les cibles (LCP < 2,5 s, CLS < 0,1).
- Sur l'accueil, l'élément le plus lent est une image du widget **Nos Box** (`bigm-box`), chargée en différé alors qu'elle est en haut de page. Il faut lui retirer `loading="lazy"`, lui donner `fetchpriority="high"` et des tailles adaptées (`srcset`).
- La première slide du hero est une vidéo MP4 de 1,8 Mo sans version WebM : en ajouter une (VP9, 3 Mo maximum, brief § 11).
- Le score SEO (~60) vient du `noindex` de la préprod : normal.

Lighthouse 12 mobile en production, le 9 novembre 2026, avec LiteSpeed Cache (simulation Moto G Power en 4G lente, depuis l'environnement de Claude Code : l'API PageSpeed Insights était à court de quota) :

| Page | Performance | LCP | TBT | CLS | Accessibilité | Bonnes pratiques | SEO |
|---|---|---|---|---|---|---|---|
| Accueil | 80 | 4,4 s | 190 ms | 0 | 100 | 100 | 100 |
| Carte | 97 | 2,6 s | 0 | 0 | 100 | 100 | 100 |
| Catégorie Burgers | 95 | 2,4 s | 0 | 0,058 | 100 | 100 | 100 |
| Fiche produit (Street Tropical) | 100 | 1,5 s | 0 | 0 | 100 | 100 | 92 |
| Restaurants | 90 | 3,4 s | 0 | 0 | 100 | 96 | 100 |
| Fiche restaurant (Bondy) | 87 | 3,9 s | 10 ms | 0 | 97 | 96 | 100 |
| Actualités | 99 | 2,0 s | 0 | 0 | 100 | 100 | 100 |
| Devenir franchisé | 99 | 1,9 s | 10 ms | 0 | 100 | 100 | 100 |
| Nous rejoindre | 99 | 2,0 s | 40 ms | 0 | 100 | 100 | 100 |

Corrections qui ont suivi (bigm-core 0.9.2, bigm-box 1.0.2, bigm-cookies 1.0.3) :

- **Accueil** : le plus grand élément est le premier visuel de **Nos Box**, plus grand que la slide sur mobile. Il était chargé sans priorité, derrière les autres images : `fetchpriority="high"`.
- **Bandeau cookies** : à la première visite, son texte est souvent le plus grand élément de l'écran (page Restaurants). Il attendait le script différé `cookies.js` (2,7 s de « délai de rendu ») ; un petit script en ligne, juste après lui, l'affiche aussitôt.
- **Fiche produit, SEO 92** : pas de meta description sur les produits sans texte. Description automatique (ci-dessus).
- **Fiche restaurant, accessibilité 97** : le jour en cours des horaires, en couleur des boutons sur fond gris, n'avait que 4,4:1. Il prend la teinte de survol des boutons (`--tfmsl-l-btn-hover`), au-dessus de 4,5:1.
- À corriger dans StoreLocatore (dépôt de l'agence) : la photo du bandeau des fiches est servie en taille d'origine, sans `srcset` ni `fetchpriority` (355 Ko pour Bondy), et Leaflet (CSS bloquant) vient de unpkg.com, un autre domaine.
- Non significatif : « Bonnes pratiques 96 » sur les pages restaurants (erreurs de console) et une partie du « CSS bloquant » viennent de unpkg.com et des tuiles de carte, bloqués par le proxy de l'environnement de test, pas chez les visiteurs.

Après ces corrections, même test, pages déjà en cache :

| Page | Performance | LCP | Accessibilité | Bonnes pratiques | SEO |
|---|---|---|---|---|---|
| Accueil | 93 (80) | 2,5 s (4,4) | 100 | 100 | 100 |
| Carte | 99 (97) | 1,1 s (2,6) | 100 | 100 | 100 |
| Catégorie Burgers | 98 (95) | 2,4 s | 100 | 100 | 100 |
| Fiche produit | 100 | 1,4 s | 100 | 100 | 100 (92) |
| Restaurants | 99 (90) | 1,8 s (3,4) | 97 | 96 | 100 |
| Fiche restaurant (Bondy) | 96 (87) | 2,7 s (3,9) | 97 | 96 | 100 |
| Actualités, franchise, recrutement | 99 | 1,9 à 2,0 s | 100 | 100 | 100 |

Cette fois Leaflet s'est chargé (tuiles et photos des avis Google toujours bloquées par le proxy, d'où « Bonnes pratiques 96 »). Accessibilité 97 sur les pages restaurants : liens des crédits de la carte pas assez distincts (soulignés par bigm-core 0.9.3) et épingle de la carte de la fiche sans nom accessible (StoreLocatore). Sur l'accueil, l'optimisation des images d'Elementor donnait aussi la priorité haute au logo de l'en-tête (768 × 941 px déclarés) : bigm-child 0.6.6 le sert en taille « medium » (245 × 300, 18 Ko au lieu de 34) avec `fetchpriority="auto"`.

## Mesure d'audience sans cookie (bigm-core 0.17)

Google Analytics ne compte que les visiteurs qui acceptent les cookies (son script est bloqué jusqu'à l'accord). `inc/audience.php` compte **tous** les visiteurs, avec ou sans accord : mesure exemptée de consentement par la CNIL (« mesure d'audience strictement nécessaire »), car :

- faite par le site lui-même, aucune donnée envoyée à un tiers ;
- aucun cookie, rien d'écrit dans le navigateur (sauf le choix de s'opposer) ;
- adresse IP jamais gardée : un visiteur est reconnu le jour même seulement, par une empreinte (IP + navigateur + sel du jour, option `bigm_audience_sel`) dont le sel est remplacé chaque jour ;
- données qui ne servent qu'à compter, gardées 13 mois (tâche `bigm_audience_menage`) ;
- opposition : code court `[bigm_audience_opposition]` (bouton « Ne plus être compté », `localStorage` `bigm_audience_non`), **à poser dans la politique de confidentialité**, avec un paragraphe du type : « Nous mesurons la fréquentation du site de façon anonyme, sans cookie : pages vues, temps passé, type d'appareil et site d'où vous venez. Votre adresse IP n'est pas conservée et vous n'êtes pas reconnu d'un jour à l'autre. Ces statistiques sont conservées 13 mois et ne sont pas transmises à des tiers. »

**Fonctionnement.** Pages en cache : `assets/js/audience.js` (toutes les pages publiques, différé, jamais pour un compte qui peut modifier le contenu ni dans les aperçus) envoie par `navigator.sendBeacon` à `POST bigm/v1/audience` (corps JSON en `text/plain`, réponse 204) : une **vue** (chemin, type de page de `bigm_audience_type_page()`, largeur d'écran, page d'avant, `utm_source`), sa **durée** (onglet visible seulement, 30 min au plus, envoyée quand la page est cachée ou quittée), et les **affichages** (moitié visible pendant 1 s, un par page) et **clics** des emplacements `[data-bigm-pub="Nom"]`. Robots, Lighthouse et aperçus de liens écartés (`bigm_audience_robot()`). Une page préchargée n'est comptée qu'une fois affichée ; un retour depuis le cache du navigateur compte une vue.

**Tables.** `{prefix}bigm_audience` (une ligne par vue : jour, heure, chemin, type, objet, appareil, source et `entree` pour la première page d'une visite, empreinte du jour, durée) et `{prefix}bigm_audience_pub` (jour, emplacement, affichages, clics). Créées par `bigm_audience_installer()` (option `bigm_audience_version`).

**Emplacements.** Chaque slide des sliders porte `data-bigm-pub="{titre du slider} · {texte alternatif de la slide}"` : donner un texte alternatif parlant aux bannières partenaires (« Deliveroo – livraison offerte »). La popup du vote (bigm-vote 1.3.3) aussi. Pour un autre bloc, ajouter l'attribut.

**Lire les chiffres.** Réglages Big M → **Audience** : visiteurs (personnes différentes chaque jour, additionnées : un habitué qui vient trois jours compte trois fois, puisqu'il n'est pas reconnu d'un jour à l'autre), visites, pages vues, pages par visite, temps par visite et par page, visiteurs par jour, appareils, provenance des visites (Google, Instagram, accès direct…), rubriques, emplacements (affichages, clics, taux de clic), pages les plus vues ; 7 jours, 30 jours, 3 mois, 12 mois ; export CSV. API : `GET bigm/v1/audience/stats?jours=30` ou `?debut=AAAA-MM-JJ&fin=AAAA-MM-JJ` (administrateurs). Case « Mesure d'audience » de Réglages Big M → Référencement pour l'arrêter. Rien avant l'installation : les chiffres commencent le jour de la mise à jour (`bigm_audience_depuis`).

**Tableau de bord** (bigm-core 0.18.0, `inc/audience-admin.php`, `assets/js/audience-admin.js`, `assets/css/audience-admin.css`) : la page Audience est dessinée par le script à partir de `bigm_audience_tableau( $jours )` (imprimé dans `window.bigmAudienceAdmin`) : périodes Aujourd'hui, 7 jours, 30 jours, 3 mois, 12 mois ; chiffres clés comparés à la période juste avant (même durée) avec mini-courbes ; courbe des visiteurs, visites ou pages vues (onglets, bulle au survol, flèches du clavier ; aujourd'hui : barres heure par heure) ; provenances en barres, chaque source ouvrant un panneau latéral (`GET bigm/v1/audience/source?source=…&jours=…`, adresse `?source=…` qui le rouvre, Échap, focus gardé) ; appareils ; rubriques ; heures d'affluence ; restaurants (tri par colonne, recherche) ; pages (recherche) ; emplacements ; export CSV. Couleurs de la charte, animations coupées par `prefers-reduced-motion`, axe-core sans violation. **Widget du tableau de bord de WordPress** « Audience du site (Big M) » (`bigm_audience_widget()`, administrateurs) : visiteurs et pages vues d'aujourd'hui comparés à hier, 7 derniers jours en barres, 4 premières provenances et pages, lien vers la page.

**Détail d'une provenance** (bigm-core 0.17.2) : dans le tableau « Provenance des visites », chaque source est un lien (`?source=…#detail-source`) vers le détail : pages d'arrivée sur le site (première page de la visite, visites, temps moyen) et, pour un site, ses pages d'origine (colonne `referent` : domaine et chemin de la page d'avant, sans paramètres ni ancre, enregistrée depuis la version 2 des tables, option `bigm_audience_referent_depuis` ; rien pour les moteurs de recherche, les applis et les liens de campagne, qui ne la transmettent pas) ; `bigm_audience_detail_source( $debut, $fin, $source )`, API `GET bigm/v1/audience/stats?source=…` (`detail_source`). Noms courts des liens de campagne ramenés au réseau : `utm_source=fb` / `meta` → Facebook, `ig` → Instagram, `chatgpt.com` → ChatGPT… (`bigm_audience_source_canonique()`, filtre `bigm_audience_alias_sources`, anciennes lignes comprises).

**Restaurants** (bigm-core 0.17.1) : bloc « Restaurants » de la page Audience et de l'export CSV, par fiche : visiteurs, temps moyen et provenance principale (mesure sans cookie), vues de la fiche et clics Itinéraire, Appeler, Commander (StoreLocatore, table `tfmsl_events`), taux d'action (clics ÷ vues) ; `bigm_audience_restaurants( $debut, $fin, $id )`. Dans **Restaurants → Tableau de bord** (StoreLocatore 2.22 ou plus, filtres `tfmsl_dashboard_panels` et `tfmsl_dashboard_store_columns`) : encart « Audience du site » (visiteurs, pages vues, temps par visite, part des pages des restaurants), ou « Audience de la fiche » quand le tableau est filtré sur un restaurant (visiteurs, temps moyen, provenances), et colonnes Visiteurs et Temps moyen du tableau par boutique ; administrateurs seulement.

**Vues des fiches restaurants** (tableau de bord de StoreLocatore) : comptées par le navigateur depuis StoreLocatore 2.21 ; avant, les fiches étant en cache jusqu'à minuit, seul le premier affichage après chaque vidage comptait.

Test : `wp eval-file tests/wp/test-bigm-audience.php --user=<admin>` (44 vérifications). Navigateur (iPhone 13, cookies refusés) : vues, provenance, entrée de visite, durée au départ de la page, affichage et clic de la popup, vue de la fiche comptée par StoreLocatore une seule fois.

## Accessibilité

Audit axe-core (ordinateur et mobile) : aucune erreur sur l'accueil, la carte, une catégorie, une fiche produit, les actualités et un article. Corrections de cette étape :

- niveaux de titres : sections dépliables de la fiche produit, colonnes du pied de page et cartes de la page Actualités en `h2` ;
- contraste des libellés de la barre d'onglets mobile ;
- repère `<main>` aussi sur les pages faites avec le Theme Builder ou le gabarit « Elementor pleine largeur » ;
- boutons des articles repris (blocs de l'éditeur) aux couleurs de la charte.

Reste, dans le plugin StoreLocatore (à corriger dans son dépôt) : les cartes de la liste des restaurants commencent par un `h3` sans `h2` au-dessus.

## Sécurité (socle 0.3)

| Sujet | Réglage |
|---|---|
| En-têtes | `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `X-Frame-Options: SAMEORIGIN`, `Permissions-Policy` (caméra, micro, paiement et USB coupés, géolocalisation réservée au site). Filtre `bigm_socle_headers`. |
| Comptes | Pas de liste des comptes dans l'API REST pour les visiteurs, pas de pages auteur (`/?author=1` renvoie à l'accueil), pas de nom d'auteur dans les aperçus oEmbed ni dans le plan du site |
| Déjà en place | XML-RPC bloqué, éditeur de fichiers coupé, préprod non indexée |

`Strict-Transport-Security` (HSTS) n'est pas posé par le socle : l'activer dans hPanel une fois le certificat SSL du domaine en place.

## Avant la mise en ligne

1. LiteSpeed Cache installé et actif (réglé par `bigm-core`, ci-dessus).
2. Reprise des articles lancée sur le site définitif, puis relue.
3. Régénérer les tailles d'images en WebP (`wp media regenerate --yes`).
4. Image de partage (Réglages Big M → Référencement) et descriptions des pages principales.
5. SMTP authentifié pour les e-mails des formulaires (boîte e-mail Hostinger du domaine, avec une extension SMTP légère).
6. Après la bascule : Search Console (plan du site), journal des adresses introuvables à surveiller les premières semaines.

## Tester

```bash
wp eval-file tests/wp/test-bigm-seo.php --user=IDENTIFIANT_ADMIN
```

Il fait 34 vérifications (redirections, référencement, WebP, cache des slides programmées, reprise sans contacter l'ancien site, en-têtes de sécurité). Il crée une page, un produit, un slider et un article, puis les supprime.

```bash
wp eval-file tests/wp/test-bigm-indexnow.php --user=IDENTIFIANT_ADMIN
```

IndexNow (file, envoi, refus, corbeille, API) sans contacter IndexNow (requêtes interceptées), et données structurées des restaurants (enseigne, menu). 27 vérifications.
