<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class OfferFieldsSeeder extends Seeder
{
    public function run(): void
    {
        $services = Category::where('slug', 'services')->first();
        if ($services) {
            Category::firstOrCreate(['slug' => 'autres-services'], [
                'parent_id' => $services->id,
                'name' => 'Autres services',
            ]);
        }

        foreach (Category::whereIn('slug', ['mobilier', 'vetements'])->get() as $category) {
            $category->definitions()->firstOrCreate(['code' => 'garantie'], [
                'label' => 'Garantie',
                'type' => 'text',
            ]);
        }
    }
}
