# Compatibilité hébergement mutualisé

Laravel 13 et Livewire 4 sont la cible de développement. Laravel 13 exige PHP 8.3 minimum et prend en charge PHP 8.3 à 8.5. Les offres documentées par o2switch et Infomaniak illustrent la disponibilité de ces versions sur du mutualisé. Le fournisseur et le forfait de production restent à qualifier, y compris la localisation des données et des sauvegardes. [Laravel](https://laravel.com/php/docs/13.x/releases) · [o2switch](https://faq.o2switch.fr/cpanel/logiciels/hebergement-php-multi-version/) · [Infomaniak](https://www.infomaniak.com/fr/support/faq/2053/modifier-la-version-php-utilisee-par-un-site-web)

| Vérification | Exigence |
| --- | --- |
| PHP web et Cron | PHP 8.3–8.5 maintenu, version et modules cohérents sur les deux SAPI. Vérifier les exigences des dépendances verrouillées. |
| Modules Laravel | Ctype, cURL, DOM, Fileinfo, Filter, Hash, Mbstring, OpenSSL, PCRE, PDO, Session, Tokenizer, XML et support JSON intégré à PHP. |
| Modules métier | pdo_mysql, BCMath, GD, Intl, Zip, XMLReader, XMLWriter et SimpleXML. PCNTL côté CLI à vérifier pour les délais par job. |
| SQL | MySQL 8, recette de référence 8.4 LTS. Valider InnoDB, utf8mb4, FULLTEXT, contraintes et migrations sur la version réelle. |
| Serveur web | Apache ou LiteSpeed avec réécriture Laravel, document root isolé, HTTPS et règles d'accès vérifiables. |
| PHP CLI sans SSH | Cron du panneau capable de lancer PHP CLI avec chemins absolus et de journaliser le résultat. |
| Quotas | Confirmer fréquence Cron, durée, CPU, mémoire, uploads et corps HTTP, connexions SQL, disque, inodes et rotation de logs. |
| Réseau | SMTP sortant sur le port retenu, HTTPS sortant pour les fournisseurs autorisés, webhooks entrants HTTPS. |
| Exploitation | Accès gestionnaire de fichiers ou SFTP, restauration en compte ou schéma isolé, politique de sauvegarde des médias et localisation contractuelle. |

Vérifier les extensions sur la version réellement utilisée par le site et par Cron. Le panneau peut proposer un autre binaire PHP pour Cron. Tester aussi les fonctions CLI restreintes et la capacité de terminer un traitement dans les limites du forfait. Les offres dont la fréquence Cron est supérieure à une minute exigent une cadence du scheduler compatible avec les tâches planifiées. [Exigences Laravel](https://laravel.com/php/docs/13.x/deployment) · [cPanel MultiPHP](https://docs.cpanel.net/cpanel/software/multiphp-manager-for-cpanel/)
