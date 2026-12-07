# 09 — Déploiement mutualisé

Production sur Apache ou LiteSpeed, PHP et MySQL, avec SMTP, stockage local Laravel et exécution des tâches en Cron. Les dépendances et assets sont préparés localement ou en CI.

1. Qualifier le forfait avec la [matrice de compatibilité](compatibilite-hebergement-mutualise.md).
2. Construire et installer le package selon le [guide cPanel](deploiement-cpanel.md), y compris les migrations sans SSH.
3. Vérifier les tâches récurrentes avec la [configuration Cron](configuration-cron.md).
4. Préparer l'exploitation et tester la restauration selon le [plan de maintenance](maintenance-et-sauvegardes.md).

Au premier déploiement, exécuter le seeder standard après les migrations avec php artisan db:seed --force. Il initialise le référentiel de catégories, d’attributs et de communes. Le seeder de démonstration est réservé aux environnements de développement et de test.
