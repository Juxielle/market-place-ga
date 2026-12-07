# 02 — Cahier des charges

| Parcours | Fonction attendue |
| --- | --- |
| Visiteur | Accueil avec annonces récentes et sponsorisées et professionnels en vedette, catégories et sous-catégories, fiche publique, recherche et tri paginés, aide et pages légales. |
| Membre | Inscription, connexion et récupération par canal vérifié, profil, sessions, confidentialité, favoris, signalements et historique. |
| Vendeur | Créer, modifier, publier et archiver ses annonces, gérer photos et canaux de contact, suivre vues, contacts, favoris agrégés, promotions et abonnements. |
| Professionnel | Vitrine avec logo, activité, zone, adresse publique choisie, coordonnées autorisées, annonces, statistiques, badge administré et abonnement. |
| Messagerie | Conversations liées aux annonces, texte, historique, notification, lecture, blocage et signalement. Actualisation Livewire périodique au départ. |
| Collecteur | Saisir une annonce terrain ou Internet, renseigner source, propriétaire réel, contacts privés, preuve et portée du consentement, échéance de vérification. Accès à ses dossiers selon permission. |
| Importateur | CSV et XLSX en privé, aperçu, mapping, rapport par ligne, doublons, traitement par lots et contrôle manuel. |
| Modérateur | Examiner annonces, signalements, preuves et contenus signalés selon permission. Les décisions et accès sensibles sont audités. |
| Administrateur | Gérer utilisateurs, professionnels, collecteurs, taxonomies, lieux, consentements, revendications, promotions, paiements, campagnes, paramètres et rapports. |
| Super administrateur | Administrer les permissions et les comptes privilégiés, avec journalisation et contrôle de l’auto-élévation. |

## Annonces et collecte

Une annonce contient titre, description, catégorie feuille, type, prix et devise, négociabilité, photos, lieu, contacts privés, dates de publication, expiration et vérification, attributs dynamiques. Types vente, location, service, recherche et don activable. Filtrage par mots, catégorie, commune, quartier, prix, transaction et attributs autorisés, avec tris date, prix et pertinence.

États de collecte prévus : brouillon, autorisation en attente, autorisée, en vérification, prête à publier, publiée, à confirmer, vendue, louée, expirée, retirée et refusée. Le texte, les médias et le partage de contact ont des portées distinctes. Le passage à « publiée » exige un contrôle des portées, des preuves, de la validité et du statut de modération. Toute révision de contenu exposé repasse par le contrôle des droits. Une révocation masque immédiatement la fiche et invalide la diffusion des médias concernés.

Le propriétaire authentifié peut déposer une revendication. La preuve de maîtrise du téléphone s’applique au numéro privé déjà enregistré, sans l’afficher au demandeur. Un écart ou un litige passe en revue manuelle. Le transfert conserve les preuves et notifie le collecteur. Les rappels suivent une échéance configurable et le tableau de bord affiche les dossiers dus. Les statistiques couvrent collecte, autorisations, publications, expirations, doublons et conversion, avec ventilations par source, collecteur et catégorie.

## Interface

Deux mises en page Blade, publique et administration. Composants pour boutons, champs, modales, cartes, badges, tableaux, menus, pagination, alertes et notifications. Champs associés à leurs libellés, clavier, focus visible, erreurs explicites, états vides et chargement. Les actions affichées ont un parcours utilisable sur mobile.
