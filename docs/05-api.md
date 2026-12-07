# 05 — Contrat cible API

Préfixe /api/v1. JSON UTF-8, dates ISO 8601, références publiques opaques, pagination avec liens et métadonnées. API Resources en liste explicite. Routes publiques soumises à la même règle de visibilité que Blade. Authentification par session et CSRF en web et tokens Laravel Sanctum à portée limitée pour les intégrations API qui le nécessitent. Les Policies s’appliquent aux deux.

| Méthodes et ressources prévues | Accès |
| --- | --- |
| GET /categories, /locations, /listings, /listings/{ref} | Public |
| POST /listings, PATCH et DELETE /listings/{ref} | Compte autorisé et titulaire selon l’opération |
| PUT et DELETE /listings/{ref}/favorite, POST /listings/{ref}/claims | Compte authentifié, contrôles spécifiques |
| GET et POST /conversations, GET et POST /conversations/{ref}/messages | Participants et compte autorisé |
| GET et POST /collection-records, POST /collection-records/{ref}/authorizations | Personnel habilité; preuves par route privée autorisée |
| POST /collection-records/{ref}/publish, POST /claims/{ref}/approve | Personnel disposant de la permission correspondante |
| POST /payments, GET /payments/{ref}, POST /webhooks/payments/{provider} | Titulaire pour les transactions, authentification fournisseur pour webhook |

GET /listings prévoit q, category, commune, district, transaction, min_price, max_price, currency, attributes, sort et page. Attributs autorisés selon catégorie. Un tri prix se fait dans une devise précise. Tri stable par ID en dernier critère.

Statuts 401 pour authentification requise, 403 pour permission refusée, 404 pour ressource hors visibilité, 409 pour conflit métier, 422 pour validation et 429 pour limitation. Les commandes sensibles acceptent une clé d’idempotence liée à l’acteur, à l’opération et à l’empreinte de charge. Un payload différent avec la même clé produit un conflit. Les réponses publiques omettent contacts privés, sources, preuves et identité interne des collecteurs.

## API publique livrée en phase 3

Les quatre routes GET /api/v1/listings, /api/v1/listings/{ref}, /api/v1/categories et /api/v1/locations sont disponibles sans compte et limitées en fréquence. Les annonces utilisent les mêmes filtres et règles de visibilité que le site public. Le détail fournit description, caractéristiques et liens des photos; les réponses omettent les coordonnées, les identifiants des comptes et les chemins de stockage.

Exemple de requête : GET /api/v1/listings?q=appartement&category=appartements&commune=libreville&sort=price_asc. Les tris acceptent recent, relevance, price_asc et price_desc. Pour les caractéristiques, passer par exemple attributes[surface]=42 avec la sous-catégorie correspondante. Un quartier exige sa commune. Le prix et le tri par prix sont évalués dans une seule devise. Les erreurs de validation et de visibilité de ces routes sont renvoyées en JSON.

Les écritures de favoris, de contact et de messagerie sont disponibles dans les routes web avec vérification du compte pour les favoris et la messagerie, et CSRF. Les contrats API d’écriture restent des cibles ultérieures.
