<div class="ui-v2 space-y-6 w-full min-w-0 max-w-full overflow-hidden">
    {{-- Header + Periode (Responsive, No Overlap) --}}
    <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-4">
        {{-- Navigation Tabs: Horizontal Scroll on Mobile --}}
        <div class="flex items-center gap-1.5 sm:gap-2 overflow-x-auto pb-1 max-w-full flex-nowrap scrollbar-none scroll-smooth touch-pan-x -mx-1 px-1 sm:mx-0 sm:px-0">
            @foreach([
                'laporan' => 'Laporan',
                'jurnal' => 'Jurnal',
                'buku-besar' => 'Buku Besar / Mutasi',
                'coa' => 'COA',
                'piutang' => 'Piutang',
                'utang' => 'Utang',
                'matching-kas' => 'Matching Kas',
                'diagnosa-neraca' => 'Diagnosa Neraca',
                'tutup-buku' => 'Tutup Buku',
                'neraca-saldo' => 'Neraca Saldo (4K)',
                'rekonsiliasi-bank' => 'Rekonsiliasi Bank',
            ] as $kode => $label)
                <a
                    href="{{ url('/app/akunting/' . $kode) }}"
                    wire:click.prevent="pilihTab('{{ $kode }}')"
                    @class([
                        'px-3.5 sm:px-4 py-2 rounded-lg text-xs font-bold transition-colors min-h-[44px] whitespace-nowrap shrink-0 inline-flex items-center justify-center cursor-pointer',
                        'bg-indigo-600 text-white shadow-sm' => $activeTab === $kode,
                        'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white border border-slate-200 dark:border-slate-700 hover:bg-slate-200 dark:hover:bg-slate-700' => $activeTab !== $kode,
                    ])
                >
                    {{ $label }}
                </a>
            @endforeach
        </div>

        {{-- Filter & Periode Controls --}}
        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 w-full lg:w-auto shrink-0">
            @if(auth()->user()?->can('laporan.konsolidasi'))
                <div class="flex items-center bg-slate-100 dark:bg-slate-800 p-1 rounded-lg border border-slate-200 dark:border-slate-700 text-xs font-semibold w-full sm:w-auto">
                    <button
                        type="button"
                        wire:click="setCakupanLaporan('cabang')"
                        @class([
                            'flex-1 sm:flex-initial px-3 py-1.5 rounded-md transition-colors cursor-pointer text-center whitespace-nowrap',
                            'bg-indigo-600 text-white shadow-sm' => $cakupanLaporan === 'cabang',
                            'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200' => $cakupanLaporan !== 'cabang',
                        ])
                    >
                        {{ session('cabang_nama', 'Cabang Ini') }}
                    </button>
                    <button
                        type="button"
                        wire:click="setCakupanLaporan('konsolidasi')"
                        @class([
                            'flex-1 sm:flex-initial px-3 py-1.5 rounded-md transition-colors cursor-pointer flex items-center justify-center gap-1.5 whitespace-nowrap',
                            'bg-amber-600 text-white shadow-sm' => $cakupanLaporan === 'konsolidasi',
                            'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200' => $cakupanLaporan !== 'konsolidasi',
                        ])
                    >
                        <span>Konsolidasi</span>
                    </button>
                </div>
            @endif

            <div class="flex items-center gap-2 w-full sm:w-auto">
                <label class="text-xs text-slate-500 dark:text-slate-400 font-medium hidden sm:inline">Periode</label>
                <div class="flex items-center gap-1.5 w-full sm:w-auto">
                    <input
                        type="date"
                        wire:model.live="periodeDari"
                        class="flex-1 sm:w-32 px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-slate-100 min-h-[40px] focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    />
                    <span class="text-slate-400 text-xs">-</span>
                    <input
                        type="date"
                        wire:model.live="periodeSampai"
                        class="flex-1 sm:w-32 px-2.5 py-1.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs font-medium text-slate-900 dark:text-slate-100 min-h-[40px] focus:outline-none focus:ring-2 focus:ring-indigo-500"
                    />
                </div>
                <x-ui.button
                    wire:click="segarkanLaporan"
                    variant="secondary"
                    size="sm"
                    title="Sinkronkan & Segarkan Laporan"
                    aria-label="Sinkronkan dan segarkan laporan"
                    class="min-h-[40px] px-2.5"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                </x-ui.button>
            </div>
        </div>
    </div>

    {{-- Tab Content: Only Active Tab Rendered in DOM --}}
    @if($activeTab === 'laporan')
        @include('modules.akunting.livewire.partials.tab-laporan')
    @elseif($activeTab === 'jurnal')
        @include('modules.akunting.livewire.partials.tab-jurnal')
    @elseif($activeTab === 'buku-besar')
        @include('modules.akunting.livewire.partials.tab-buku-besar')
    @elseif($activeTab === 'coa')
        @include('modules.akunting.livewire.partials.tab-coa')
    @elseif($activeTab === 'piutang')
        @include('modules.akunting.livewire.partials.tab-piutang')
    @elseif($activeTab === 'utang')
        @include('modules.akunting.livewire.partials.tab-utang')
    @elseif($activeTab === 'matching-kas')
        @include('modules.akunting.livewire.partials.tab-matching-kas')
    @elseif($activeTab === 'diagnosa-neraca')
        @include('modules.akunting.livewire.partials.tab-diagnosa-neraca')
    @elseif($activeTab === 'tutup-buku')
        @include('modules.akunting.livewire.partials.tab-tutup-buku')
    @elseif($activeTab === 'neraca-saldo')
        @include('modules.akunting.livewire.partials.tab-neraca-saldo')
    @elseif($activeTab === 'rekonsiliasi-bank')
        @include('modules.akunting.livewire.partials.tab-rekonsiliasi-bank')
    @endif

    {{-- [F1-4] Modal riwayat audit trail per entitas (jurnal / piutang / utang) --}}
    @include('partials.riwayat-modal')

    {{-- Modals: Jurnal, COA, Reversal --}}
    @include('modules.akunting.livewire.partials.modals-jurnal-coa')

    {{-- Modals: Utang, Piutang, Matching Kas, Tutup/Buka Buku, Rekonsiliasi Bank --}}
    @include('modules.akunting.livewire.partials.modals-subledger-periode')

    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        document.addEventListener('livewire:initialized', () => {
            Livewire.on('tab-changed', (event) => {
                if (event.url && window.location.href !== event.url) {
                    window.history.pushState(null, '', event.url);
                }
            });

            window.addEventListener('popstate', () => {
                const parts = window.location.pathname.split('/');
                const last = parts[parts.length - 1];
                if (last && @this) {
                    @this.call('pilihTab', last);
                }
            });
        });
    </script>
</div>
