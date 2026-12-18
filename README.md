# Marketplace Gabon

Application Laravel 13, Blade, Livewire et Tailwind CSS. Production prévue sur hébergement mutualisé Apache ou LiteSpeed avec MySQL, SMTP et Cron.

## Démarrage local

Préparer PHP 8.3 à 8.5, Composer, Node 22.12+ et une base MySQL dédiée nommée marketplace_ga. Exécuter depuis la racine :

```powershell
Copy-Item .env.example .env
composer install
npm ci
npm run build
```

Dans .env, renseigner les paramètres MySQL et régler APP_ENV=local, APP_URL=http://127.0.0.1:8000, SESSION_SECURE_COOKIE=false et MAIL_MAILER=log. Les notifications de test sont alors écrites dans le journal local Laravel. Les e-mails réels nécessitent le SMTP configuré.

```powershell
php artisan key:generate
php artisan migrate
php artisan db:seed
php artisan serve
```

Créer un compte et vérifier son e-mail. Depuis un terminal de confiance, attribuer le rôle administrateur avec `php artisan marketplace:grant-admin adresse@example.com`. L’espace réservé est accessible via /administration.


Le seeder standard installe les catégories, les attributs et les communes de lancement. Pour charger les 25 annonces fictives illustrées sur une base de développement, dont le studio à louer à Ozangué, exécuter :

```powershell
php artisan db:seed --class=DemoCatalogSeeder
```

Les produits et services de démonstration ont chacun deux photos. Dans `database/seeders/data/demo-listings.php`, le premier élément de chaque annonce accepte un nom de fichier ou une liste ordonnée de noms WebP sans extension. La première photo sert de couverture. Le seeder complète les positions manquantes sans dupliquer les photos existantes.

Un compte vérifié peut déposer, modifier, publier et archiver ses annonces depuis **Mon compte → Mes annonces**. Les photos restent dans le stockage privé et sont servies par Laravel selon la visibilité de l’annonce.


## Recherche et contacts

La page /annonces filtre le catalogue. L’API publique commence à /api/v1/listings. Un membre vérifié peut ajouter un favori ou ouvrir une conversation depuis une fiche publique. Le propriétaire peut activer ou désactiver WhatsApp depuis l’édition de son annonce. Le numéro est uniquement transmis quand le visiteur choisit la redirection WhatsApp et que le consentement est actif.

## Tests

Créer une base MySQL jetable marketplace_ga_test. Configurer son hôte, son port et ses identifiants dans les variables d’environnement du terminal. La suite utilise cette base et réinitialise son schéma. Compiler les assets avant la suite, puis exécuter :

```powershell
php vendor/bin/pint --test
php artisan test
```

Consulter le [guide cPanel](docs/deploiement-cpanel.md), la [configuration Cron](docs/configuration-cron.md) et le [suivi de progression](docs/PROGRESSION.md).

### Collecte, vitrines et modération

Après `composer install`, `php artisan migrate` et `npm run build`, créer et vérifier les comptes e-mail du personnel. Depuis le terminal du projet, attribuer les rôles à des comptes distincts.

```bash
php artisan marketplace:grant-collector collecteur@example.test
php artisan marketplace:grant-admin gestionnaire@example.test
php artisan marketplace:grant-moderator moderateur@example.test
```

Le collecteur ouvre **Administration → Collecte d’annonces**. Il peut saisir une annonce ou prévisualiser un import CSV/XLSX. L’administrateur contrôle l’accord du propriétaire et le périmètre des photos avant de publier. Le tableau de bord signale les échéances sept jours avant l’expiration par défaut. Le délai se règle avec `MARKETPLACE_COLLECTION_REMINDER_DAYS`.

Depuis la fiche publique, le propriétaire peut demander la revendication avec son compte vérifié. L’administrateur vérifie son identité ou son contrôle des coordonnées d’origine hors plateforme, puis consigne la référence du contrôle avant le transfert. Les preuves originales sont conservées dans un espace privé accessible au personnel autorisé.

Dans **Mon compte**, le vendeur accède à ses statistiques et crée sa vitrine professionnelle. Le personnel peut confirmer ou retirer le badge dans **Administration → Vérification des professionnels** et traiter les signalements de messages dans le même back-office.

Le fichier d’import accepte jusqu’à 100 lignes. Utiliser les identifiants de `/api/v1/categories` et `/api/v1/locations`. Conserver les numéros et e-mails en cellules texte. Les sources admises sont `field`, `facebook`, `whatsapp`, `website`, `referral` et `other`. Pour `negotiable`, fournir `0` ou `1`. Une colonne `attribute_42` correspond à l’attribut numéro 42. Le rapport de prévisualisation indique les lignes à corriger.

Les formulaires affichent les caractéristiques de la sous-catégorie sélectionnée. Elles sont facultatives. La fiche affiche la valeur saisie ou la mention « Non renseigné ». Dans le catalogue, choisissez une sous-catégorie pour filtrer sur ses caractéristiques. Les identifiants des champs pour l’import CSV/XLSX figurent dans `/api/v1/categories`.

### Administration et paiements sandbox

Les administrateurs vérifiés ouvrent **Administration → Tableau de bord et gestion**, **Référentiels** ou **Monétisation**. Les modérateurs traitent les signalements. Un propriétaire peut contester une décision depuis **Mon compte → Décisions et recours**. Un autre modérateur traite le recours.

```bash
php artisan migrate
php artisan db:seed --class=OfferSeeder
npm run build
php artisan marketplace:reconcile-payments
```

Le seeder ajoute les offres manquantes et conserve les modifications tarifaires. En environnement `local`, un vendeur peut choisir une promotion pour une annonce visible, ou acheter un abonnement après avoir créé sa vitrine. Il sélectionne ensuite un résultat de simulation. Le journal et les remboursements simulés sont accessibles dans **Administration → Monétisation → Paiements**. Le rapprochement vérifie la cohérence du journal applicatif et des avantages, et expire les commandes en attente arrivées à échéance. Il peut être lancé périodiquement par Cron.
