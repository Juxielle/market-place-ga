
### Tables implémentées pour la collecte et la modération

- `collection_records` relie une annonce à son collecteur, sa source et son état de collecte. Le nom et le contact du propriétaire sont chiffrés. Les imports utilisent une empreinte du titre, de la sous-catégorie et de la localisation.
- `owner_authorizations` conserve une référence de preuve chiffrée, la date, le canal, le contrôleur et les références des médias couverts.
- `owner_authorization_proofs` conserve, pour chaque accord qui en dispose, un justificatif chiffré dans la même transaction que l’autorisation. Les sauvegardes SQL incluent le justificatif. La restauration de la clé Laravel permet de le déchiffrer.
- `listing_claims` conserve le compte demandeur, la décision, le contrôleur et la référence chiffrée du contrôle. L’approbation attribue `listings.owner_id` dans la même transaction.
- `professional_profiles` conserve une vitrine par compte, avec référence publique, commune, contact facultatif et date de vérification.
- `audit_logs` conserve les décisions de modération et de vérification des vitrines. Un message masqué est horodaté et son texte original reste disponible dans la vue administrative des signalements.

### Administration étendue et monétisation

- `content_reports` reçoit les signalements de comptes ou d’annonces. `moderation_appeals` conserve les recours et décisions. Les horodatages de suspension et de masquage se trouvent sur les comptes et annonces concernés.
- `promotion_plans` porte le catalogue d’offres. `payment_transactions` fige les tarifs et avantages à la commande. `payment_events` déduplique les confirmations du fournisseur. `listing_promotions` et `subscriptions` portent les dates des avantages et leur révocation.
- `advertising_campaigns` porte la fenêtre de diffusion. `advertising_impressions` et `advertising_clicks` agrègent les compteurs par campagne et jour.
