<fieldset x-show="profile" x-bind:disabled="!profile" class="min-w-0 space-y-3">
    <legend class="text-lg font-bold tracking-tight">Caractéristiques</legend>
    @foreach (array_keys($prices) as $profile)
        <fieldset x-show="profile === '{{ $profile }}'" x-bind:disabled="profile !== '{{ $profile }}'" class="min-w-0 space-y-3">
            @foreach (\App\Models\ListingDetails::groups($profile) as $group => $fields)
                @if ($profile === 'house' && $group === 'Coûts et modalités')
                    @php($fields = array_diff_key($fields, \App\Models\HouseRental::PRICE_FIELDS))
                    @php($group = 'Modalités')
                @endif
                @php($hasGroupError = collect(array_keys($fields))->contains(fn ($key) => $errors->has('rental_details.'.$key)))
                <details @if ($loop->first || $hasGroupError) open @endif class="rounded-xl border border-market-line bg-market-paper/50">
                    <summary class="cursor-pointer px-4 py-2 text-sm font-bold">{{ $group }}</summary>
                    <div class="market-fields px-4 pb-3">
                        @foreach ($fields as $key => [$label, $type])
                            @php($default = $profile === 'house' ? ($houseDefaults[$key] ?? null) : null)
                            @php($value = $selectedProfile === $profile ? (session()->hasOldInput() ? old('rental_details.'.$key, $default) : ($listing->rental_details[$key] ?? $default)) : $default)
                            @if (($fields[$key][2] ?? null) === 'multiple')
                                <fieldset class="space-y-2 text-sm sm:col-span-2">
                                    <legend class="font-semibold">{{ $label }}</legend>
                                    <div class="flex flex-wrap gap-3">
                                        @foreach ($type as $option)
                                            <label class="flex items-center gap-2">
                                                <input type="checkbox" name="rental_details[{{ $key }}][]" value="{{ $option }}" @checked(in_array($option, (array) $value, true))>
                                                {{ $option }}
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>
                                @continue
                            @endif
                            <label @if ($key === 'ram') x-show="technical" @elseif ($key === 'district') x-show="needsDistrict" @endif class="grid min-w-0 gap-1.5 text-sm font-semibold" for="{{ $profile }}-{{ $key }}">
                                {{ $label }}@if ($type === 'money') ({{ $key === 'visit_fee' ? 'FCFA / visite' : 'FCFA' }}) @elseif ($type === 'percent') (%) @endif
                                @if (is_array($type))
                                    <select id="{{ $profile }}-{{ $key }}" name="rental_details[{{ $key }}]" class="market-input">
                                        <option value="">Choisir</option>
                                        @foreach ($type as $option)
                                            <option @selected($value === $option)>{{ $option }}</option>
                                        @endforeach
                                    </select>
                                @else
                                    <input @if ($key === 'ram') x-bind:disabled="!technical" @elseif ($key === 'district') x-bind:disabled="!needsDistrict" @endif id="{{ $profile }}-{{ $key }}" name="rental_details[{{ $key }}]" value="{{ is_scalar($value) ? $value : '' }}" class="market-input"
                                        @if ($type === 'money') data-amount @endif
                                        @if ($type === 'text') type="text" maxlength="200"
                                        @else type="number" min="{{ in_array($key, ['minimum', 'maximum']) ? 1 : 0 }}" max="{{ match ($type) { 'percent' => 100, 'count' => 999, default => 999999999999 } }}" step="{{ $type === 'percent' ? '0.01' : '1' }}"
                                        @endif>
                                @endif
                            </label>
                        @endforeach
                    </div>
                </details>
            @endforeach
        </fieldset>
    @endforeach
    @unless ($collecting)
        @php($hasContacts = $listing->rental_phones || $whatsappNumber)
        <details @if ($hasContacts || $errors->has('rental_contacts.*') || old('rental_contacts.consent')) open @endif class="rounded-xl border border-market-line bg-market-paper/50">
            <summary class="cursor-pointer px-4 py-2 text-sm font-bold">Téléphones et WhatsApp</summary>
            <div class="market-fields px-4 pb-3">
                @foreach (['phone_1' => 'Téléphone 1', 'phone_2' => 'Téléphone 2', 'phone_3' => 'Téléphone 3', 'whatsapp' => 'Numéro WhatsApp'] as $key => $label)
                    @php($number = old('rental_contacts.'.$key, $key === 'whatsapp' ? $whatsappNumber : ($listing->rental_phones[$key] ?? null)))
                    <label @if (in_array($key, ['phone_2', 'phone_3'])) x-show="profile === 'house'" @endif class="grid min-w-0 gap-1.5 text-sm font-semibold" for="rental-{{ $key }}">{{ $label }}
                        <input @if (in_array($key, ['phone_2', 'phone_3'])) x-bind:disabled="profile !== 'house'" @endif id="rental-{{ $key }}" name="rental_contacts[{{ $key }}]" value="{{ is_scalar($number) ? $number : '' }}" type="tel" autocomplete="off" maxlength="16" placeholder="+241…" class="market-input">
                    </label>
                @endforeach
                <label class="flex items-start gap-2 text-sm sm:col-span-2">
                    <input type="checkbox" name="rental_contacts[consent]" value="1" class="mt-1" @checked(old('rental_contacts.consent', ! $errors->any() && $hasContacts))>
                    J’autorise l’affichage des téléphones et le contact WhatsApp via cette annonce.
                </label>
            </div>
        </details>
    @endunless
</fieldset>
