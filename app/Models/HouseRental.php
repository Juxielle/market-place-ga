<?php

namespace App\Models;

class HouseRental
{
    public const CATEGORY = 'maisons';

    public const PHONE_RULE = 'regex:/^\+[1-9][0-9]{7,14}$/D';

    private const YES_NO = ['Oui', 'Non'];

    private const PLACEMENT = ['Intérieure', 'Extérieure'];

    private const BILLING = ['Inclus dans le loyer', 'À la charge du locataire', 'Autre'];

    public const PRICE_FIELDS = [
        'deposit' => ['Caution', 'money'],
        'commission' => ['Commission', 'percent'],
        'visit_fee' => ['Frais de visite', 'money'],
    ];

    public const GROUPS = [
        'Logement' => [
            'landmark' => ['Localisation exacte', 'text'],
            'kind' => ['Type de logement', ['Chambre', 'Chambre américaine', 'Studio']],
            'kitchen' => ['Cuisine', ['Intérieure', 'Extérieure', 'Coin cuisine']],
            'shower' => ['Douche', self::PLACEMENT],
            'shower_count' => ['Nombre de douches', 'count'],
            'toilet' => ['WC', ['Intérieur', 'Extérieur']],
            'toilet_count' => ['Nombre de WC', 'count'],
        ],
        'Accès et équipements' => [
            'upstairs' => ['Maison en étage', self::YES_NO],
            'level' => ['Niveau', 'count'],
            'stairs' => ['Escalier', self::YES_NO],
            'lift' => ['Ascenseur', self::YES_NO],
            'terrace' => ['Terrasse', self::YES_NO],
            'security_grille' => ['Grille de sécurité', self::YES_NO],
            'gate' => ['Barrière', self::YES_NO],
            'parking' => ['Parking', self::YES_NO],
        ],
        'Eau' => [
            'water' => ['Eau disponible', self::YES_NO],
            'water_frequency' => ['Fréquence', 'text'],
            'water_notes' => ['Précision', 'text'],
            'water_billing' => ['Prise en charge', self::BILLING],
        ],
        'Électricité' => [
            'electricity' => ['Courant disponible', self::YES_NO],
            'electricity_frequency' => ['Fréquence', 'text'],
            'electricity_notes' => ['Précision', 'text'],
            'electricity_billing' => ['Prise en charge', self::BILLING],
        ],
        'Coûts et modalités' => [
            ...self::PRICE_FIELDS,
            'terms' => ['Modalités', 'text'],
        ],
    ];

    public static function displayValue(string $key, string|int|float $value, string|array $type): string
    {
        if ($key === 'level') {
            return match ((int) $value) {
                0 => 'Rez-de-chaussée',
                1 => '1er niveau',
                default => $value.'e niveau',
            };
        }

        return match ($type) {
            'money' => number_format((int) $value, 0, ',', ' ').' FCFA'.($key === 'visit_fee' ? ' / visite' : ''),
            'percent' => str_replace('.', ',', (string) $value).' %',
            default => (string) $value,
        };
    }
}
