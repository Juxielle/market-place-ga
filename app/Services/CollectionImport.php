<?php

namespace App\Services;

use App\Http\Requests\CollectListingRequest;
use App\Models\CollectionRecord;
use App\Models\Listing;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Common\Exception\OpenSpoutException;
use OpenSpout\Reader\CSV\Options;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use ZipArchive;

class CollectionImport
{
    public const REQUIRED = ['title', 'description', 'category_id', 'location_id', 'transaction_type', 'source', 'owner_name', 'owner_contact'];

    public const OPTIONAL = ['price', 'negotiable'];

    public const PRIVATE_FIELDS = ['source', 'owner_name', 'owner_contact'];

    public function preview(UploadedFile $file, string $delimiter): array
    {
        $path = $file->getRealPath();
        if (strtolower($file->getClientOriginalExtension()) === 'xlsx') {
            $this->checkWorkbookSize($path);
            $reader = new XlsxReader;
        } else {
            $options = new Options;
            $options->FIELD_DELIMITER = $delimiter;
            $reader = new CsvReader($options);
        }

        $valid = [];
        $errors = [];
        $duplicates = [];
        $seen = [];
        $header = null;
        $line = 0;
        try {
            $reader->open($path);
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $line++;
                    if ($line > 101) {
                        $this->fail('Le fichier doit contenir au maximum 100 lignes de données.');
                    }

                    $cells = $row->getCells();
                    $values = $row->toArray();
                    if ($header === null) {
                        $header = array_map(fn ($value) => is_string($value) ? trim($value) : '', $values);
                        $attributes = array_filter($header, fn ($key) => preg_match('/^attribute_[1-9][0-9]*$/D', $key));
                        if (array_diff(self::REQUIRED, $header)
                            || array_diff($header, [...self::REQUIRED, ...self::OPTIONAL, ...$attributes])
                            || count($header) !== count(array_unique($header))) {
                            $this->fail('En-tête invalide : vérifiez les colonnes obligatoires, optionnelles et les doublons.');
                        }

                        continue;
                    }

                    if (count($values) > count($header) || collect($cells)->contains(fn ($cell) => $cell instanceof FormulaCell)) {
                        $errors[$line] = ['Colonnes excédentaires ou formule présente. Fournissez des valeurs simples.'];

                        continue;
                    }

                    $data = array_combine($header, array_pad($values, count($header), null));
                    $data = $this->normalize($data);
                    $validator = $this->validator($data);
                    if ($validator->fails()) {
                        $errors[$line] = $validator->errors()->all();

                        continue;
                    }

                    $data = $validator->validated();
                    $fingerprint = $this->fingerprint($data);
                    if (isset($seen[$fingerprint]) || $this->alreadyExists($data)) {
                        $duplicates[] = $line;
                        $errors[$line] = ['Doublon détecté pour ce titre, cette sous-catégorie et cette localisation.'];

                        continue;
                    }

                    $seen[$fingerprint] = true;
                    $valid[$line] = $data;
                }

                break;
            }
        } catch (OpenSpoutException) {
            $this->fail('Impossible de lire le fichier fourni.');
        } finally {
            $reader->close();
        }

        if ($line < 2) {
            $this->fail('Le fichier doit contenir un en-tête et au moins une ligne.');
        }

        return ['valid' => $valid, 'errors' => $errors, 'duplicates' => $duplicates];
    }

    public function validator(array $data): \Illuminate\Contracts\Validation\Validator
    {
        $request = CollectListingRequest::create('/import', 'POST', $data);

        return Validator::make($data, $request->rules());
    }

    public function fingerprint(array $data): string
    {
        return hash('sha256', implode('|', [
            (int) $data['category_id'], (int) $data['location_id'], mb_strtolower(trim($data['title'])),
        ]));
    }

    public function alreadyExists(array $data): bool
    {
        return CollectionRecord::where('import_fingerprint', $this->fingerprint($data))->exists()
            || Listing::where('category_id', $data['category_id'])->where('location_id', $data['location_id'])
                ->where('title', $data['title'])->exists();
    }

    public function split(array $data): array
    {
        return [Arr::except($data, self::PRIVATE_FIELDS), Arr::only($data, self::PRIVATE_FIELDS)];
    }

    private function normalize(array $data): array
    {
        $normalized = ['intent' => 'save'];
        foreach ($data as $field => $value) {
            $value = match (true) {
                is_string($value) => trim($value) === '' ? null : trim($value),
                is_int($value), is_float($value), is_bool($value) => (string) $value,
                default => null,
            };
            if (str_starts_with($field, 'attribute_')) {
                if ($value !== null) {
                    $normalized['attributes'][substr($field, 10)] = $value;
                }
            } else {
                $normalized[$field] = $value;
            }
        }

        return $normalized;
    }

    private function checkWorkbookSize(string $path): void
    {
        $archive = new ZipArchive;
        if ($archive->open($path, ZipArchive::RDONLY) !== true) {
            $this->fail('Classeur XLSX illisible.');
        }

        try {
            $size = 0;
            for ($index = 0; $index < $archive->numFiles; $index++) {
                $size += $archive->statIndex($index)['size'];
                if ($size > 16 * 1024 * 1024 || $index >= 500) {
                    $this->fail('Le contenu décompressé du classeur dépasse la limite.');
                }
            }
        } finally {
            $archive->close();
        }
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['file' => $message]);
    }
}
