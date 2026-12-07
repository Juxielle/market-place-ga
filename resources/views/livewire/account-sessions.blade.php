<section class="mt-8 max-w-md rounded-xl border border-stone-200 bg-white p-6">
    <h2 class="text-lg font-semibold">Sessions</h2>
    <form wire:submit="revokeOtherSessions" class="mt-4 grid gap-4">
        <x-field name="password" label="Mot de passe actuel" type="password" autocomplete="current-password" wire:model="password" required />
        <x-button class="justify-self-start" wire:loading.attr="disabled">Fermer les autres sessions</x-button>
    </form>
</section>
