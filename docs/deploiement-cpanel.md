# Déploiement cPanel

## Préparer le package

Depuis une copie propre de la version à livrer, sur une plateforme Linux de build local ou en CI, utiliser la version PHP retenue pour l'hébergement et vérifier ses extensions. Après création des lockfiles et des scripts applicatifs, exécuter :

```sh
composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction
composer check-platform-reqs --no-dev
npm ci
npm run build
```

Archiver application, vendor, migrations, public, build et fichiers nécessaires au démarrage, y compris public/.htaccess. Exclure .env, secrets, node_modules, public/hot, Git, logs, caches locaux de configuration et données locales. Conserver le manifeste du build et vérifier l'archive avant transfert. Le package inclut les assets compilés et les dépendances PHP.

## Installer la version

1. Activer HTTPS dans le panneau et sélectionner la version PHP du domaine. Créer la base et son utilisateur via cPanel. Relever les noms complets préfixés et accorder les droits nécessaires sur cette base uniquement.
2. Envoyer l'archive via SFTP si disponible ou le gestionnaire de fichiers. Extraire sous le compte, dans un chemin privé, par exemple /home/COMPTE/marketplace. Configurer le document root sur /home/COMPTE/marketplace/public.
3. Si public_html est imposé, y copier uniquement le contenu de public avec les fichiers cachés. Adapter les chemins de index.php vers storage/framework/maintenance.php, vendor/autoload.php et bootstrap/app.php dans l'application privée, puis lier le chemin public de Laravel à public_html pour Vite et les utilitaires. Tester la correspondance des assets et des chemins Artisan dans cette disposition.
4. Créer .env dans le dossier privé à partir de l'exemple. Renseigner APP_URL en HTTPS, APP_DEBUG=false, APP_KEY générée en lieu sûr et conservée entre versions, accès DB et SMTP. Limiter les droits d'écriture du compte PHP à storage et bootstrap/cache lorsque le fournisseur le permet.
5. Après sauvegarde, exécuter les migrations via SSH ou terminal du panneau si accessible. Sans ces accès, configurer temporairement une tâche Cron privée qui invoque un script hors document root avec chemin absolu vers le PHP CLI et `artisan migrate --force`. Fixer un verrou atomique et conserver le code de sortie dans un journal privé. Supprimer l'entrée et le script après exécution vérifiée. En cas d'échec, examiner le journal et l'état des migrations avant de relancer. La commande ne passe par aucune route HTTP.
6. Garder `MARKETPLACE_INDEXABLE=false` pendant la recette. Après validation, activer `MARKETPLACE_INDEXABLE=true` sur le domaine HTTPS public et vérifier `/robots.txt`, `/sitemap.xml` et la présence des seules annonces visibles dans les sous-sitemaps.
7. Configurer les tâches régulières selon [Configuration Cron](configuration-cron.md). Tester HTTPS, accès à un asset Vite, réécriture des routes, SMTP, envoi d'images, connexion, formulaires, file et scheduler. Recetter les paiements en préproduction avec le fournisseur de test autorisé. Vérifier que les URL .env, vendor, bootstrap et storage privé renvoient 403 ou 404 et que les objets privés nécessitent une autorisation.

En mise à jour, préserver .env et les médias, suspendre le traitement par Cron pendant les opérations incompatibles, vérifier la migration et relancer les tâches. Conserver une version précédente et appliquer le protocole de [restauration](maintenance-et-sauvegardes.md) si le schéma et le code divergent.
