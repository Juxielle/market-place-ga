# Maintenance et sauvegardes

Exporter une sauvegarde cohérente de la base avec l'outil du fournisseur ou un export transactionnel InnoDB si le compte le permet. Sauvegarder fichiers médias et preuves privées avec leur inventaire, configuration chiffrée et clés séparément, et conserver l'archive de la version déployée. Les écritures peuvent être suspendues durant une sauvegarde combinée si le fournisseur ne propose pas de snapshots coordonnés. Respecter la localisation et les durées de conservation validées.

Tester une restauration dans une base distincte et un document root isolé. Désactiver SMTP réel, tâches automatiques et fournisseurs de paiement durant l'exercice. Restaurer dans l'ordre version, configuration et clés, base, fichiers. Contrôler accès à une annonce, images, déchiffrement des preuves, confidentialité, commandes de migration et cohérence des files avant réactivation. Consigner date, point de reprise, temps de restauration, échecs et corrections. Définir objectifs et fréquence avant lancement.

Surveiller erreurs HTTP, espace, inodes, connexions DB, tâches Cron, échecs de jobs, délivrabilité SMTP, certificat TLS et expiration des sauvegardes. Retirer les outils temporaires et contrôler que les sauvegardes, journaux, fichiers .env et preuves restent hors document root.
