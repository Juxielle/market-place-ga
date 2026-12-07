# 03 — Architecture technique

Monolithe Laravel 13, PHP 8.3 minimum, avec version web et CLI à qualifier sur le forfait. Blade, Livewire 4, Tailwind CSS 4 et Vite pour les assets. Alpine fourni par Livewire. Sélectionner et verrouiller la chaîne Vite selon les contraintes du squelette et des plugins installés. Node sert à la compilation. MySQL 8.4 LTS, InnoDB, utf8mb4. Apache ou LiteSpeed sert l’application. Cron pilote le scheduler et les traitements bornés. SMTP assure les envois. Les files, le cache et les sessions utilisent MySQL par défaut. Docker est facultatif en local. [Laravel](https://laravel.com/php/docs/13.x/releases) · [PHP](https://www.php.net/supported-versions.php) · [Livewire](https://packagist.org/packages/livewire/livewire) · [Tailwind](https://tailwindcss.com/docs/installation/using-vite) · [MySQL](https://dev.mysql.com/doc/refman/8.4/en/which-version.html)

| Domaine | Responsabilité |
| --- | --- |
| Identité | Comptes, vérification, profils, sessions, RBAC et confidentialité |
| Catalogue | Taxonomie, lieux, annonces, médias et recherche |
| Collecte | Provenance, autorisations, imports, revendications et suivi |
| Communication | Favoris, conversations, notifications, contact et blocages |
| Administration | Modération, autorisations métier, audit, réglages et suivi |
| Commerce | Offres, boosts, abonnements, transactions et publicité |

Routes web et API appellent les mêmes actions métier. Les Form Requests valident les routes, les composants Livewire valident leurs entrées serveur, et les Policies et Gates protègent chaque opération. Les transactions verrouillent les agrégats avant les transitions concurrentes. Événements et Notifications partent après commit. Les jobs d’import, médias, rappels et rapprochement sont rejouables. Les tâches critiques de notification peuvent s’appuyer sur une boîte d’envoi persistée si leur livraison est requise après une interruption.

Recherche via un service Laravel et un index FULLTEXT MySQL sur titre et description, avec tests sur les mots courts, accents et mots ignorés. Utiliser les index relationnels pour filtres et mesurer avec EXPLAIN. La portée publique unique exclut les annonces expirées, masquées ou privées, y compris dans sitemap, médias et liens de contact. Cache public seulement avec invalidation lors des retraits et révocations. Prévoir métadonnées, Open Graph, URL canonique, sitemap, données structurées adaptées au type d’annonce, miniatures et chargement différé. [Recherche MySQL](https://dev.mysql.com/doc/refman/8.4/en/fulltext-search.html)

Conserver les originaux et preuves sur stockage privé. Les dérivés sont réencodés et délivrés après contrôle de visibilité. Le stockage local privé est la cible de lancement. S3 reste une évolution possible. Les dates sont persistées en UTC et localisées à l’affichage.
