<?php

namespace App\Models;

class ListingDetails
{
    public const PRICES = [
        'house' => 'Loyer mensuel',
        'land' => 'Prix de vente',
        'hire' => 'Prix de location',
        'vehicle' => 'Prix de vente',
        'product' => 'Prix de vente',
        'service' => 'Prix moyen',
    ];

    public const PRODUCTS = [
        'electronique' => ['Smartphone', 'Ordinateur', 'TV', 'Imprimante'],
        'electromenager' => ['Congélateur', 'Ventilateur', 'Climatiseur', 'Machine à laver'],
    ];

    public const TECH = ['Smartphone', 'Ordinateur', 'TV'];

    private const VEHICLES = [
        'categories' => ['Catégories disponibles', 'text'],
    ];

    public static function profile(string $slug, ?string $parent, string $transaction): ?string
    {
        return match (true) {
            $slug === HouseRental::CATEGORY && $transaction === 'rental' => 'house',
            $slug === 'terrains' && $transaction === 'sale' => 'land',
            $parent === 'vehicules' && $transaction === 'rental' => 'hire',
            $parent === 'vehicules' && $transaction === 'sale' => 'vehicle',
            $parent === 'produits' && $transaction === 'sale' => 'product',
            $parent === 'services' && $transaction === 'service' => 'service',
            default => null,
        };
    }

    public static function groups(string $profile): array
    {
        $groups = match ($profile) {
            'house' => HouseRental::GROUPS,
            'land' => ['Terrain' => [
                'landmark' => ['Précision de localisation', 'text'],
                'water' => ['Eau disponible', ['Oui', 'Non']],
                'electricity' => ['Courant disponible', ['Oui', 'Non']],
                'documents' => ['Documents', ['Acte de vente', 'Attestation de cession'], 'multiple'],
            ]],
            'hire' => ['Conditions de location' => self::VEHICLES + [
                'minimum' => ['Durée minimale (jours)', 'count'],
                'maximum' => ['Durée maximale (jours)', 'count'],
                'package' => ['Forfait', 'text'],
                'zones' => ['Zones autorisées', 'text'],
                'events' => ['Événements', ['Voyage', 'Mariage'], 'multiple'],
            ]],
            'vehicle' => ['Vente de véhicules' => self::VEHICLES + [
                'unique' => ['Véhicule unique', ['Oui', 'Non']],
                'offer' => ['Services', ['Vente et location', 'Vente']],
            ]],
            'product' => ['Prix et garantie' => [
                'previous_price' => ['Prix barré', 'money'],
                'warranty_unit' => ['Unité de garantie', ['Ans', 'Mois', 'Semaines']],
                'ram' => ['RAM', 'text'],
            ]],
            'service' => ['Prestataire' => [
                'trade' => ['Métier', ['Plombier', 'Menuisier', 'Fleuriste', 'Électricien', 'Carreleur', 'Peintre', 'Abatteur d’arbres', 'Soudeur', 'Maçon', 'Débroussailleur', 'Autre']],
                'services' => ['Services proposés', ['Plomberie', 'Menuiserie', 'Fleuriste', 'Électricité', 'Carrelage', 'Peinture', 'Vidange de fosse septique'], 'multiple'],
            ]],
        };

        $address = in_array($profile, ['house', 'land']) ? ['district' => ['Quartier', 'text']] : [];

        return $groups + ['Adresse publique' => $address + ['address' => ['Adresse', 'text']]];
    }

    public static function labels(string $profile): array
    {
        return in_array($profile, ['hire', 'vehicle'])
            ? ['marque' => 'Marques disponibles', 'modele' => 'Modèles disponibles']
            : [];
    }
}
