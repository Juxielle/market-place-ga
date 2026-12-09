<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CollectionImport;
use App\Services\SaveListing;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CollectionImportController extends Controller
{
    public function create()
    {
        return view('collection.import');
    }

    public function preview(Request $request, CollectionImport $import)
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'extensions:csv,xlsx', 'mimes:csv,txt,xlsx', 'max:1024'],
            'separator' => ['required', 'in:comma,semicolon'],
        ]);
        $preview = $import->preview($data['file'], $data['separator'] === 'semicolon' ? ';' : ',');
        $token = (string) Str::uuid();
        if ($preview['duplicates'] !== []) {
            DB::table('collection_import_duplicates')->insert([
                'collector_id' => $request->user()->id,
                'batch' => $token,
                'lines' => json_encode($preview['duplicates'], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);
        }
        $request->session()->put('collection_import', [
            'token' => $token,
            'user' => $request->user()->id,
            'expires' => now()->addMinutes(20)->timestamp,
            'payload' => Crypt::encryptString(json_encode($preview['valid'], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE)),
        ]);

        return response()->view('collection.import', ['preview' => $preview, 'token' => $token])
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, CollectionImport $import, SaveListing $save)
    {
        $data = $request->validate(['token' => ['required', 'uuid']]);
        $batch = $request->session()->get('collection_import');
        abort_unless($batch && $batch['user'] === $request->user()->id
            && hash_equals($batch['token'], $data['token']) && $batch['expires'] >= now()->timestamp, 409);
        $rows = json_decode(Crypt::decryptString($batch['payload']), true, flags: JSON_THROW_ON_ERROR);
        abort_if($rows === [], 409);

        try {
            DB::transaction(function () use ($request, $import, $save, $rows) {
                $collector = User::lockForUpdate()->findOrFail($request->user()->id);
                foreach ($rows as $line => $row) {
                    $row = $import->validator($row)->validate();
                    if ($import->alreadyExists($row)) {
                        throw ValidationException::withMessages(['file' => "Ligne {$line} : doublon depuis la prévisualisation."]);
                    }

                    [$listing, $record] = $import->split($row);
                    $save->handle($collector, $listing, collection: $record + ['import_fingerprint' => $import->fingerprint($row)]);
                }
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['file' => 'Un doublon a été détecté. Prévisualisez à nouveau le fichier.']);
        }

        $request->session()->forget('collection_import');

        return redirect()->route('collection.index')->with('status', count($rows).' annonce(s) importée(s) et soumise(s) à vérification.');
    }
}
