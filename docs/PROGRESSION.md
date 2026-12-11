# Progression

## Refonte design des surfaces publiques — 10 décembre 2026

- En-tête collant avec recherche centrale, menu et recherche repliés sur mobile, accents vert/or. Accueil avec recherche segmentée (mots-clés, catégorie, commune), raccourcis populaires, bandeau de confiance, tuiles de catégories illustrées, annonces sponsorisées et récentes, parcours en trois étapes et appel aux professionnels.
- Cartes d’annonces redessinées : carrousel de photos, favori direct, badges Exemple/Pro/Collectée, prix au mois pour les locations. Fiche publique avec galerie et visionneuse plein écran, informations clés, caractéristiques ou détails de location, carte de contact collante, actions mobiles et annonces similaires. Catalogue avec filtres en feuille inférieure sur mobile, puces de filtres actifs, tri et grille adaptative. Vitrines professionnelles harmonisées.
- Nouveaux composants : `resources/views/components/icon.blade.php` (jeu d’icônes SVG), `layout.blade.php`, `listing-card.blade.php`, `button.blade.php`, `field.blade.php`; jetons et classes utilitaires dans `resources/css/app.css` (chip, carte, champ, libellés). Les vues d’administration et de compte conservent leur structure.
- Relations `Listing::owner()`, `Listing::favorites()`, `User::professionalProfile()` et chargements anticipés (`images`, `owner.professionalProfile`, `is_favorite`) pour les cartes et la fiche. `CatalogController` fournit communes, groupes de filtres et annonces similaires; l’en-tête et le pied de page restent compatibles avec les contenus de démonstration et les tests existants.
- Recette : Pint réussi, compilation Vite réussie, 31 tests et 653 assertions réussis sur `marketplace_ga_test`. Accueil, catalogue filtré, fiche de location, fiche de vente, favoris, connexion et formulaire propriétaire vérifiés dans Chrome; recherche mobile, tiroir de filtres, visionneuse et copie du lien testés. Lighthouse : accessibilité, bonnes pratiques et SEO à 100 sur l’accueil.

## Maisons à louer — 10 décembre 2026

- Le catalogue de démonstration contient un studio à louer à Ozangué avec tous les champs de location renseignés. La villa de démonstration reste proposée à la vente. Les coordonnées du studio sont fictives et affichées sous forme de texte.

- Le formulaire affiche les champs de location lorsque la sous-catégorie Maisons et la transaction Location sont sélectionnées. Il regroupe logement, accès et équipements, eau, électricité, coûts et contacts. Le quartier Ozangué est disponible sous Libreville. La fiche affiche le loyer au mois et les détails renseignés.
- Le propriétaire peut autoriser jusqu’à trois liens d’appel et un bouton WhatsApp dans le formulaire. Les numéros sont chiffrés en base. Les coordonnées recueillies depuis le formulaire du collecteur restent privées.
- Migration `000016_add_house_rental_details_to_listings` appliquée sur Laragon. Recette MySQL isolée : 31 tests et 633 assertions. Dans Chrome à 390 × 844, sélection Vente/Location, publication fictive et fiche publique vérifiées. Pint et compilation Vite réussis.

## Complément collecte — 10 décembre 2026

- Le réviseur peut joindre un PDF, un JPEG ou un PNG de 2 Mo maximum lors de la validation. Le fichier est chiffré et conservé avec l’autorisation dans MySQL. Un lien signé valable dix minutes permet le téléchargement par un compte habilité à réviser la collecte. Les dossiers historiques restent accessibles par leur référence.
- Migration `000015_create_owner_authorization_proofs` appliquée sur Laragon. La suite PHPUnit a réussi sur MySQL isolé avec 30 tests et 603 assertions, dont le rejet d’un fichier HTML, le téléchargement du fichier original et le refus des accès sans signature ou sans rôle. Pint et compilation Vite réussis.
- Démarrage local selon le README. Sur une installation existante, appliquer `php artisan migrate` avant d’ouvrir les dossiers de collecte. Les prochaines tâches et les dépendances externes sont suivies dans TODO.md.

## Phase 0 — 7 décembre 2026

**État** · Audit et conception documentés. Phase 1 à démarrer après le compte rendu de phase 0.

- Dossier C:\laragon\www\market-place-ga vide à l’inspection initiale, y compris les fichiers cachés. Git 2.49.0 disponible mais aucun historique ni dépôt initialisé. Aucun fichier applicatif ni configuration de projet à préserver.
- PHP CLI 8.3.16, Composer 2.8.9 et modules PDO MySQL, GD, intl et zip disponibles. Binaire Laravel global absent du PATH. PHP local compatible avec le minimum de Laravel 13, à actualiser avant exposition.
- Le client MySQL Laragon 8.4.3 est présent hors PATH. Le ping TCP sur 127.0.0.1:3306 a échoué. Aucun schéma de recette vérifié.
- Docker CLI 29.5.3 et Compose 5.1.4 répondent. La connexion au moteur via le pipe par défaut échoue et le profil Docker utilisateur est inaccessible dans cette session.
- Node 22.16.0. Le lanceur npm échoue avec EPERM dans le profil utilisateur. L’appel direct à npm-cli.js sous Program Files donne npm 10.9.2.
- Laravel 13, Livewire 4, Tailwind CSS 4 et MySQL 8.4 LTS retenus. Version PHP définitive à qualifier sur le forfait mutualisé. PHP 8.3 local valide le seuil d’exécution du framework.
- Livrables : les dix documents de conception numérotés dans docs, ce journal et TODO à la racine.

Vérifications exécutées : inventaire, état Git, versions et modules PHP, présence des binaires, accès MySQL et moteur Docker, et consultation des références officielles. Cette phase documentaire ne comprend ni migrations, ni tests Laravel, ni interface fonctionnelle. Les commandes applicatives seront validées en phase 1.

## Reprise

Initialiser Git et Laravel 13 en préservant les documents. Démarrer un MySQL de recette isolé avec Laragon ou Docker local facultatif. Configurer MySQL dans le squelette avant migrations, implémenter authentification, rôles et composants de base, puis valider migrations, CI, build et parcours web.

## Mise à jour — hébergement mutualisé

Architecture de production révisée pour cPanel ou équivalent. Matrice fournisseur, guide de package et installation, migrations privées par Cron sans SSH, tâches bornées, sauvegarde et restauration documentés. Exemple de configuration créé sans valeurs secrètes. Le paquet applicatif et la recette nécessitent le projet Laravel et un forfait cible.

## Phase 1 — Fondations locales

- Laravel 13.45, Livewire 4.4 et Vite/Tailwind installés et verrouillés. Git initialisé. CI GitHub définie avec MySQL 8.4, sans exécution distante observée.
- Inscription, connexion, vérification et récupération par e-mail, révocation des sessions Livewire, rôles et accès au back-office. La commande marketplace:grant-admin exige un compte vérifié.
- Migrations comptes, sessions, cache, files et RBAC exécutées sur MySQL 8.4.3 vierge, puis annulées et rejouées.
- Recette locale : sept tests réussis, 43 assertions, Pint et compilation Vite réussis. Accueil, connexion, inscription, récupération et assets testés par HTTP. Formulaire vérifié dans Chrome en viewport 390 × 844.
- Commandes de démarrage dans README.md. Accès aux registres via terminal approuvé. Instance MySQL de recette isolée des bases Laragon.
- Restent à réaliser : parcours téléphone et OTP, SMTP réel, qualification et recette cPanel du forfait cible. Suite produit : catalogue, localisations, annonces, photos et fiches publiques.

## Phase 2 — Catalogue public et publication propriétaire

- Accueil, annonces récentes, catalogue paginé, pages catégories et sous-catégories, fiches publiques et espace Mes annonces. Rédaction, publication, modification et archivage par le propriétaire vérifié.
- Référentiel initial de six catégories, vingt et une sous-catégories, attributs immobiliers et automobiles, et trois communes. Le seeder fictif, réservé au développement, ajoute un quartier de démonstration et une annonce identifiable.
- Les nouvelles migrations sont 2026_12_07_000002_create_catalog_taxonomy et 2026_12_07_000003_create_listings. Le catalogue utilise des références publiques ULID. Les annonces actives expirent par défaut après 30 jours. Le tarif affiché est en FCFA.
- Photos multiples validées et stockées côté privé avec dérivés WebP. L’accès public utilise les règles de visibilité de l’annonce.
- Migrations exécutées sur MySQL 8.4.3 vierge, retirées et rejouées. Suite finale 10 tests réussis, 94 assertions; compilation Vite et Pint vérifiés. Accueil, catégorie et fiche fictive vérifiés dans Chrome à 390 × 844.
- Une première recette a réinitialisé la base fictive à cause de la variable DB_DATABASE héritée. Elle a été restaurée. La suite bloque désormais les bases autres que marketplace_ga_test; le refus sur la base fictive et la conservation de l’annonce ont été vérifiés.
- Démarrage dans README.md avec migration, seeder de référence et serveur local. Le forfait cPanel, SMTP réel et le parcours téléphone restent à qualifier. Suite produit : recherche MySQL, filtres, favoris, WhatsApp et messagerie; édition des référentiels via le back-office à la phase administration.

## Phase 3 — Recherche et contacts

- Formulaire de recherche sur l’accueil et catalogue avec filtres, tri et pagination. MySQL FULLTEXT assure la pertinence; les recherches courtes utilisent une correspondance littérale sur le titre. Le site et l’API partagent le service de recherche et la portée de visibilité.
- API v1 en lecture publique pour annonces, catégories et localisations. Favoris uniques par compte. Contact WhatsApp configurable et révocable par le propriétaire. Le numéro est chiffré et transmis uniquement à la redirection consentie vers WhatsApp. Comptage par annonce sans identifiant visiteur.
- Conversations privées liées à une annonce, messages texte, notifications internes, historique paginé, lecture, blocage/déblocage et signalements. Livewire actualise la première page visible toutes les 15 secondes. Le traitement administratif des signalements sera ajouté avec la modération.
- Fichiers structurants : routes/api.php, routes/web.php, app/Services/ListingSearch.php, app/Services/ConversationService.php, app/Livewire/ConversationHistory.php, contrôleurs, vues et tests Feature ContactTest et SearchTest.
- Migrations 000004_add_listing_search_indexes, 000005_create_listing_contacts et 000006_create_messaging_tables. Base MySQL 8.4.3 vierge migrée; les trois nouvelles migrations ont été annulées puis rejouées.
- Validation locale : 14 tests et 193 assertions réussis, compilation Vite et Pint réussis. Filtres rendus dans Chrome à 390 × 844 avec l’annonce fictive attendue. L’API HTTP renvoie le même résultat. Actualisation Livewire, lecture, notifications, signalements et blocage testés. La recette WhatsApp vérifie la redirection avec un numéro fictif sans envoyer de message externe.
- Démarrage : après configuration locale, npm ci, npm run build, php artisan migrate, php artisan db:seed puis php artisan serve. Les lignes directrices cPanel restent dans le guide de déploiement.
- Suite : collecte terrain et Internet, autorisations par périmètre, imports CSV/XLSX, doublons, revendication et rappels.

## Correctif du démarrage Laragon

Le domaine local market-place-ga.test utilise la base marketplace_ga et un compte MySQL dédié avec caching_sha2_password. L’identifiant MySQL vide provoquait l’erreur 500 dès l’ouverture de la session Laravel. Les neuf migrations et le seeder de référence ont été appliqués à cette base. Une expression Blade incomplète a aussi été corrigée sur le formulaire de compte et couverte par un test ciblé. Accueil, catalogue, connexion, inscription, récupération et API catégories ont répondu HTTP 200 sur Laragon.

## Refonte de la vitrine et catalogue de démonstration

Accueil illustré, navigation simplifiée, fiches avec visuel principal, cartes et filtres du catalogue redessinés. Le seeder DemoCatalogSeeder charge 24 annonces fictives réparties dans six catégories à Libreville, Akanda et Owendo, avec badge Exemple, prix illustratifs et photos générées. Il s’exécute dans les environnements local et testing et peut être relancé. Sur Laragon, deux exécutions successives ont produit 24 références uniques et les 24 miniatures WebP ont répondu en HTTP 200. La page d’accueil, les catégories, une fiche, le catalogue et la connexion ont été vérifiés. Compilation Vite validée.

Visuels créés avec l’outil imagegen intégré. Le bandeau et les icônes photo de catégories sont dans public/images/marketplace. Les 24 sources WebP sont dans database/seeders/assets/demo-listings et sont importées dans le stockage privé Laravel à l’exécution du seeder.

### Prompts des visuels

```text
Bandeau — Create one premium photorealistic editorial banner for a Gabon local marketplace site. Landscape wide 3:2. A modern tropical waterfront neighborhood inspired by Libreville, Gabon, warm late afternoon, modern cream villas at right framed by lush tall palms, bay water and soft horizon beyond, warm sun and muted deep greens, elegant real travel and architecture photography. Center-right visual focus. Natural atmosphere. No writing, no lettering, no visible business sign, no watermark.
immo — Create a single landscape 2 by 2 photo contact sheet for a premium marketplace in Gabon. Four edge-to-edge independent editorial photographs in four exact equal rectangular quadrants. Absolutely no gutter, border, divider, overlap, text or watermark. The central horizontal and vertical boundaries are mathematically centered; the photographs will be extracted individually. Top left: sunlit furnished city apartment with ivory sofa and balcony. Top right: modern white tropical villa exterior with pool and palms. Bottom left: open green building plot framed by palms in Akanda. Bottom right: bright contemporary empty commercial office interior. Natural color, soft compelling daylight, polished realistic commercial photography, unbranded, crisp composition with subject comfortably centered in each quadrant, no typography.
voitures — Create a single landscape 2 by 2 photo contact sheet for a premium marketplace in Gabon. Four edge-to-edge independent editorial photographs in four exact equal rectangular quadrants. Absolutely no gutter, border, divider, overlap, text or watermark. The central horizontal and vertical boundaries are mathematically centered; the photographs will be extracted individually. Top left: white compact SUV parked by tropical architecture. Top right: dark blue double-cab pickup parked on a quiet paved road. Bottom left: black and silver city motorcycle side view at a modern building. Bottom right: white medium cargo truck parked on a clean warehouse apron. Natural color, soft compelling daylight, polished realistic commercial photography, unbranded, crisp composition with subject comfortably centered in each quadrant, no typography.
produits — Create a single landscape 2 by 2 photo contact sheet for a premium marketplace in Gabon. Four edge-to-edge independent editorial photographs in four exact equal rectangular quadrants. Absolutely no gutter, border, divider, overlap, text or watermark. The central horizontal and vertical boundaries are mathematically centered; the photographs will be extracted individually. Top left: dark mirrorless camera and lens on warm studio tabletop. Top right: low solid wood coffee table in a linen living room. Bottom left: folded cream and indigo linen shirts on a wood display. Bottom right: compact stainless refrigerator in a warm modern kitchen. Natural color, soft compelling daylight, polished realistic commercial photography, unbranded, crisp composition with subject comfortably centered in each quadrant, no typography.
services — Create a single landscape 2 by 2 photo contact sheet for a premium marketplace in Gabon. Four edge-to-edge independent editorial photographs in four exact equal rectangular quadrants. Absolutely no gutter, border, divider, overlap, text or watermark. The central horizontal and vertical boundaries are mathematically centered; the photographs will be extracted individually. Top left: Black Gabonese plumber working under a contemporary kitchen sink. Top right: Black Gabonese woodworker sanding a custom wood cabinet in a light workshop. Bottom left: Black Gabonese technician examining a compact car engine in a neat workshop. Bottom right: Black Gabonese cleaning professional wiping a light modern kitchen counter. Natural color, soft compelling daylight, polished realistic commercial photography, unbranded, crisp composition with subject comfortably centered in each quadrant, no typography.
livraison — Create a single landscape 2 by 2 photo contact sheet for a premium marketplace in Gabon. Four edge-to-edge independent editorial photographs in four exact equal rectangular quadrants. Absolutely no gutter, border, divider, overlap, text or watermark. The central horizontal and vertical boundaries are mathematically centered; the photographs will be extracted individually. Top left: small white parcel delivery van outside a modern tropical apartment building. Top right: kraft shopping bags filled with fresh produce on a sunny doorstep. Bottom left: Black Gabonese bicycle courier holding a small paper parcel near a tropical gate. Bottom right: courier loading neatly stacked blank cardboard boxes into a white delivery van. Natural color, soft compelling daylight, polished realistic commercial photography, unbranded, crisp composition with subject comfortably centered in each quadrant, no typography.
location — Create a single landscape 2 by 2 photo contact sheet for a premium marketplace in Gabon. Four edge-to-edge independent editorial photographs in four exact equal rectangular quadrants. Absolutely no gutter, border, divider, overlap, text or watermark. The central horizontal and vertical boundaries are mathematically centered; the photographs will be extracted individually. Top left: portable cordless drill and batteries on a workshop bench. Top right: elegant outdoor event canopy with rows of chairs in a tropical garden. Bottom left: compact yellow pressure washer with coiled hose on terrace. Bottom right: pair of portable PA speakers at an outdoor event setup. Natural color, soft compelling daylight, polished realistic commercial photography, unbranded, crisp composition with subject comfortably centered in each quadrant, no typography.
```

## Phase 4 — Collecte et revendication

- Saisie terrain ou Internet par un compte collecteur. L’annonce reste en attente et le collecteur reste distinct du propriétaire. Le nom du propriétaire, ses coordonnées et les références des preuves sont chiffrés.
- Un administrateur distinct valide le texte et les médias avant publication. Le retrait conserve les références d’autorisation. La revendication transfère l’annonce après contrôle administratif manuel de l’identité ou du contact d’origine.
- Import CSV/XLSX avec OpenSpout 4.29.0, prévisualisation, rapport par ligne et détection des doublons. Les lignes valides confirmées restent en attente de contrôle.
- Tableau de bord par jour, source, catégorie et collecteur, taux d’autorisation et échéances. La disponibilité se reconfirme dans le back-office. L’échéance masque automatiquement l’annonce publique.
- Limites de ce lot : preuves conservées par référence, rappels affichés dans le tableau de bord, et dédoublonnage centré sur les imports. Ajouter notifications planifiées, suivi historique des doublons et états de vente/location si nécessaires à la recette complète.

## Phase 5 — Premier lot vendeur, professionnels et modération

- Mes annonces affiche favoris, clics WhatsApp et conversations par annonce. Les vitrines publiques affichent la description, la zone d’intervention, un e-mail facultatif et les annonces actives. Le personnel vérifie ou révoque le badge avec décision auditée.
- Le personnel traite les signalements de messages. Un signalement retenu masque le message pour les participants, en préservant son contenu pour la modération et la trace de décision.
- Nouveaux parcours dans `app/Http/Controllers`, `resources/views/collection`, `resources/views/moderation`, `resources/views/professionals` et `routes/web.php`. Migrations 000007 à 000010, dépendance verrouillée et rôles CLI dans `routes/console.php`.
- Vérification sur la base MySQL isolée `marketplace_ga_test` : 20 tests, 313 assertions. Pint et Vite réussis. Les quatre migrations sont appliquées sur Laragon. Accueil, annuaire professionnel et API des annonces répondent en HTTP 200. Les 24 annonces de démonstration sont présentes.
- Commandes de lancement et attribution des rôles dans README. Suite : logos, référentiels administrables, signalements d’annonces et d’utilisateurs, suspensions et recours. Puis phase 6 : promotions, abonnements, publicités et paiements sandbox.

## Phases 5 et 6 — Administration et monétisation

- Phase 5 complétée sur Laragon. `AdministrationController`, `ReferenceAdminController` et `ContentModerationController` ajoutent le tableau de bord, les rôles opérationnels, le contrôle des annonces et médias, les catégories, attributs, communes et quartiers, les signalements de comptes et annonces, les suspensions, les recours indépendants et le journal d’audit. Les vitrines acceptent un logo réencodé en WebP.
- Phase 6 livrée en sandbox. `PaymentService`, ses adaptateurs et les contrôleurs de paiement et de monétisation gèrent des offres éditables, les promotions avec placement sponsorisé, les abonnements professionnels, les publicités programmées et leurs compteurs. Les confirmations signées et idempotentes déclenchent l’avantage. Les remboursements et les écarts sont visibles dans le journal. La tâche de rapprochement local est planifiée toutes les quinze minutes.
- Migrations `000011_complete_administration` et `000012_create_monetization` appliquées sur Laragon, annulées puis rejouées sur la base MySQL isolée. Une seconde exécution du seeder a conservé sept offres. Les 24 annonces de démonstration sont présentes et les pages publiques vérifiées répondent en HTTP 200.
- Recette finale locale : PHPUnit 27 tests et 426 assertions, Pint et compilation Vite réussis. Couverture ajoutée dans `AdministrationTest` et `MonetizationTest`. Le rapprochement local a fonctionné et le planning apparaît dans `php artisan schedule:list`.
- Commandes : `php artisan migrate`, `php artisan db:seed --class=OfferSeeder`, `npm run build`, `php artisan marketplace:reconcile-payments`. Voir le README pour l’accès par rôle.
- Limites : contrôle d’identité manuel, quotas annoncés configurables, rapprochement limité au journal local et aucun règlement réel en sandbox. Les intégrations Airtel Money et Moov Money Gabon attendent les accès et la documentation officiels. La suite produit est la phase 7.

## Préparation au lancement — 9 décembre 2026

- Collecte : rappels internes horaires, limités à 100 dossiers par passage et dédupliqués par échéance. Historique des lignes de doublons détectées à la prévisualisation, sans contenu des lignes importées. Les réviseurs peuvent clôturer une annonce collectée à vendre ou à louer avant son transfert.
- Référencement : métadonnées, URL canoniques, Open Graph, données structurées de fiche et sitemap par type. L’indexation reste désactivée par défaut et les démos sont exclues du sitemap.
- Sécurité : en-têtes anti-cadrage, anti-interprétation MIME, CSP de base et HSTS sous HTTPS en production. Les espaces privés et les liens vers WhatsApp ou les annonceurs demandent une réponse sans mise en cache. Dans le navigateur, ces liens passent par une page intermédiaire avec la destination affichée.
- Recette locale : 28 tests, 483 assertions. Pint, Vite et les audits des dépendances PHP de production et npm ont réussi. La nouvelle migration a été annulée puis rejouée sur MySQL 8.4.3. Un export transactionnel a restauré 24 annonces, 24 enregistrements de photos et 16 migrations dans un second schéma. Les 48 fichiers WebP restaurés ont les mêmes empreintes SHA-256. MySQL a utilisé l’index FULLTEXT pour la requête de recherche contrôlée.
- Dans Chrome à 390 × 844 sur la base restaurée, vérification du lien d’évitement au clavier, de la recherche, de la photo WebP, de la page intermédiaire WhatsApp, de la connexion et de Mes annonces. L’archive privée cPanel contient les dépendances PHP de production et les assets compilés. Le démarrage Artisan et le scheduler ont été vérifiés dans la copie du paquet.
- Recette à effectuer sur l’hébergement cible : HTTPS, SMTP, Cron, performance, isolation du document root, données et fichiers privés, restauration selon les mécanismes du fournisseur. La validation juridique et les accès des opérateurs SMS et Mobile Money restent ouverts.

## Refonte des espaces administration et personnel — 11 décembre 2026

- Socle visuel commun : navigation latérale collante `workspace-nav`, fil d’Ariane, en-têtes de page, cartes de statistiques et panneaux réutilisables. Le layout détecte les pages `administration/*`, `mon-compte/*` et `messagerie/*` et affiche la grille `16rem + contenu` sur grand écran. Sur mobile, la navigation se replie en un sélecteur dépliable au-dessus du contenu.
- Administration : tableau de bord, gestion des comptes et annonces, référentiels, collecte, import, contrôle de collecte, signalements de messages, signalements et recours, vérification des professionnels, monétisation, campagnes et journal des paiements. Les écrans conservent les mêmes routes, formulaires, textes et identifiants.
- Espace personnel : vue d’ensemble, mes annonces, formulaire de dépôt et modification, contact WhatsApp, favoris, messagerie et conversation, vitrine professionnelle, offres et paiements, décisions et recours, vérification d’adresse, sessions et formulaires de connexion. Les écrans de connexion et d’inscription reprennent l’identité verte et or de la vitrine.
- Composants ajoutés ou revus : `page-header`, `breadcrumb`, `stat-card`, `panel`, `workspace-links`, `workspace-nav`, cartes de destination et états vides. Le jeu d’icônes SVG a été étendu pour la modération, la monétisation, la messagerie et les formulaires.
- Pages transverses alignées : erreurs 403, 404, 419, 429, 500 et 503, page intermédiaire des liens externes, historique de conversation Livewire et messages de validation.
- Accès : séparation stricte des deux espaces. Un compte disposant de `access-backoffice` est redirigé vers `/administration` après connexion, même si une URL client était mémorisée, et n’a plus accès aux routes de l’espace client (middleware `client.account`, réponse 403). Un compte client reste sur `/mon-compte` et reçoit une réponse 403 sur les routes d’administration. L’avatar, le menu mobile et la navigation latérale n’affichent que les liens correspondant à l’espace du compte.
- Recette : 32 tests et 665 assertions réussis, Pint et compilation Vite réussis, cache Blade reconstruit. Vérification dans Chrome à 1440 × 900 et 390 × 844 sur les écrans admin et client, sans débordement horizontal ni image cassée. Les données de démonstration supplémentaires utilisées pour la recette visuelle sont locales et ne font partie d’aucun seeder.
- Limites : la refonte reste sans changement de contrat fonctionnel, hors séparation stricte des accès admin/client ; les parcours, validations, permissions et contrats des services restent inchangés.
