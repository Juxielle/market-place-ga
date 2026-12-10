# 10 — Plan de tests et de recette

| Domaine | Scénarios minimaux |
| --- | --- |
| Fondations | Installation propre MySQL, aller-retour des migrations en base jetable, inscription e-mail et téléphone selon phase de livraison des canaux, vérification et récupération, sessions et matrice des rôles. |
| Catalogue et API | CRUD propriétaire, refus IDOR, validations, images et attributs, visite anonyme, pagination et sérialisation sans PII. |
| Recherche | FULLTEXT sur MySQL, accents et mots courts, catégories et quartiers, limites de prix, tri stable, expiration et retrait exclus. |
| Communication | Favori unique, WhatsApp en opt-in avec compte de clics, accès membre, lecture, notification, blocage, signalement. |
| Collecte | Saisie terrain/Internet, publication interdite sans preuve, portée texte/photos/contact, révocation, échéance et doublons. CSV et XLSX, mapping, erreurs par ligne, réimport et reprise de lot après échec. Vérifier le rejet d’un type de justificatif non autorisé et le téléchargement via un lien signé réservé aux réviseurs. |
| Revendication | Challenge valide et expiré, téléphone incorrect, accès interdit, validation concurrente, transfert unique et notification du collecteur. |
| Administration | Modération, audit, droits sur les preuves, échec d’auto-élévation et traitement des demandes de confidentialité. |
| Paiement | Simulation, webhook invalide, montant différent, doublon et concurrence, absence d’activation sur retour navigateur, remboursement et rapprochement. |
| Exploitation | Package, document root isolé, SMTP, uploads, Cron et déploiement sans SSH, vérification responsive, clavier, sauvegarde et restauration en isolation. |

Tests unitaires pour transitions, règles et paiements. Feature tests pour HTTP, Livewire et API. Tests d’intégration avec MySQL 8.4 isolé pour index, migrations, contraintes et transactions. Les fixtures sont fictives. En CI, installer avec les lockfiles, vérifier style et dépendances, compiler les assets, migrer MySQL et lancer la suite. Consigner commandes, résultats et parcours navigateur vérifiés à chaque phase.

### Recette collecte et premier lot administration

- `CollectionTest` couvre la séparation collecteur/propriétaire, la validation administrative, l’accord de diffusion des médias, la protection des coordonnées, l’expiration, la reconfirmation, la revendication et le retrait.
- `CollectionImportTest` couvre CSV et XLSX, les colonnes, les doublons et l’absence de visibilité publique à l’import.
- `ProfessionalProfileTest` couvre la vitrine, l’e-mail public facultatif, le badge et le rejet d’une validation administrative obsolète.
- `ContactTest` vérifie aussi le traitement d’un signalement, le journal de décision et le masquage du message pour les participants.

### Recette des phases 5 et 6

- `AdministrationTest` vérifie les rôles, les référentiels, l’envoi de logo, le masquage d’annonces, la suspension, les recours indépendants et les journaux de décision.
- `MonetizationTest` couvre l’idempotence de la commande et de la confirmation, la vérification de signature et de montant, la promotion, l’abonnement, les échecs, les remboursements partiels et complets, la désactivation du sandbox en production et les compteurs publicitaires.

### Recette locale de préparation au lancement

- Le catalogue HTTP et les sitemaps partagent la portée de visibilité. Vérifier les brouillons, les annonces expirées et les annonces de démonstration, ainsi que le refus d’indexation des pages privées et des résultats filtrés.
- La recette collecte couvre également la publication sans photo, le rappel planifié sans doublon, la reconfirmation et la clôture d’une vente.
- Dans un navigateur sur l’hébergement cible, contrôler au clavier une publication et une recherche, la page intermédiaire WhatsApp, les formulaires Livewire et la navigation mobile. Mesurer l’accueil, le catalogue filtré et une fiche avec plusieurs photos. Vérifier SMTP, Cron, accès privés, sauvegarde et restauration en isolation.
