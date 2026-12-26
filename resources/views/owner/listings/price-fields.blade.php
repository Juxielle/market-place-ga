@foreach (\App\Models\HouseRental::PRICE_FIELDS as $key => [$label, $type])
    @php($value = $selectedProfile === 'house' ? old('rental_details.'.$key, $listing->rental_details[$key] ?? $houseDefaults[$key] ?? null) : ($houseDefaults[$key] ?? null))
    <label x-show="profile === 'house'" class="grid gap-1.5 text-sm font-semibold" for="house-{{ $key }}">
        {{ $label }} ({{ $type === 'percent' ? '%' : ($key === 'visit_fee' ? 'FCFA / visite' : 'FCFA') }})
        <input @if ($type === 'money') data-amount @endif x-bind:disabled="profile !== 'house'" id="house-{{ $key }}" name="rental_details[{{ $key }}]"
            value="{{ is_scalar($value) ? $value : '' }}" class="market-input" type="number" min="0"
            max="{{ $type === 'percent' ? 100 : 999999999999 }}" step="{{ $type === 'percent' ? '0.01' : '1' }}">
    </label>
@endforeach

@foreach ($categoryGroups->flatMap->children as $child)
    @php($definition = $child->definitions->firstWhere('code', 'caution'))
    @continue(! $definition)
    @php($value = old('attributes.'.$definition->id, $currentValues->get($definition->id)))
    <label x-show="category === '{{ $child->id }}' && allowed('caution')" class="grid gap-1.5 text-sm font-semibold" for="attribute-{{ $definition->id }}">
        {{ $definition->label }}
        <input data-amount x-bind:disabled="category !== '{{ $child->id }}' || !allowed('caution')" class="market-input"
            id="attribute-{{ $definition->id }}" name="attributes[{{ $definition->id }}]" type="number"
            value="{{ is_scalar($value) ? $value : '' }}" @required($definition->required)>
    </label>
@endforeach
