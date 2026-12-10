<form method="post" action="{{ $action }}" class="mt-4 grid max-w-lg gap-3 border-t border-market-line pt-4">
    @csrf
    <x-field name="reason" label="Motif de la décision" required minlength="5" maxlength="500" />
    <div class="flex flex-wrap items-center gap-3">
        <x-button type="submit" name="decision" value="upheld">{{ $accept }}</x-button>
        <button type="submit" name="decision" value="dismissed" class="text-sm font-semibold text-red-800 underline">Rejeter</button>
    </div>
</form>
