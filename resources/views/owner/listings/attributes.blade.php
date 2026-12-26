@foreach ($categoryGroups->flatMap->children as $child)
    @if ($child->definitions->isNotEmpty())
        <fieldset x-show="category === '{{ $child->id }}' && (!profile || codes[profile].length)" x-bind:disabled="category !== '{{ $child->id }}'" class="market-card market-fields p-4">
            <legend class="px-1 text-lg font-bold tracking-tight">Caractéristiques · {{ $child->name }}</legend>
            @foreach ($child->definitions as $definition)
                @continue($definition->code === 'caution')
                @php($value = old('attributes.'.$definition->id, $currentValues->get($definition->id)))
                <label x-show="allowed(@js($definition->code))" class="grid min-w-0 gap-1.5 text-sm font-semibold" @if ($definition->code === 'type_produit' && isset(\App\Models\ListingDetails::PRODUCTS[$child->slug])) x-bind:for="profile === 'product' ? 'product-{{ $definition->id }}' : 'attribute-{{ $definition->id }}'" @else for="attribute-{{ $definition->id }}" @endif>
                    @if (in_array($definition->code, ['marque', 'modele']))
                        <span x-text="['vehicle','hire'].includes(profile) ? @js(\App\Models\ListingDetails::labels('vehicle')[$definition->code]) : @js($definition->label)">{{ $definition->label }}</span>
                    @else
                        {{ $definition->label }}
                    @endif
                    @if ($definition->type === 'choice')
                        <select x-bind:disabled="!allowed(@js($definition->code))" class="market-input" id="attribute-{{ $definition->id }}" name="attributes[{{ $definition->id }}]" @required($definition->required)>
                            <option value="">Choisir</option>
                            @foreach ($definition->options ?? [] as $option)<option @selected($value === $option)>{{ $option }}</option>@endforeach
                        </select>
                    @else
                        @php($products = $definition->code === 'type_produit' ? (\App\Models\ListingDetails::PRODUCTS[$child->slug] ?? []) : [])
                        @if ($products)
                            <select x-show="profile === 'product'" x-bind:disabled="profile !== 'product'" class="market-input"
                                id="product-{{ $definition->id }}" name="attributes[{{ $definition->id }}]" @if ($definition->id === $productId) x-model="productType" @endif>
                                <option value="">Choisir</option>
                                @foreach ($products as $product)
                                    <option @selected($value === $product)>{{ $product }}</option>
                                @endforeach
                            </select>
                        @endif
                        <input @if ($products) x-show="profile !== 'product'" x-bind:disabled="profile === 'product'" @else x-bind:disabled="!allowed(@js($definition->code))" @endif
                            @if ($definition->code === 'charges') data-amount @endif
                            class="market-input" id="attribute-{{ $definition->id }}" name="attributes[{{ $definition->id }}]" type="{{ $definition->type === 'integer' ? 'number' : 'text' }}" value="{{ is_scalar($value) ? $value : '' }}" @required($definition->required)>
                    @endif
                </label>
            @endforeach
        </fieldset>
    @endif
@endforeach
