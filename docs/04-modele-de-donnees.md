# 04 — Modèle de données MySQL

Le schéma ci-dessous est une cible par lots de migrations. Clés internes BIGINT, identifiants publics opaques pour annonces, dossiers et conversations. Clés étrangères explicites. Cascade limitée aux dépendances purement techniques. Archivage logique pour les annonces et profils selon les règles de rétention. Montants entiers en unité mineure, devise ISO et exposant de devise au besoin. XAF utilise zéro décimale.

| Tables | Données et relations |
| --- | --- |
| users, user_profiles, professional_profiles | Identifiants vérifiés et normalisés, profil 1:1, profil pro 1:1, zones et coordonnées publiques distinctes. E-mail et téléphone de connexion uniques s’ils existent. |
| roles, permissions, role_user, permission_role | Codes uniques et clés composites sur les pivots. Visiteur représenté par l’absence de session. |
| categories, category_attributes, locations | Arbres parent/enfant, slugs uniques dans une portée explicite, attributs typés et options. Pays, commune et quartier référencés avec hiérarchie validée. |
| listings, listing_attributes, listing_images | Référence publique unique, catégorie, lieu, créateur et titulaire distincts. Pour la collecte, titulaire compte nullable avant transfert. Valeur typée par annonce et attribut, média ordonné avec empreinte. |
| listing_sources, collection_records | Provenance terrain, Internet ou import, URL privée facultative, collecteur, date, données du propriétaire chiffrées, état et échéances. Dossier principal unique par annonce, sources multiples possibles. |
| owner_authorizations, authorization_media | Dossier, preuve privée, canal, dates, révocation et périmètre. Autorisation liée à la version du texte et aux empreintes des médias approuvés. |
| import_batches, import_rows | Fichier privé, mapping, empreinte, résultat et erreurs par ligne. Unicité lot/ligne et clé de rejeu pour la création. |
| listing_claims | Demandeur, annonce, challenge lié au téléphone enregistré, dates, résultat, décideur; index annonce et état. |
| conversations, conversation_participants, messages, user_blocks | Annonce et paire normalisée uniques par conversation, participants uniques, curseur de lecture, messages indexés par conversation et ID, blocage unique par paire orientée. |
| favorites, reports | Couple utilisateur/annonce unique. Signalement d’annonce ou de message avec cible explicite, statut et décision. |
| promotion_plans, listing_promotions, subscription_plans, subscriptions | Offres administrables, durée, prix, devise et conditions figées à l’achat; dates d’activation et d’expiration. |
| payment_transactions, payment_events, payment_refunds | Fournisseur, référence externe, état et montant attendus; événement et clé d’idempotence uniques par fournisseur; remboursements et rapprochement traçables. |
| advertising_campaigns, advertising_impressions, advertising_clicks | Campagne, visibilité, période, compteurs et événements minimisés selon la rétention. |
| notifications, sessions, password_reset_tokens, jobs, job_batches, failed_jobs, cache | Tables Laravel selon les pilotes choisis; challenges téléphone dédiés avec limites et expiration. |
| audit_logs, settings, privacy_requests, contact_events | Historique append-only, clés de configuration uniques, demandes de droits et comptage de contact sans données privées dans les logs. |

Index initiaux : visibilité et date/ID, catégorie et visibilité, lieu et visibilité, prix et devise, état et échéance de collecte, et attribut/valeur/annonce. Utiliser FULLTEXT pour titre et description. Examiner les plans sur un jeu représentatif avant d’ajouter des index composites supplémentaires.

Publication, révocation et revendication verrouillent le même agrégat annonce avant contrôle des préconditions. La revendication approuvée conserve les identifiants du collecteur et des preuves. Détection de doublons par source canonique, empreinte normalisée et rapprochement indicatif via HMAC du téléphone. Les correspondances indicatives exigent une décision humaine. Un retrait sépare la disparition publique immédiate de la purge selon rétention.

## Schéma livré en phase 2

Les migrations create_catalog_taxonomy et create_listings créent catégories, attributs, lieux, annonces, valeurs et photos. Les valeurs d’attribut sont validées selon leur définition avant stockage textuel. Les annonces portent des références ULID et une distinction entre créateur et titulaire; les règles supplémentaires de provenance et d’autorisation seront ajoutées avec la collecte. Les images sont réencodées en WebP avec miniature, hors document root. Le même contrôle de visibilité couvre les listes, les fiches et les photos publiques.

## Schéma livré en phase 3

Les migrations 000004 à 000006 ajoutent FULLTEXT sur titre et description et un index de prix, les favoris uniques, consentements WhatsApp chiffrés et événements de clic, et les conversations, participants, messages, blocages, signalements et notifications. Les lectures ont un curseur croissant par participant. La conversation est unique par annonce et paire acheteur/vendeur. Les blocages et envois verrouillent les deux comptes dans le même ordre. Les notifications d’échange référencent la conversation et le message; elles ne recopient pas le texte du message.
