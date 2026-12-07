<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CollectionRecord;
use App\Models\Location;
use App\Models\Role;
use App\Models\User;
use App\Services\CollectionImport;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Tests\TestCase;

class CollectionImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_csv_reports_duplicates_and_imports_only_confirmed_valid_rows(): void
    {
        $row = $this->validRow();
        $result = $this->post(route('collection.import.preview'), [
            'file' => UploadedFile::fake()->createWithContent('import.csv', implode(';', CollectionImport::REQUIRED)."\n".implode(';', $row)."\n".implode(';', $row)),
            'separator' => 'semicolon',
        ])->assertOk()->assertSee('Doublon détecté')->assertSee($row[0]);
        $this->assertDatabaseCount('collection_records', 0);
        $data = ['token' => $result->viewData('token')];
        $this->post(route('collection.import.store'), $data)->assertRedirect(route('collection.index'));
        $this->post(route('collection.import.store'), $data)->assertConflict();

        $record = CollectionRecord::firstOrFail();
        $this->assertDatabaseCount('collection_records', 1);
        $this->assertSame('pending', $record->status);
        $this->assertNull($record->listing->owner_id);
        $this->get(route('catalog.show', $record->listing->reference))->assertNotFound();
    }

    public function test_xlsx_preview_requires_expected_columns_and_stages_no_publication(): void
    {
        $row = $this->validRow();
        $path = tempnam(sys_get_temp_dir(), 'collection-xlsx-');
        try {
            $writer = new Writer;
            $writer->openToFile($path);
            $writer->addRow(Row::fromValues(CollectionImport::REQUIRED));
            $writer->addRow(Row::fromValues($row));
            $writer->close();
            $result = $this->post(route('collection.import.preview'), [
                'file' => new UploadedFile($path, 'import.xlsx', test: true),
                'separator' => 'comma',
            ])->assertOk()->assertSee($row[0]);
            $this->assertDatabaseCount('collection_records', 0);
            $this->post(route('collection.import.store'), ['token' => $result->viewData('token')])
                ->assertRedirect(route('collection.index'));
            $this->assertDatabaseCount('collection_records', 1);
            $this->post(route('collection.import.preview'), [
                'file' => UploadedFile::fake()->createWithContent('bad.csv', "invalid;title\ntest;test"),
                'separator' => 'semicolon',
            ])->assertSessionHasErrors('file');
        } finally {
            unlink($path);
        }
    }

    private function validRow(): array
    {
        $this->seed(CatalogSeeder::class);
        $collector = User::factory()->create();
        $collector->roles()->attach(Role::where('code', 'collector')->value('id'));
        $this->actingAs($collector);

        return [
            'Table de démonstration',
            'Description de recette pour la vérification des imports.',
            Category::where('slug', 'mobilier')->value('id'),
            Location::whereNull('parent_id')->firstOrFail()->id,
            'sale',
            'field',
            'Propriétaire fictif',
            'private@example.test',
        ];
    }
}
