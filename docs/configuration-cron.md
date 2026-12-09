# Configuration Cron

Configurer PHP CLI et les chemins absolus du compte dans Cron Jobs. Exemple à adapter, si le forfait autorise la minute :

```cron
* * * * * cd /home/COMPTE/marketplace && /CHEMIN/PHP/CLI artisan schedule:run >> storage/logs/cron-scheduler.log 2>&1
* * * * * cd /home/COMPTE/marketplace && /usr/bin/flock -n /home/COMPTE/marketplace/storage/framework/queue.lock /CHEMIN/PHP/CLI artisan queue:work database --stop-when-empty --max-time=40 --max-jobs=10 --timeout=20 --memory=128 --tries=3 >> storage/logs/cron-queue.log 2>&1
```

Ces valeurs de départ sont à ajuster aux quotas. Le verrou de file est distinct de celui des tâches planifiées. Si flock est absent, prévoir un lanceur CLI avec verrou PHP acquis pendant l'exécution ou une commande planifiée à verrou Laravel sur cache database, après qualification des fonctions utilisées par le scheduler sur le forfait. Aucun accès root n'est nécessaire. [Scheduler Laravel](https://laravel.com/php/docs/13.x/scheduling) · [Queues Laravel](https://laravel.com/php/docs/13.x/queues)

Le délai de 40 secondes est vérifié entre les jobs. Fixer les délais réseau et découper import, images et rapprochement pour rester dans la fenêtre. Garder retry_after au-dessus du délai réel d'un job, avec une marge, par exemple 90 secondes pour un timeout effectif de 20 secondes. Vérifier PCNTL pour l'application du timeout de Laravel et les plafonds réels du forfait. Lorsque le Cron le plus fréquent est toutes les cinq minutes, aligner les expressions du scheduler et la cadence du traitement; les délais de notifications et d'import suivent cette cadence.

Le rapprochement des paiements s’exécute toutes les quinze minutes. `marketplace:remind-availability` s’exécute toutes les heures et traite jusqu’à 100 dossiers par passage. Il enregistre un rappel interne par échéance pour le collecteur. Reconfirmer la disponibilité permet un nouveau rappel à la prochaine échéance.

Prévoir jobs, failed_jobs et job_batches selon les fonctionnalités. Consulter les échecs et relancer uniquement les jobs identifiés après correction, via CLI ou tâche Cron temporaire. Suivre l'âge des jobs, les échecs et le dernier passage du scheduler. Purger ou faire tourner les journaux via le mécanisme du panneau ou une tâche bornée.
