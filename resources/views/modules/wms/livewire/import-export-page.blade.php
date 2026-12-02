<div class="space-y-6 max-w-7xl mx-auto pb-12"
     @if($importStep === 'selesai' || ($activeImportLog && $activeImportLog['status'] === 'proses')) wire:poll.1200ms="cekStatusImport" @endif
     @if($activeTab === 'foto' && ($fotoStep === 'processing' || ($activeFotoImportLog && $activeFotoImportLog['status'] === 'proses'))) wire:poll.1200ms="cekStatusFotoImport" @endif>
    {{-- Top Bar Navigation --}}
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-up-border pb-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-up-text-muted">
                <a href="/app/wms" wire:navigate class="hover:text-up-primary transition-colors">WMS</a>
                <span>/</span>
                <span class="text-up-text-secondary">Export &amp; Import Produk</span>
            </div>
            <h1 class="text-xl sm:text-2xl font-bold text-up-text mt-1">
                Workspace Export &amp; Import Produk
            </h1>
            <p class="text-xs text-up-text-secondary">
                Inisialisasi katalog master produk, migrasi data SID Retail, pencocokan duplikasi SKU, dan ekspor data inventori.
            </p>
        </div>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 w-full sm:w-auto">
            <a href="/app/wms" wire:navigate
               class="min-h-[44px] px-4 py-2.5 rounded-xl bg-up-bg-muted hover:bg-up-bg-hover border border-up-border text-up-text font-semibold text-xs transition-colors inline-flex items-center justify-center gap-1.5 cursor-pointer">
                <span>&larr; Kembali ke Produk</span>
            </a>
            <button type="button" wire:click="downloadTemplate"
                    class="min-h-[44px] px-4 py-2.5 rounded-xl bg-up-primary/10 hover:bg-up-primary/20 text-up-primary border border-up-primary/30 font-bold text-xs transition-colors inline-flex items-center justify-center gap-1.5 cursor-pointer">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" x2="12" y1="15" y2="3"/>
                </svg>
                <span>Unduh Template Excel</span>
            </button>
        </div>
    </div>

    {{-- Main Navigation Tabs --}}
    <div class="flex items-center gap-2 p-1.5 bg-up-bg-muted rounded-2xl border border-up-border w-full sm:w-fit overflow-x-auto no-scrollbar">
        <a href="{{ url('/app/wms/import-export/import') }}"
           wire:click.prevent="setTab('import')"
           class="min-h-[44px] px-4 sm:px-5 py-2 rounded-xl text-xs font-bold transition-colors inline-flex items-center justify-center whitespace-nowrap cursor-pointer {{ $activeTab === 'import' ? 'bg-up-primary text-white' : 'text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover' }}">
            Import Master Produk
        </a>
        <a href="{{ url('/app/wms/import-export/atribut') }}"
           wire:click.prevent="setTab('atribut')"
           class="min-h-[44px] px-4 sm:px-5 py-2 rounded-xl text-xs font-bold transition-colors inline-flex items-center justify-center whitespace-nowrap cursor-pointer {{ $activeTab === 'atribut' ? 'bg-up-primary text-white' : 'text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover' }}">
            Atribut (Kategori, Brand, dll)
        </a>
        <a href="{{ url('/app/wms/import-export/foto') }}"
           wire:click.prevent="setTab('foto')"
           class="min-h-[44px] px-4 sm:px-5 py-2 rounded-xl text-xs font-bold transition-colors inline-flex items-center justify-center whitespace-nowrap cursor-pointer {{ $activeTab === 'foto' ? 'bg-up-primary text-white' : 'text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover' }}">
            Import Foto Massal
        </a>
        <a href="{{ url('/app/wms/import-export/export') }}"
           wire:click.prevent="setTab('export')"
           class="min-h-[44px] px-4 sm:px-5 py-2 rounded-xl text-xs font-bold transition-colors inline-flex items-center justify-center whitespace-nowrap cursor-pointer {{ $activeTab === 'export' ? 'bg-up-primary text-white' : 'text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover' }}">
            Ekspor Master &amp; Template
        </a>
    </div>

    @if($activeTab === 'import')
        @include('modules.wms.livewire.partials.import.tab-import')
    @elseif($activeTab === 'foto')
        @include('modules.wms.livewire.partials.import.tab-foto')
    @elseif($activeTab === 'export')
        @include('modules.wms.livewire.partials.import.tab-export')
    @elseif($activeTab === 'atribut')
        @include('modules.wms.livewire.partials.import.tab-atribut')
    @endif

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
                    @this.call('setTab', last);
                }
            });
        });
    </script>
</div>
