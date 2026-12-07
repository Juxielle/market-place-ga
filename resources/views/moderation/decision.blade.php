<form method="post" action="{{ $action }}" class="mt-3 grid max-w-lg gap-2">
    @csrf
    <x-field name="reason" label="Motif de la décision" required minlength="5" maxlength="500" />
    <div class="flex gap-4">
        <x-button type="submit" name="decision" value="upheld">{{ $accept }}</x-button>
        <button type="submit" name="decision" value="dismissed" class="underline">Rejeter</button>
    </div>
</form>
