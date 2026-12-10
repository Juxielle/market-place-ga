<section class="mt-8 max-w-md">
    <div class="market-card p-5 sm:p-6">
        <div class="flex items-center gap-2.5">
            <span class="grid size-9 place-items-center rounded-xl bg-market-paper text-market-green"><x-icon name="lock" class="size-4" /></span>
            <h2 class="text-lg font-bold tracking-tight">Sessions</h2>
        </div>
        <form wire:submit="revokeOtherSessions" class="mt-4 grid gap-4">
            <x-field name="password" label="Mot de passe actuel" type="password" autocomplete="current-password" wire:model="password" required />
            <x-button class="justify-self-start" wire:loading.attr="disabled">Fermer les autres sessions</x-button>
        </form>
    </div>
</section>
