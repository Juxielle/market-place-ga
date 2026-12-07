<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CategoryAttribute;
use App\Models\Location;
use App\Services\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReferenceAdminController extends Controller
{
    private const MODELS = ['categories' => Category::class, 'locations' => Location::class, 'attributes' => CategoryAttribute::class];

    public function index(string $kind, ?int $id = null)
    {
        $model = self::MODELS[$kind];
        $records = $model::orderBy($kind === 'attributes' ? 'label' : 'name')->orderBy('id')->paginate(25);
        $parents = match ($kind) {
            'locations' => Location::whereNull('parent_id')->where('country', config('marketplace.country'))->orderBy('name')->get(),
            'attributes' => Category::whereNotNull('parent_id')->orderBy('name')->get(),
            default => Category::whereNull('parent_id')->orderBy('name')->get(),
        };

        return view('administration.references', [
            'kind' => $kind, 'records' => $records, 'parents' => $parents,
            'entry' => $id ? $model::findOrFail($id) : new $model,
        ]);
    }

    public function save(Request $request, AuditLog $audit, string $kind, ?int $id = null)
    {
        $model = self::MODELS[$kind];

        DB::transaction(function () use ($request, $audit, $model, $kind, $id) {
            $record = $id ? $model::lockForUpdate()->findOrFail($id) : new $model;
            if ($kind === 'attributes') {
                $this->saveAttribute($request, $record);
            } else {
                $table = $record->getTable();
                $unique = Rule::unique($table, 'slug');
                $parentRule = Rule::exists($table, 'id')->whereNull('parent_id');
                if ($kind === 'locations') {
                    $country = $record->country ?? config('marketplace.country');
                    $unique->where('country', $country);
                    $parentRule->where('country', $country);
                    $record->country = $country;
                }
                $data = $request->validate([
                    'name' => ['required', 'string', 'max:100'],
                    'slug' => ['required', 'alpha_dash:ascii', 'max:100', $unique->ignore($record->id)],
                    'active' => ['required', 'boolean'],
                    'parent_id' => $record->exists ? ['prohibited'] : ['nullable', 'integer', $parentRule],
                ]);
                $record->fill($data)->save();
            }
            $audit->record($request->user()->id, $id ? 'reference.updated' : 'reference.created', $record->getTable(), $record->id, []);
        }, 3);

        return redirect()->route('references.index', $kind)->with('status', 'Référentiel enregistré.');
    }

    private function saveAttribute(Request $request, CategoryAttribute $record): void
    {
        $category = $record->category_id ?? $request->integer('category_id');
        $data = $request->validate([
            'category_id' => $record->exists ? ['prohibited'] : ['required', 'integer', Rule::exists('categories', 'id')->whereNotNull('parent_id')],
            'code' => ['required', 'regex:/^[a-z][a-z0-9_]*$/D', 'max:60', Rule::unique('category_attributes')->where('category_id', $category)->ignore($record->id)],
            'label' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:integer,text,choice'],
            'required' => ['required', 'boolean'],
            'options' => ['required_if:type,choice', 'nullable', 'string', 'max:3000'],
        ]);
        $options = $data['type'] === 'choice'
            ? array_values(array_unique(array_filter(array_map('trim', preg_split('/\R/u', $data['options'])), fn ($value) => $value !== '')))
            : null;
        if ($data['type'] === 'choice' && (! $options || collect($options)->contains(fn ($value) => mb_strlen($value) > 200))) {
            throw ValidationException::withMessages(['options' => 'Indiquez un choix par ligne, de 200 caractères maximum.']);
        }
        if ($record->exists && DB::table('listing_attributes')->where('category_attribute_id', $record->id)->exists()
            && ($data['type'] !== $record->type || ($options !== null && array_diff($record->options ?? [], $options)))) {
            throw ValidationException::withMessages(['type' => 'Cet attribut est déjà utilisé. Conservez son type et ses choix existants.']);
        }

        $record->category_id = $category;
        $record->fill(array_replace($data, ['options' => $options]))->save();
    }
}
