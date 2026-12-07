# 07 — Monétisation

Publication standard gratuite. Les tarifs ci-dessous alimenteront un seeder de catalogue initial et seront éditables dans le back-office. L’achat fige montant, devise, durée et version de l’offre.

| Offre | Durée | Prix initial XAF |
| --- | ---: | ---: |
| Boost | 3 jours | 1 000 |
| Boost Plus | 7 jours | 2 500 |
| Premium annonce | 15 jours | 4 000 |
| Vedette | 30 jours | 7 500 |
| Pro | Mensuel | 10 000 |
| Business | Mensuel | 20 000 |
| Premium pro | Mensuel | 35 000 |

Le placement sponsorisé porte un libellé explicite et reste soumis à la visibilité et à la modération. Prévoir vitrines, campagnes et prestations premium configurables. Le renouvellement des abonnements dépend des capacités contractuelles et des choix validés pour chaque fournisseur.

PaymentService pilote des adaptateurs. Le fournisseur simulé est réservé aux environnements de développement et de test. Airtel Money Gabon, Moov Money Gabon et carte bancaire restent désactivés jusqu’à obtention de la documentation officielle, des accès contractuels et d’une recette sandbox si disponible.

La redirection navigateur indique l’état connu. La confirmation serveur authentifiée contrôle la signature, l’identifiant, le montant et la devise puis verrouille la transaction, déduplique l’événement et active l’avantage une fois. Prévoir échec, expiration, remboursement total ou partiel avec règles de retrait des avantages, rapprochement et intervention tracée pour les écarts.

## Mise en œuvre des phases 5 et 6

- Les offres d’amorçage sont chargées par `OfferSeeder` et administrables. La commande conserve un instantané de l’offre, du montant et de la devise. Le quota et le texte des avantages sont des paramètres commerciaux affichés. Le quota ne plafonne pas la publication standard.
- Une promotion active alimente la section « Annonces sponsorisées » après contrôle de la visibilité. Un abonnement actif donne la mention « Vitrine premium ». Les périodes sont comptées à partir de chaque paiement. Le renouvellement automatique reste lié au futur fournisseur réel.
- Les campagnes publicitaires sont programmées en heure du Gabon. La vue publique identifie l’annonceur et les compteurs agrègent les affichages et clics par jour, sans identifiant visiteur.
- En local et en test, le webhook `POST /api/v1/payments/webhooks/sandbox` vérifie le HMAC SHA-256 de `marketplace:sandbox:v1\n` suivi du corps brut. La clé locale est fournie par `APP_KEY`. L’en-tête est `X-Payment-Signature`. La simulation interne et les remboursements suivent le même contrôle.
- Les événements sont dédupliqués par fournisseur et identifiant. Un remboursement partiel conserve l’avantage. Un remboursement total le révoque. Les paiements confirmés tardivement, après échec ou lorsque l’offre ne peut être délivrée, passent en rapprochement manuel. Les événements et les interventions sont consultables par paiement.
- `php artisan marketplace:reconcile-payments` expire les commandes échues et détecte les écarts dans les données locales. Le rapprochement avec un relevé externe dépend du contrat opérateur. Le sandbox est désactivé en production. L’intégration Airtel Money et Moov Money Gabon attend les accès et la documentation officiels.
