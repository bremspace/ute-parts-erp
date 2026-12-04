{{-- F2-1 Lead Pipeline — .ui-v2. Bindings: LeadKanban.php --}}
<div
    class="ui-v2 space-y-6"
    x-data="{
        dragId: null,
        dragStage: null,
        overCol: null,
        pendingStage: null,
        showConfirm: false,
        confirmId: null,
        confirmMsg: '',
        mobileStage: @js(array_key_first($stages) ?? 'baru'),
        stageLabels: @js(collect($stages)->map(fn ($s) => $s['label'])->all()),
        moveLead(id, stage) {
            const from = this.dragStage;
            this.dragId = null;
            this.dragStage = null;
            this.overCol = null;
            if (from === stage) return;
            this.pendingStage = stage;
            $wire.updateStage(id, stage);
        },
    }"
    @confirm-delete.window="
        confirmId = $event.detail.leadId;
        confirmMsg = $event.detail.message || 'Yakin hapus lead ini? Tindakan ini tidak bisa dibatalkan.';
        showConfirm = true;
    "
    @keydown.escape.window="showConfirm = false"
>
    {{-- Submenu & Tabs Navigation --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 border-b border-slate-200 dark:border-slate-800 pb-4">
        <div class="flex items-center gap-1.5 p-1 rounded-xl bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 overflow-x-auto scrollbar-none max-w-full flex-nowrap">
            <a
                href="/app/crm"
                class="flex items-center gap-2 px-3.5 sm:px-4 py-2 rounded-lg text-xs font-bold transition-colors cursor-pointer min-h-[40px] text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-white dark:hover:bg-slate-700 whitespace-nowrap shrink-0"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span>Pelanggan &amp; Member</span>
            </a>

            <a
                href="/app/crm?activeTab=tier"
                class="flex items-center gap-2 px-3.5 sm:px-4 py-2 rounded-lg text-xs font-bold transition-colors cursor-pointer min-h-[40px] text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white hover:bg-white dark:hover:bg-slate-700 whitespace-nowrap shrink-0"
            >
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
                </svg>
                <span>Tier Loyalty &amp; Poin</span>
            </a>

            <div class="flex items-center gap-2 px-3.5 sm:px-4 py-2 rounded-lg text-xs font-bold bg-indigo-600 text-white shadow-sm min-h-[40px] whitespace-nowrap shrink-0">
                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2" />
                </svg>
                <span>Lead Pipeline</span>
                <span class="px-2 py-0.5 rounded-full text-xs bg-white/20 text-white font-mono tabular-nums">
                    {{ $summary['total'] ?? 0 }}
                </span>
            </div>
        </div>

        <div class="flex items-center gap-2 overflow-x-auto scrollbar-none flex-nowrap self-start md:self-auto">
            @can('reseller.view')
                <a
                    href="/app/reseller"
                    class="flex items-center gap-2 px-3.5 py-2 rounded-lg bg-amber-500/10 hover:bg-amber-500/20 border border-amber-500/25 text-amber-700 dark:text-amber-300 text-xs font-semibold transition-colors whitespace-nowrap min-h-[40px] cursor-pointer"
                    title="Portal mitra reseller, saldo komisi & penarikan"
                >
                    <span>Mitra Reseller &amp; Agen</span>
                    <span class="text-xs" aria-hidden="true">&rarr;</span>
                </a>
            @endcan
        </div>
    </div>

    {{-- Header + Filters --}}
    <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-3 sm:p-3.5 rounded-xl">
        <div class="flex flex-col md:flex-row items-stretch md:items-center gap-2.5 flex-1 min-w-0">
            <div class="flex-1 min-w-0 sm:min-w-[240px]">
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Cari nama, telepon, atau email lead..."
                    class="w-full px-3 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm text-slate-900 dark:text-slate-100 min-h-[44px] focus:outline-none focus:ring-2 focus:ring-indigo-500"
                />
            </div>
            <div class="grid grid-cols-2 sm:flex sm:items-center gap-2 w-full sm:w-auto">
                <select wire:model.live="filterSumber" class="px-3 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm sm:text-xs font-medium text-slate-900 dark:text-slate-100 min-h-[44px] w-full sm:w-auto focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="">Semua Sumber</option>
                    @foreach($sumberOptions as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
                <select wire:model.live="filterAssignedTo" class="px-3 py-2.5 rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm sm:text-xs font-medium text-slate-900 dark:text-slate-100 min-h-[44px] w-full sm:w-auto focus:outline-none focus:ring-2 focus:ring-indigo-500">
                    <option value="">Semua Penanggung Jawab</option>
                    @foreach($salesUsers as $u)
                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                    @endforeach
                </select>
                @if($search !== '' || $filterSumber || $filterAssignedTo)
                    <x-ui.button
                        variant="ghost"
                        size="sm"
                        @click="$wire.set('search', ''); $wire.set('filterSumber', null); $wire.set('filterAssignedTo', null)"
                        class="col-span-2 sm:col-span-1 min-h-[44px]"
                    >
                        Reset
                    </x-ui.button>
                @endif
            </div>
        </div>

        <div class="flex items-center gap-2 pt-2 xl:pt-0 border-t xl:border-t-0 border-slate-200 dark:border-slate-800 justify-stretch sm:justify-end">
            <x-ui.button
                wire:click="openCreateModal"
                variant="primary"
                class="flex-1 sm:flex-initial min-h-[44px] whitespace-nowrap"
            >
                + Tambah Lead
            </x-ui.button>
        </div>
    </div>

    {{-- Summary + Mini Funnel --}}
    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4 items-start">
        <div class="xl:col-span-2 grid grid-cols-2 md:grid-cols-3 2xl:grid-cols-5 gap-3">
            <x-ui.card>
                <p class="text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400 font-bold">Total Leads</p>
                <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-white tabular-nums font-mono">{{ $summary['total'] }}</p>
            </x-ui.card>
            <x-ui.card>
                <p class="text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400 font-bold">Total Nilai</p>
                <p class="mt-1 text-lg font-bold text-slate-900 dark:text-white tabular-nums font-mono">Rp {{ number_format((float) $summary['total_nilai'], 0, ',', '.') }}</p>
            </x-ui.card>
            <x-ui.card>
                <p class="text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400 font-bold">Nilai Menang</p>
                <p class="mt-1 text-lg font-bold text-emerald-600 dark:text-emerald-400 tabular-nums font-mono">Rp {{ number_format((float) $summary['won_nilai'], 0, ',', '.') }}</p>
            </x-ui.card>
            <x-ui.card>
                <p class="text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400 font-bold">Konversi</p>
                <p class="mt-1 text-2xl font-bold text-amber-600 dark:text-amber-400 tabular-nums font-mono">{{ str_replace('.', ',', (string) $summary['conversion_rate']) }}%</p>
            </x-ui.card>
            <x-ui.card>
                <p class="text-xs uppercase tracking-wider text-slate-500 dark:text-slate-400 font-bold">Kalah</p>
                <p class="mt-1 text-2xl font-bold text-rose-600 dark:text-rose-400 tabular-nums font-mono">{{ $summary['lost_count'] }}</p>
            </x-ui.card>
        </div>

        <x-ui.card title="Mini Funnel" subtitle="Distribusi tahap pipeline">
            @php $maxCount = max(1, (int) collect($kanbanData)->map(fn ($c) => $c->count())->max()); @endphp
            <div class="space-y-2">
                @foreach($stages as $stageKey => $stageMeta)
                    @php
                        $count = (int) ($kanbanData[$stageKey] ?? collect())->count();
                        $barClass = match ($stageMeta['color']) {
                            'primary' => 'bg-indigo-600',
                            'mint' => 'bg-emerald-500',
                            'amber' => 'bg-amber-500',
                            'red' => 'bg-rose-500',
                            default => 'bg-slate-400',
                        };
                    @endphp
                    <div class="flex items-center gap-2 text-xs">
                        <span class="w-24 truncate text-slate-600 dark:text-slate-300">{{ $stageMeta['label'] }}</span>
                        <div class="flex-1 h-3 rounded bg-slate-100 dark:bg-slate-800 overflow-hidden border border-slate-200 dark:border-slate-700">
                            <div
                                class="h-full {{ $barClass }} transition-[width] duration-500"
                                style="width: {{ max(2, (int) round(($count / $maxCount) * 100)) }}%"
                            ></div>
                        </div>
                        <span class="tabular-nums font-mono text-slate-900 dark:text-white font-semibold w-6 text-right">{{ $count }}</span>
                    </div>
                @endforeach
            </div>
        </x-ui.card>
    </div>

    {{-- Mobile Pipeline Stage Switcher (<768px) --}}
    <div class="md:hidden flex items-center gap-1.5 overflow-x-auto scrollbar-none pb-1 -mx-1 px-1" role="tablist" aria-label="Pilih tahap pipeline">
        @foreach($stages as $stageKey => $stageMeta)
            @php $stageCount = (int) ($kanbanData[$stageKey] ?? collect())->count(); @endphp
            <button
                type="button"
                role="tab"
                @click="mobileStage = '{{ $stageKey }}'"
                :aria-selected="mobileStage === '{{ $stageKey }}' ? 'true' : 'false'"
                :class="mobileStage === '{{ $stageKey }}'
                    ? 'bg-indigo-600 text-white border-indigo-600 shadow-sm'
                    : 'bg-white dark:bg-slate-900 text-slate-700 dark:text-slate-300 border-slate-200 dark:border-slate-700'"
                class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg border text-xs font-bold min-h-[44px] whitespace-nowrap shrink-0 cursor-pointer transition-colors"
            >
                <span>{{ $stageMeta['label'] }}</span>
                <span class="px-1.5 py-0.5 rounded-full text-xs font-mono tabular-nums bg-black/10 dark:bg-white/15">{{ $stageCount }}</span>
            </button>
        @endforeach
    </div>

    {{-- Kanban Board (Single-column switcher on <768px, full horizontal Kanban on >=768px) --}}
    <x-ui.dual-scroll
        class="pb-2 touch-pan-x"
        wire:loading.class="opacity-50 pointer-events-none"
        wire:target="search, filterSumber, filterAssignedTo, updateLead, createLead, deleteLead, convertLead"
    >
        <div class="flex gap-4 md:min-w-max items-start px-0.5">
            @foreach($stages as $stageKey => $stageMeta)
                @php
                    $colLeads = $kanbanData[$stageKey] ?? collect();
                    $dotClass = match ($stageMeta['color']) {
                        'primary' => 'bg-indigo-600',
                        'mint' => 'bg-emerald-500',
                        'amber' => 'bg-amber-500',
                        'red' => 'bg-rose-500',
                        default => 'bg-slate-400',
                    };
                @endphp
                <div
                    :class="mobileStage === '{{ $stageKey }}' ? 'flex w-full md:w-[290px]' : 'hidden md:flex md:w-[290px]'"
                    class="snap-center shrink-0 flex-col rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 overflow-hidden max-h-[72vh]"
                    wire:key="col-{{ $stageKey }}"
                    @dragover.prevent="overCol = '{{ $stageKey }}'"
                    @dragleave="overCol = null"
                    @drop.prevent="if (dragId) { moveLead(dragId, '{{ $stageKey }}'); }"
                >
                    {{-- Column Header --}}
                    <div
                        class="px-4 py-3 flex items-center justify-between border-b border-slate-200 dark:border-slate-800 transition-colors"
                        :class="overCol === '{{ $stageKey }}' ? 'bg-indigo-500/10' : 'bg-slate-50 dark:bg-slate-800/50'"
                    >
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="w-2 h-2 rounded-full shrink-0 {{ $dotClass }}"></span>
                            <h3 class="text-xs font-bold text-slate-900 dark:text-white uppercase tracking-wider truncate">{{ $stageMeta['label'] }}</h3>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <span
                                class="text-xs text-slate-600 dark:text-slate-300 tabular-nums font-mono bg-slate-200/70 dark:bg-slate-700/70 px-1.5 py-0.5 rounded"
                                title="Total nilai: Rp {{ number_format((float) $colLeads->sum('nilai_estimasi'), 0, ',', '.') }}"
                            >
                                Rp {{ number_format((float) $colLeads->sum('nilai_estimasi'), 0, ',', '.') }}
                            </span>
                            <span class="text-xs font-mono text-slate-700 dark:text-slate-200 tabular-nums bg-slate-200/70 dark:bg-slate-700/70 px-1.5 py-0.5 rounded">{{ $colLeads->count() }}</span>
                        </div>
                    </div>

                    {{-- Column Cards --}}
                    <div class="flex-1 overflow-y-auto p-2.5 space-y-2.5">
                        @forelse($colLeads as $lead)
                            @php
                                $ownerName = $lead->assignedTo?->name;
                                $initials = $ownerName
                                    ? collect(preg_split('/\s+/', trim($ownerName)))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('')
                                    : '';
                                $sumberVariant = match ($lead->sumber) {
                                    'referral' => 'warning',
                                    'marketplace' => 'info',
                                    'social_media' => 'success',
                                    'website' => 'warning',
                                    default => 'default',
                                };
                                $rawTel = preg_replace('/[^0-9+]/', '', (string) ($lead->telepon ?? ''));
                                $waDigits = preg_replace('/[^0-9]/', '', (string) ($lead->telepon ?? ''));
                                if (str_starts_with($waDigits, '0')) {
                                    $waDigits = '62' . substr($waDigits, 1);
                                }
                            @endphp
                            <div
                                class="group rounded-xl border border-slate-200 dark:border-slate-700/80 bg-slate-50/70 dark:bg-slate-800/40 hover:border-indigo-400/60 p-3 cursor-grab select-none active:cursor-grabbing transition-colors"
                                draggable="true"
                                @dragstart="dragId = {{ $lead->id }}; dragStage = '{{ $lead->stage }}'; $event.dataTransfer.setData('text/plain', '{{ $lead->id }}'); $event.dataTransfer.effectAllowed = 'move'"
                                @dragend="dragId = null; dragStage = null; overCol = null"
                                wire:key="lead-{{ $lead->id }}"
                            >
                                {{-- Nama + Sumber --}}
                                <div class="flex items-start justify-between gap-2 mb-1.5">
                                    <h4 class="font-bold text-slate-900 dark:text-white text-sm truncate" title="{{ $lead->nama }}">{{ $lead->nama }}</h4>
                                    <x-ui.badge :variant="$sumberVariant" class="shrink-0">
                                        {{ $lead->sumber_label }}
                                    </x-ui.badge>
                                </div>

                                {{-- Kontak --}}
                                <p class="text-xs font-mono text-slate-600 dark:text-slate-300 truncate">{{ $lead->telepon ?: '-' }}</p>
                                @if($lead->email)
                                    <p class="text-xs font-mono text-slate-500 dark:text-slate-400 truncate">{{ $lead->email }}</p>
                                @endif

                                {{-- Nilai Estimasi + PIC --}}
                                <div class="flex items-center justify-between gap-2 mt-2.5">
                                    <span class="text-sm font-bold tabular-nums font-mono {{ $lead->stage === 'won' ? 'text-emerald-600 dark:text-emerald-400' : ($lead->stage === 'lost' ? 'text-rose-600 dark:text-rose-400' : 'text-amber-600 dark:text-amber-400') }}">
                                        Rp {{ number_format((float) $lead->nilai_estimasi, 0, ',', '.') }}
                                    </span>
                                    @if($ownerName)
                                        <span class="flex items-center gap-1.5 min-w-0" title="PIC: {{ $ownerName }}">
                                            <span class="w-5 h-5 rounded-full bg-indigo-500/15 border border-indigo-500/40 text-indigo-600 dark:text-indigo-300 text-xs font-bold flex items-center justify-center shrink-0">{{ $initials }}</span>
                                            <span class="text-xs text-slate-600 dark:text-slate-300 truncate max-w-[90px]">{{ $ownerName }}</span>
                                        </span>
                                    @else
                                        <span class="text-xs text-slate-400">Belum ada PIC</span>
                                    @endif
                                </div>

                                {{-- Badge: Alasan Kalah / Relasi Pelanggan --}}
                                @if($lead->stage === 'lost' && $lead->lost_reason)
                                    <div class="mt-2">
                                        <x-ui.badge variant="danger">
                                            Alasan: {{ $lostReasonOptions[$lead->lost_reason] ?? $lead->lost_reason }}
                                        </x-ui.badge>
                                    </div>
                                @endif
                                @if($lead->pelanggan_id)
                                    <a
                                        href="/app/crm?search={{ urlencode($lead->kontak_nama) }}"
                                        class="mt-2 text-xs font-semibold text-emerald-700 dark:text-emerald-300 bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 px-2.5 py-1 rounded-full inline-flex items-center gap-1 transition-colors"
                                        title="Buka profil pelanggan 360 di CRM"
                                    >
                                        <span>Terhubung Pelanggan #{{ $lead->pelanggan_id }}</span>
                                        <span aria-hidden="true">&rarr;</span>
                                    </a>
                                @endif

                                {{-- Quick Contact WhatsApp & Telepon (>=44px touch target) --}}
                                @if($waDigits !== '' || $rawTel !== '')
                                    <div class="grid grid-cols-2 gap-1.5 mt-2.5">
                                        @if($waDigits !== '')
                                            <a
                                                href="https://wa.me/{{ $waDigits }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="min-h-[44px] px-2.5 rounded-lg bg-emerald-500/10 hover:bg-emerald-500/20 border border-emerald-500/30 text-emerald-700 dark:text-emerald-300 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition-colors"
                                            >
                                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                                </svg>
                                                <span>WhatsApp</span>
                                            </a>
                                        @endif
                                        @if($rawTel !== '')
                                            <a
                                                href="tel:{{ $rawTel }}"
                                                class="min-h-[44px] px-2.5 rounded-lg bg-indigo-500/10 hover:bg-indigo-500/20 border border-indigo-500/30 text-indigo-700 dark:text-indigo-300 text-xs font-semibold inline-flex items-center justify-center gap-1.5 transition-colors"
                                            >
                                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                                </svg>
                                                <span>Telepon</span>
                                            </a>
                                        @endif
                                    </div>
                                @endif

                                {{-- Konversi (won, belum punya pelanggan) --}}
                                @if($lead->stage === 'won' && ! $lead->pelanggan_id)
                                    <x-ui.button
                                        wire:click="confirmConvert({{ $lead->id }})"
                                        variant="success"
                                        size="sm"
                                        class="w-full mt-2.5 min-h-[44px]"
                                    >
                                        Konversi ke Pelanggan
                                    </x-ui.button>
                                @endif

                                {{-- Aksi --}}
                                <div class="flex items-center justify-end gap-1.5 pt-2 mt-2 border-t border-slate-200 dark:border-slate-700">
                                    <x-ui.button
                                        wire:click="openEditModal({{ $lead->id }})"
                                        @click="pendingStage = null"
                                        variant="ghost"
                                        size="sm"
                                        class="min-h-[44px] md:min-h-[34px]"
                                        title="Edit lead"
                                    >
                                        Edit
                                    </x-ui.button>
                                    <x-ui.button
                                        wire:click="confirmDelete({{ $lead->id }})"
                                        variant="danger"
                                        size="sm"
                                        class="min-h-[44px] md:min-h-[34px]"
                                        title="Hapus lead"
                                    >
                                        Hapus
                                    </x-ui.button>
                                </div>
                            </div>
                        @empty
                            <div class="text-center py-8 px-2 text-xs text-slate-400">
                                <svg class="w-6 h-6 mx-auto mb-1.5 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                                </svg>
                                <p>Kosong — tarik kartu<br>ke kolom ini</p>
                            </div>
                        @endforelse
                    </div>
                </div>
            @endforeach
        </div>
    </x-ui.dual-scroll>

    {{-- Modal Tambah Lead --}}
    @if($showCreateModal)
        @teleport('body')
            <div
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
                role="dialog"
                aria-modal="true"
                aria-label="Tambah Lead Baru"
            >
                <x-ui.card title="Tambah Lead Baru" class="w-full max-w-lg max-h-[90vh] overflow-y-auto shadow-xl">
                    <x-slot:action>
                        <x-ui.button wire:click="$set('showCreateModal', false)" variant="ghost" size="sm" class="min-h-11 min-w-11" aria-label="Tutup">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </x-ui.button>
                    </x-slot:action>

                    <div class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama <span class="text-rose-600 dark:text-rose-400">*</span></label>
                                <input type="text" wire:model="createForm.nama" placeholder="Nama lead / calon pelanggan" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm sm:text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                                @error('createForm.nama')<p class="text-xs text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Telepon</label>
                                <input type="text" wire:model="createForm.telepon" placeholder="08xx-xxxx-xxxx" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm sm:text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                                @error('createForm.telepon')<p class="text-xs text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Email</label>
                                <input type="email" wire:model="createForm.email" placeholder="lead@email.com" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm sm:text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                                @error('createForm.email')<p class="text-xs text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Sumber</label>
                                <select wire:model="createForm.sumber" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm sm:text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    @foreach($sumberOptions as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nilai Estimasi (Rp)</label>
                                <input type="text" inputmode="numeric" x-format-number wire:model="createForm.nilai_estimasi" placeholder="0" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm sm:text-xs font-bold tabular-nums font-mono text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                                @error('createForm.nilai_estimasi')<p class="text-xs text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Penanggung Jawab</label>
                                <select wire:model="createForm.assigned_to" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm sm:text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    <option value="">-- Belum ditugaskan --</option>
                                    @foreach($salesUsers as $u)
                                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                                    @endforeach
                                </select>
                                @error('createForm.assigned_to')<p class="text-xs text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Tahap Awal</label>
                            <select wire:model="createForm.stage" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm sm:text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                @foreach($stages as $stageKey => $stageMeta)
                                    <option value="{{ $stageKey }}">{{ $stageMeta['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Catatan</label>
                            <textarea wire:model="createForm.catatan" rows="2" placeholder="Kebutuhan, minat, atau kontak awal..." class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                        </div>
                    </div>

                    <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-700 mt-5">
                        <x-ui.button wire:click="$set('showCreateModal', false)" variant="ghost" class="flex-1 min-h-11">Batal</x-ui.button>
                        <x-ui.button wire:click="createLead" variant="primary" class="flex-1 min-h-11">Simpan Lead</x-ui.button>
                    </div>
                </x-ui.card>
            </div>
        @endteleport
    @endif

    {{-- Modal Edit Lead --}}
    @if($editingLeadId && $editForm)
        @teleport('body')
            <div
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
                role="dialog"
                aria-modal="true"
                aria-label="Edit Lead"
            >
                <x-ui.card
                    title="Edit Lead"
                    :subtitle="($editForm['nama'] ?? '-') . ' · #' . $editingLeadId"
                    class="w-full max-w-lg max-h-[90vh] overflow-y-auto shadow-xl"
                >
                    <x-slot:action>
                        <x-ui.button @click="pendingStage = null; $wire.set('editingLeadId', null)" variant="ghost" size="sm" class="min-h-11 min-w-11" aria-label="Tutup">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </x-ui.button>
                    </x-slot:action>

                    <div
                        x-show="pendingStage !== null"
                        x-cloak
                        x-transition.opacity
                        class="mb-4 p-3 rounded-xl bg-amber-500/10 border border-amber-500/30 text-xs text-amber-700 dark:text-amber-300 leading-relaxed"
                    >
                        Kartu dipindahkan ke tahap <strong x-text="stageLabels[pendingStage] ?? pendingStage"></strong>.
                        Periksa data di bawah, lalu klik <strong>Simpan Perubahan</strong> untuk konfirmasi.
                    </div>

                    <div class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nama <span class="text-rose-600 dark:text-rose-400">*</span></label>
                                <input type="text" wire:model="editForm.nama" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm sm:text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                                @error('editForm.nama')<p class="text-xs text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Telepon</label>
                                <input type="text" wire:model="editForm.telepon" placeholder="08xx-xxxx-xxxx" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm sm:text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                                @error('editForm.telepon')<p class="text-xs text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>@enderror
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Email</label>
                                <input type="email" wire:model="editForm.email" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm sm:text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                                @error('editForm.email')<p class="text-xs text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Sumber</label>
                                <select wire:model="editForm.sumber" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm sm:text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    @foreach($sumberOptions as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Tahap (Stage)</label>
                                <select wire:model.live="editForm.stage" @change="pendingStage = null" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm sm:text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    @foreach($stages as $stageKey => $stageMeta)
                                        <option value="{{ $stageKey }}">{{ $stageMeta['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Nilai Estimasi (Rp)</label>
                                <input type="text" inputmode="numeric" x-format-number wire:model="editForm.nilai_estimasi" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm sm:text-xs font-bold tabular-nums font-mono text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500" />
                                @error('editForm.nilai_estimasi')<p class="text-xs text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        @if(($editForm['stage'] ?? '') === 'lost')
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Alasan Kalah</label>
                                <select wire:model="editForm.lost_reason" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm sm:text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    <option value="">-- Pilih alasan --</option>
                                    @foreach($lostReasonOptions as $key => $label)
                                        <option value="{{ $key }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Penanggung Jawab</label>
                                <select wire:model="editForm.assigned_to" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-sm sm:text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    <option value="">-- Belum ditugaskan --</option>
                                    @foreach($salesUsers as $u)
                                        <option value="{{ $u->id }}">{{ $u->name }}</option>
                                    @endforeach
                                </select>
                                @error('editForm.assigned_to')<p class="text-xs text-rose-600 dark:text-rose-400 mt-1">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">Catatan</label>
                                <textarea wire:model="editForm.catatan" rows="2" class="w-full rounded-lg border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 px-3 py-2 text-xs font-medium text-slate-900 dark:text-slate-100 focus:outline-none focus:ring-2 focus:ring-indigo-500"></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-700 mt-5">
                        <x-ui.button @click="pendingStage = null; $wire.set('editingLeadId', null)" variant="ghost" class="flex-1 min-h-11">Batal</x-ui.button>
                        <x-ui.button wire:click="updateLead" @click="pendingStage = null" variant="primary" class="flex-1 min-h-11">Simpan Perubahan</x-ui.button>
                    </div>
                </x-ui.card>
            </div>
        @endteleport
    @endif

    {{-- Modal Konversi ke Pelanggan (won) --}}
    @if($showConvertModal)
        @php $convertLead = collect($kanbanData)->flatten()->firstWhere('id', $convertLeadId); @endphp
        @teleport('body')
            <div
                class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
                role="dialog"
                aria-modal="true"
                aria-label="Konversi ke Pelanggan"
            >
                <x-ui.card title="Konversi ke Pelanggan" class="w-full max-w-md shadow-xl">
                    <x-slot:action>
                        <x-ui.button wire:click="$set('showConvertModal', false)" variant="ghost" size="sm" class="min-h-11 min-w-11" aria-label="Tutup">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </x-ui.button>
                    </x-slot:action>

                    <div class="space-y-3">
                        <p class="text-xs text-slate-700 dark:text-slate-200 leading-relaxed">
                            Lead <strong class="text-slate-900 dark:text-white">{{ $convertLead->nama ?? '#' . $convertLeadId }}</strong>
                            @if($convertLead)
                                <span class="tabular-nums font-mono">dengan estimasi <strong class="text-emerald-600 dark:text-emerald-400">Rp {{ number_format((float) $convertLead->nilai_estimasi, 0, ',', '.') }}</strong></span>
                            @endif
                            akan dibuatkan data <strong class="text-emerald-600 dark:text-emerald-400">Pelanggan</strong> baru. Setelah dikonversi, lead ini tidak bisa dikonversi ulang.
                        </p>
                        <div class="p-3 rounded-xl bg-emerald-500/10 border border-emerald-500/30 text-xs text-emerald-700 dark:text-emerald-300">
                            Pelanggan baru langsung bisa dipakai di POS, Servis, dan loyalti.
                        </div>
                    </div>

                    <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-700 mt-5">
                        <x-ui.button wire:click="$set('showConvertModal', false)" variant="ghost" class="flex-1 min-h-11">Batal</x-ui.button>
                        <x-ui.button wire:click="convertLead" variant="success" class="flex-1 min-h-11">Ya, Konversi</x-ui.button>
                    </div>
                </x-ui.card>
            </div>
        @endteleport
    @endif

    {{-- Confirm Hapus Lead --}}
    @teleport('body')
        <div
            x-show="showConfirm"
            x-cloak
            x-transition.opacity
            class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/60 p-4"
            role="dialog"
            aria-modal="true"
            aria-label="Hapus Lead"
        >
            <x-ui.card title="Hapus Lead" class="w-full max-w-sm shadow-xl">
                <x-slot:action>
                    <x-ui.button @click="showConfirm = false" variant="ghost" size="sm" class="min-h-11 min-w-11" aria-label="Tutup">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </x-ui.button>
                </x-slot:action>

                <p class="text-xs text-slate-700 dark:text-slate-200 leading-relaxed" x-text="confirmMsg"></p>

                <div class="flex gap-3 pt-4 border-t border-slate-200 dark:border-slate-700 mt-5">
                    <x-ui.button @click="showConfirm = false" variant="ghost" class="flex-1 min-h-11">Batal</x-ui.button>
                    <x-ui.button @click="$wire.deleteLead(confirmId); showConfirm = false" variant="danger" class="flex-1 min-h-11">Ya, Hapus</x-ui.button>
                </div>
            </x-ui.card>
        </div>
    @endteleport
</div>
