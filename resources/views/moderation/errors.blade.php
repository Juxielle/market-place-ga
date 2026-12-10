@if ($errors->any())
    <div role="alert" class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-950">
        <p class="font-semibold">Vérifiez les informations saisies.</p>
        <ul class="mt-1 list-disc space-y-1 pl-5">
            @foreach (array_unique($errors->all()) as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif
