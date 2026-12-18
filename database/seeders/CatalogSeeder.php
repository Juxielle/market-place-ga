<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Location;
use Illuminate\Database\Seeder;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = [
            'immobilier' => ['Immobilier', ['appartements' => 'Appartements', 'maisons' => 'Maisons', 'terrains' => 'Terrains', 'locaux-commerciaux' => 'Locaux commerciaux']],
            'vehicules' => ['Véhicules', ['voitures' => 'Voitures', 'motos' => 'Motos', 'camions' => 'Camions', 'engins' => 'Engins']],
            'produits' => ['Produits', ['electronique' => 'Électronique', 'mobilier' => 'Mobilier', 'vetements' => 'Vêtements', 'electromenager' => 'Électroménager']],
            'services' => ['Services', ['plomberie' => 'Plomberie', 'menuiserie' => 'Menuiserie', 'mecanique' => 'Mécanique', 'electricite' => 'Électricité', 'nettoyage' => 'Nettoyage']],
            'livraison-proximite' => ['Livraison et proximité', ['livraison-colis' => 'Livraison de colis', 'courses' => 'Courses de proximité']],
            'location-equipements' => ['Location d’équipements', ['outillage' => 'Outillage', 'materiel-evenementiel' => 'Matériel événementiel']],
        ];
        foreach ($catalog as $slug => [$name, $children]) {
            $parent = Category::firstOrCreate(['slug' => $slug], ['name' => $name]);
            foreach ($children as $childSlug => $childName) {
                $child = Category::firstOrCreate(['slug' => $childSlug], ['name' => $childName, 'parent_id' => $parent->id]);
                if ($slug === 'immobilier') {
                    $child->definitions()->firstOrCreate(['code' => 'surface'], ['label' => 'Surface (m²)', 'type' => 'integer']);
                }
                if ($slug === 'vehicules') {
                    $child->definitions()->firstOrCreate(['code' => 'kilometrage'], ['label' => 'Kilométrage', 'type' => 'integer']);
                }
            }
        }

        $this->call(OfferFieldsSeeder::class);
        $this->call(CatalogAttributeSeeder::class);

        foreach (['libreville' => 'Libreville', 'akanda' => 'Akanda', 'owendo' => 'Owendo'] as $slug => $name) {
            Location::firstOrCreate(['country' => 'GA', 'slug' => $slug], ['name' => $name]);
        }
        Location::ensureOzangue();
    }
}
