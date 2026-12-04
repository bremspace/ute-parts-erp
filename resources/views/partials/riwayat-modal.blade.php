{{-- [F1-4] Modal Riwayat Aktivitas — include dari komponen Livewire pemilik
     (wajib punya trait PunyaRiwayatAktivitas: $showRiwayatModal, $riwayatTipe, $riwayatId). --}}
@if(! empty($showRiwayatModal) && ! empty($riwayatId))
    <div class="ui-v2 fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-slate-950/65 sm:p-4">
        <div class="w-full max-w-5xl bg-up-bg-surface border border-up-border p-5 sm:p-6 rounded-t-2xl sm:rounded-2xl shadow-2xl relative max-h-[92dvh] overflow-y-auto overscroll-contain text-up-text pb-[env(safe-area-inset-bottom)] sm:pb-6">
            <div class="flex items-center justify-between pb-4 mb-4 border-b border-up-border-subtle">
                <h3 class="text-lg font-display font-bold text-up-text">Riwayat Aktivitas</h3>
                <button type="button" wire:click="tutupRiwayat" class="w-11 h-11 min-h-[44px] min-w-[44px] sm:w-9 sm:h-9 sm:min-h-[36px] sm:min-w-[36px] rounded-xl flex items-center justify-center text-up-text-muted hover:text-up-text hover:bg-up-bg-hover transition-colors cursor-pointer" aria-label="Tutup riwayat">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            @livewire(
                \App\Modules\Rbac\Livewire\RiwayatAktivitas::class,
                ['tipe' => $riwayatTipe, 'entityId' => (int) $riwayatId],
                key('riwayat-aktivitas-'.$riwayatTipe.'-'.$riwayatId)
            )
        </div>
    </div>
@endif
