<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CatalogAttributeSeeder extends Seeder
{
    public function run(): void
    {
        $yesNo = ['Oui', 'Non'];
        $definitions = [
            'duree_bail' => ['Durée du bail', 'text'],
            'usage_terrain' => ['Usage du terrain', 'text'],
            'acces' => ['Accès au terrain', 'text'],
            'usage_local' => ['Usage du local', 'text'],
            'marque' => ['Marque', 'text'],
            'modele' => ['Modèle', 'text'],
            'finition' => ['Finition', 'text'],
            'couleur' => ['Couleur', 'text'],
            'couleur_interieure' => ['Couleur intérieure', 'text'],
            'type_moto' => ['Type de moto', 'text'],
            'type_engin' => ['Type d’engin', 'text'],
            'moteur' => ['Moteur', 'text'],
            'type_produit' => ['Type de produit', 'text'],
            'connectivite' => ['Connectivité', 'text'],
            'stockage' => ['Capacité de stockage', 'text'],
            'ecran' => ['Taille d’écran', 'text'],
            'processeur' => ['Processeur', 'text'],
            'compatibilite' => ['Compatibilité', 'text'],
            'accessoires' => ['Accessoires inclus', 'text'],
            'garantie' => ['Garantie', 'text'],
            'matiere' => ['Matière', 'text'],
            'style' => ['Style', 'text'],
            'poids' => ['Poids (kg)', 'text'],
            'taille' => ['Taille', 'text'],
            'pointure' => ['Pointure', 'text'],
            'coupe' => ['Coupe', 'text'],
            'motif' => ['Motif', 'text'],
            'fermeture' => ['Type de fermeture', 'text'],
            'capacite' => ['Capacité', 'text'],
            'type_prestation' => ['Type de prestation', 'text'],
            'type_vehicule' => ['Type de véhicule', 'text'],
            'type_local' => ['Type de local', 'text'],
            'zone_desservie' => ['Zone desservie', 'text'],
            'poids_max' => ['Poids maximal (kg)', 'text'],
            'dimensions_max' => ['Dimensions maximales', 'text'],
            'delai' => ['Délai', 'text'],
            'type_courses' => ['Types de courses', 'text'],
            'paiement_courses' => ['Modalités de paiement des courses', 'text'],
            'alimentation' => ['Alimentation', 'text'],
            'duree_location' => ['Durée de location', 'text'],
            'chambres' => ['Chambres', 'integer'],
            'salles_de_bain' => ['Salles de bains', 'integer'],
            'etage' => ['Étage', 'integer'],
            'surface_terrain' => ['Surface du terrain (m²)', 'integer'],
            'pieces' => ['Nombre de pièces', 'integer'],
            'sanitaires' => ['Nombre de sanitaires', 'integer'],
            'charges' => ['Charges mensuelles (FCFA)', 'integer'],
            'annee' => ['Année', 'integer'],
            'anciens_proprietaires' => ['Nombre d’anciens propriétaires', 'integer'],
            'cylindree' => ['Cylindrée (cm³)', 'integer'],
            'charge_utile' => ['Charge utile (kg)', 'integer'],
            'heures' => ['Heures de fonctionnement', 'integer'],
            'longueur' => ['Longueur (cm)', 'integer'],
            'largeur' => ['Largeur (cm)', 'integer'],
            'hauteur' => ['Hauteur (cm)', 'integer'],
            'puissance' => ['Puissance (W)', 'integer'],
            'tension' => ['Tension (V)', 'integer'],
            'surface_intervention' => ['Surface d’intervention (m²)', 'integer'],
            'quantite' => ['Quantité', 'integer'],
            'caution' => ['Caution (FCFA)', 'integer'],
            'ascenseur' => ['Ascenseur', 'choice', $yesNo],
            'climatisation' => ['Climatisation', 'choice', $yesNo],
            'jardin' => ['Jardin', 'choice', $yesNo],
            'viabilise' => ['Terrain viabilisé', 'choice', $yesNo],
            'titre_foncier' => ['Titre foncier disponible', 'choice', $yesNo],
            'financement_restant' => ['Financement restant', 'choice', $yesNo],
            'intervention_urgence' => ['Intervention d’urgence', 'choice', $yesNo],
            'materiel_fourni' => ['Matériel fourni', 'choice', $yesNo],
            'deplacement' => ['Déplacement sur site', 'choice', $yesNo],
            'devis' => ['Devis disponible', 'choice', $yesNo],
            'sur_mesure' => ['Sur mesure', 'choice', $yesNo],
            'suivi' => ['Suivi de livraison', 'choice', $yesNo],
            'installation' => ['Installation disponible', 'choice', $yesNo],
            'etat' => ['État', 'choice', ['Neuf', 'Comme neuf', 'Très bon état', 'Bon état', 'État acceptable', 'Reconditionné', 'Pour pièces']],
            'parking' => ['Stationnement', 'choice', ['Privé', 'Partagé', 'Dans la rue', 'Aucun']],
            'meuble' => ['Ameublement', 'choice', ['Meublé', 'Partiellement meublé', 'Non meublé']],
            'animaux' => ['Animaux acceptés', 'choice', ['Oui', 'Non', 'Sous conditions']],
            'buanderie' => ['Buanderie', 'choice', ['Privée', 'Partagée', 'Aucune']],
            'annonceur' => ['Type d’annonceur', 'choice', ['Particulier', 'Agence', 'Professionnel']],
            'voirie' => ['Type de voie', 'choice', ['Goudronnée', 'Non goudronnée']],
            'carrosserie' => ['Carrosserie', 'choice', ['Berline', 'SUV', 'Citadine', 'Break', 'Coupé', 'Pick-up', 'Utilitaire', 'Fourgon', 'Benne', 'Plateau', 'Tracteur routier', 'Autre']],
            'transmission' => ['Transmission', 'choice', ['Manuelle', 'Automatique', 'Semi-automatique', 'Autre']],
            'carburant' => ['Énergie', 'choice', ['Essence', 'Diesel', 'Hybride', 'Électrique', 'GPL', 'Autre']],
            'public' => ['Public', 'choice', ['Femme', 'Homme', 'Enfant', 'Unisexe']],
        ];

        $categories = [
            'appartements' => 'chambres salles_de_bain etage ascenseur meuble parking climatisation animaux buanderie duree_bail charges annonceur',
            'maisons' => 'chambres salles_de_bain surface_terrain meuble parking climatisation jardin animaux buanderie duree_bail charges annonceur',
            'terrains' => 'usage_terrain viabilise acces voirie titre_foncier annonceur',
            'locaux-commerciaux' => 'usage_local pieces sanitaires etage ascenseur parking climatisation meuble duree_bail charges annonceur',
            'voitures' => 'marque modele annee etat finition carrosserie couleur couleur_interieure transmission carburant cylindree anciens_proprietaires financement_restant',
            'motos' => 'marque modele annee etat type_moto couleur transmission carburant cylindree anciens_proprietaires financement_restant',
            'camions' => 'marque modele annee etat carrosserie couleur transmission carburant cylindree charge_utile anciens_proprietaires',
            'engins' => 'marque modele annee etat type_engin heures moteur carburant transmission charge_utile poids',
            'electronique' => 'type_produit etat marque modele couleur connectivite stockage ecran processeur compatibilite accessoires garantie',
            'mobilier' => 'type_produit etat marque modele couleur matiere style longueur largeur hauteur poids accessoires',
            'vetements' => 'type_produit etat marque taille pointure public couleur matiere coupe motif style fermeture',
            'electromenager' => 'type_produit etat marque modele couleur capacite puissance tension longueur largeur hauteur garantie accessoires',
            'plomberie' => 'type_prestation intervention_urgence materiel_fourni deplacement devis',
            'menuiserie' => 'type_prestation matiere sur_mesure materiel_fourni deplacement devis',
            'mecanique' => 'type_prestation type_vehicule deplacement intervention_urgence materiel_fourni devis',
            'electricite' => 'type_prestation intervention_urgence materiel_fourni deplacement devis',
            'nettoyage' => 'type_prestation type_local surface_intervention materiel_fourni deplacement devis',
            'livraison-colis' => 'zone_desservie poids_max dimensions_max delai suivi',
            'courses' => 'zone_desservie type_courses delai paiement_courses',
            'outillage' => 'type_produit etat marque modele puissance tension alimentation accessoires duree_location caution',
            'materiel-evenementiel' => 'type_produit etat marque modele capacite quantite accessoires installation duree_location caution',
        ];

        foreach (Category::whereNotNull('parent_id')->whereIn('slug', array_keys($categories))->get(['id', 'slug']) as $category) {
            foreach (explode(' ', $categories[$category->slug]) as $code) {
                [$label, $type] = $definitions[$code];
                $category->definitions()->firstOrCreate(['code' => $code], [
                    'label' => $label,
                    'type' => $type,
                    'options' => $definitions[$code][2] ?? null,
                ]);
            }
        }
    }
}
