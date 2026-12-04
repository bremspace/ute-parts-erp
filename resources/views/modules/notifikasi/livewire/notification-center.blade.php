<div
    class="ui-v2 relative"
    wire:poll.60s="checkNewNotifications"
    x-data="{ open: @entangle('open').live }"
    @click.outside="open = false"
    @keydown.escape.window="open = false"
>
    {{-- Solid mobile backdrop (<640px, zero backdrop-blur) --}}
    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition-opacity duration-200 ease-[cubic-bezier(0.32,0.72,0,1)]"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity duration-150 ease-[cubic-bezier(0.23,1,0.32,1)]"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-slate-950/60 z-[90] sm:hidden"
        @click="open = false"
        aria-hidden="true"
    ></div>

    {{-- Bell Trigger Button --}}
    <button
        type="button"
        @click="open = !open"
        :aria-expanded="open ? 'true' : 'false'"
        aria-haspopup="true"
        title="Pusat Notifikasi"
        aria-label="Pusat Notifikasi"
        class="relative p-2 rounded-xl text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover transition-[background-color,color] duration-150 cursor-pointer flex items-center justify-center min-w-[44px] min-h-[44px] sm:min-w-[40px] sm:min-h-[40px]"
        :class="{ 'bg-up-bg-hover text-up-text': open }"
    >
        <svg class="w-5 h-5 transition-transform duration-150 active:scale-95" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
        </svg>

        @if($totalUnprocessedCount > 0)
            <span class="absolute -top-0.5 -right-0.5 sm:-top-1 sm:-right-1 inline-flex items-center justify-center h-5 min-w-[20px] px-1 rounded-full bg-up-red text-white text-xs font-mono tabular-nums font-bold ring-2 ring-up-bg-surface pointer-events-none">
                {{ $totalUnprocessedCount > 99 ? '99+' : $totalUnprocessedCount }}
            </span>
        @endif
    </button>

    {{-- Notification Panel: Bottom sheet on mobile (<640px), crisp origin-top-right popover on desktop (sm+) --}}
    <div
        x-show="open"
        x-cloak
        role="dialog"
        aria-label="Pusat Notifikasi"
        x-transition:enter="transition-[transform,opacity] duration-180 ease-[cubic-bezier(0.23,1,0.32,1)]"
        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="transition-[transform,opacity] duration-150 ease-[cubic-bezier(0.23,1,0.32,1)]"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        class="fixed inset-x-0 bottom-0 sm:inset-x-auto sm:bottom-auto sm:absolute sm:right-0 sm:top-full sm:mt-2 sm:w-96 md:w-[440px] origin-bottom sm:origin-top-right max-h-[85dvh] sm:max-h-[80vh] rounded-t-3xl sm:rounded-2xl bg-up-bg-surface border border-up-border shadow-xl z-[100] flex flex-col overflow-hidden pb-[env(safe-area-inset-bottom)] sm:pb-0"
    >
        {{-- Mobile Sheet Handle --}}
        <div class="sm:hidden flex justify-center pt-2.5 pb-1 shrink-0" aria-hidden="true">
            <span class="w-10 h-1 rounded-full bg-up-border-strong"></span>
        </div>

        {{-- Header --}}
        <div class="p-3.5 sm:p-4 border-b border-up-border-subtle bg-up-bg-elevated/50 shrink-0">
            <div class="flex items-center justify-between gap-2 sm:gap-3 mb-3">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="p-1.5 rounded-xl bg-up-primary/12 text-up-primary shrink-0">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 class="text-sm font-bold text-up-text tracking-tight truncate">Pusat Notifikasi</h3>
                        <p class="text-xs text-up-text-secondary truncate">Sesuai Role &amp; Preferensi Anda</p>
                    </div>
                </div>

                <div class="flex items-center gap-1 shrink-0" x-data="{ soundActive: window.isUteNotificationSoundEnabled ? window.isUteNotificationSoundEnabled() : true }">
                    {{-- Sound Toggle --}}
                    <button
                        type="button"
                        @click="soundActive = window.toggleUteNotificationSound(); if (soundActive) window.playUteNotificationSound(window.getUteSoundPreset()); $wire.setSoundEnabled(soundActive);"
                        :title="soundActive ? 'Suara notifikasi aktif (klik untuk membisukan)' : 'Suara notifikasi dibisukan (klik untuk aktifkan)'"
                        :aria-label="soundActive ? 'Bisukan suara notifikasi' : 'Aktifkan suara notifikasi'"
                        class="w-9 h-9 rounded-lg transition-colors duration-150 cursor-pointer inline-flex items-center justify-center"
                        :class="soundActive ? 'text-emerald-600 dark:text-emerald-400 hover:bg-emerald-500/10' : 'text-up-text-muted hover:bg-up-bg-hover'"
                    >
                        <svg x-show="soundActive" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.536 8.464a5 5 0 010 7.072m2.828-9.9a9 9 0 010 12.728M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
                        </svg>
                        <svg x-show="!soundActive" x-cloak class="w-4 h-4 text-up-red" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5.586 15H4a1 1 0 01-1-1v-4a1 1 0 011-1h1.586l4.707-4.707C10.923 3.663 12 4.109 12 5v14c0 .891-1.077 1.337-1.707.707L5.586 15z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2" />
                        </svg>
                    </button>

                    {{-- Test Chime Button --}}
                    <button
                        type="button"
                        onclick="window.playUteNotificationSound(window.getUteSoundPreset())"
                        title="Uji Suara Notifikasi"
                        class="px-2 h-9 rounded-lg text-up-text-secondary hover:text-up-primary hover:bg-up-primary/10 transition-colors duration-150 cursor-pointer text-xs font-mono font-bold"
                    >
                        UJI
                    </button>

                    {{-- Event Preference Gear Toggle --}}
                    <button
                        type="button"
                        wire:click="setFilter('{{ $filter === 'pengaturan' ? 'belum_proses' : 'pengaturan' }}')"
                        title="Pilih Event Notifikasi"
                        aria-label="Pengaturan event notifikasi"
                        class="w-9 h-9 rounded-lg transition-colors duration-150 cursor-pointer inline-flex items-center justify-center {{ $filter === 'pengaturan' ? 'bg-up-primary/15 text-up-primary' : 'text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover' }}"
                    >
                        <svg class="w-4 h-4 transition-transform duration-150 {{ $filter === 'pengaturan' ? 'rotate-90 text-up-primary' : '' }}" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </button>

                    {{-- Mobile Close Button --}}
                    <button
                        type="button"
                        @click="open = false"
                        aria-label="Tutup panel notifikasi"
                        class="sm:hidden w-10 h-10 rounded-lg text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover inline-flex items-center justify-center cursor-pointer"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            @if($totalUnprocessedCount > 0 && $filter !== 'pengaturan')
                <div class="mb-2.5">
                    <x-ui.button
                        variant="secondary"
                        size="sm"
                        wire:click="markAllAsRead"
                        target="markAllAsRead"
                        class="w-full"
                    >
                        Tandai Semua Dibaca
                    </x-ui.button>
                </div>
            @endif

            {{-- Filter Tabs --}}
            <div class="flex items-center gap-1 bg-up-bg-elevated p-1 rounded-xl border border-up-border-subtle">
                <button
                    type="button"
                    wire:click="setFilter('belum_proses')"
                    class="flex-1 min-h-[36px] py-1.5 px-2 rounded-lg text-xs font-semibold transition-[background-color,color] duration-150 flex items-center justify-center gap-1.5 cursor-pointer {{ $filter === 'belum_proses' ? 'bg-up-bg-surface text-up-red shadow-xs border border-up-border-subtle' : 'text-up-text-secondary hover:text-up-text' }}"
                >
                    @if($totalUnprocessedCount > 0)
                        <span class="w-1.5 h-1.5 rounded-full bg-up-red shrink-0"></span>
                    @endif
                    <span>Belum Selesai</span>
                    @if($totalUnprocessedCount > 0)
                        <span class="text-xs font-mono tabular-nums px-1.5 rounded-full bg-red-500/15 text-red-700 dark:text-red-400 font-bold">{{ $totalUnprocessedCount }}</span>
                    @endif
                </button>

                <button
                    type="button"
                    wire:click="setFilter('approval')"
                    class="min-h-[36px] py-1.5 px-2.5 rounded-lg text-xs font-semibold transition-[background-color,color] duration-150 flex items-center justify-center gap-1 cursor-pointer {{ $filter === 'approval' ? 'bg-up-bg-surface text-amber-700 dark:text-amber-400 shadow-xs border border-up-border-subtle' : 'text-up-text-secondary hover:text-up-text' }}"
                >
                    <span>Approval</span>
                    @if($pendingApprovalCount > 0)
                        <span class="text-xs font-mono tabular-nums px-1.5 rounded-full bg-amber-500/15 text-amber-700 dark:text-amber-400 font-bold">{{ $pendingApprovalCount }}</span>
                    @endif
                </button>

                <button
                    type="button"
                    wire:click="setFilter('semua')"
                    class="min-h-[36px] py-1.5 px-2.5 rounded-lg text-xs font-semibold transition-[background-color,color] duration-150 flex items-center justify-center cursor-pointer {{ $filter === 'semua' ? 'bg-up-bg-surface text-up-text shadow-xs border border-up-border-subtle' : 'text-up-text-secondary hover:text-up-text' }}"
                >
                    <span>Semua</span>
                </button>
            </div>
        </div>

        {{-- Notification List OR Settings View --}}
        <div class="flex-1 overflow-y-auto p-3 space-y-2">
            {{-- VIEW 1: PREFERENSI NOTIFIKASI EVENT --}}
            @if($filter === 'pengaturan')
                <div class="space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h4 class="text-xs font-bold uppercase tracking-wider text-up-text">Pilih Event Notifikasi</h4>
                            <p class="text-xs text-up-text-secondary mt-0.5">Aktifkan notifikasi yang relevan</p>
                        </div>
                        <x-ui.button variant="ghost" size="xs" wire:click="selectAllEventPreferences">
                            Pilih Semua
                        </x-ui.button>
                    </div>

                    <div class="space-y-2">
                        @foreach($availableEvents as $kategoriKey => $ev)
                            @php $isEnabled = in_array($kategoriKey, $userEvents); @endphp
                            <button
                                type="button"
                                wire:click="toggleEventPreference('{{ $kategoriKey }}')"
                                aria-pressed="{{ $isEnabled ? 'true' : 'false' }}"
                                class="w-full text-left p-3 rounded-xl border transition-[border-color,background-color,opacity] duration-150 cursor-pointer flex items-center justify-between gap-3 min-h-[44px] {{ $isEnabled ? 'bg-up-primary/8 border-up-primary/30' : 'bg-up-bg-elevated border-up-border-subtle opacity-65' }}"
                            >
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-2 mb-0.5">
                                        <span class="text-xs font-bold text-up-text">{{ $ev['label'] }}</span>
                                        <x-ui.badge
                                            :variant="$isEnabled ? 'primary' : 'neutral'"
                                            :dot="false"
                                            size="xs"
                                            :label="$isEnabled ? 'AKTIF' : 'NONAKTIF'"
                                        />
                                    </div>
                                    <p class="text-xs text-up-text-secondary leading-snug">{{ $ev['desc'] }}</p>
                                </div>

                                <div class="w-11 h-6 rounded-full transition-colors duration-150 p-0.5 flex items-center shrink-0 {{ $isEnabled ? 'bg-up-primary' : 'bg-up-border-strong' }}">
                                    <div class="w-5 h-5 rounded-full bg-white shadow-xs transition-transform duration-150 {{ $isEnabled ? 'translate-x-5' : 'translate-x-0' }}"></div>
                                </div>
                            </button>
                        @endforeach
                    </div>

                    {{-- SUARA NOTIFIKASI --}}
                    <div class="pt-3 border-t border-up-border-subtle space-y-3">
                        <div class="flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-up-text">Suara Notifikasi</p>
                                <p class="text-xs text-up-text-secondary">Preset suara otomatis, tanpa file MP3.</p>
                            </div>
                            <x-ui.button
                                :variant="$soundEnabled ? 'mint' : 'secondary'"
                                size="xs"
                                wire:click="setSoundEnabled({{ $soundEnabled ? 'false' : 'true' }})"
                            >
                                {{ $soundEnabled ? 'AKTIF' : 'DIBISUKAN' }}
                            </x-ui.button>
                        </div>

                        <div>
                            <label for="notif-sound-preset" class="block text-xs font-semibold text-up-text-secondary mb-1.5">Preset Utama</label>
                            <div class="flex gap-2">
                                <select
                                    id="notif-sound-preset"
                                    wire:change="setSoundPreset($event.target.value)"
                                    class="ui-input-native flex-1 min-w-0 px-3 py-2 min-h-[44px] sm:min-h-[36px] rounded-xl bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text focus:outline-none focus:ring-2 focus:border-up-primary focus:ring-up-primary/20 cursor-pointer"
                                >
                                    @foreach(\App\Modules\Notifikasi\Livewire\NotificationCenter::$soundPresets as $key => $label)
                                        <option value="{{ $key }}" {{ $soundPreset === $key ? 'selected' : '' }}>{{ $label }}</option>
                                    @endforeach
                                </select>
                                <x-ui.button
                                    variant="secondary"
                                    size="sm"
                                    onclick="window.playUteNotificationSound('{{ $soundPreset }}')"
                                    title="Uji preset"
                                >
                                    UJI
                                </x-ui.button>
                            </div>
                        </div>

                        <div>
                            <p class="text-xs font-semibold text-up-text-secondary mb-1.5">Suara per Event</p>
                            <div class="space-y-2">
                                @foreach($availableEvents as $kategoriKey => $ev)
                                    <div class="flex items-center gap-2">
                                        <span class="flex-1 min-w-0 truncate text-xs text-up-text-secondary">{{ $ev['label'] }}</span>
                                        <select
                                            aria-label="Suara untuk {{ $ev['label'] }}"
                                            wire:change="setEventSound('{{ $kategoriKey }}', $event.target.value)"
                                            class="ui-input-native w-36 px-2.5 py-1.5 min-h-[40px] sm:min-h-[32px] rounded-lg bg-up-bg-input border border-up-border text-base sm:text-xs text-up-text focus:outline-none focus:ring-2 focus:border-up-primary focus:ring-up-primary/20 cursor-pointer"
                                        >
                                            <option value="">Ikut preset</option>
                                            @foreach(\App\Modules\Notifikasi\Livewire\NotificationCenter::$soundPresets as $key => $label)
                                                <option value="{{ $key }}" {{ ($soundEvents[$kategoriKey] ?? '') === $key ? 'selected' : '' }}>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="pt-2">
                        <x-ui.button variant="primary" size="md" class="w-full" wire:click="setFilter('belum_proses')">
                            Selesai &amp; Simpan Preferensi
                        </x-ui.button>
                    </div>
                </div>

            {{-- VIEW 2: LIST NOTIFIKASI & APPROVALS --}}
            @else
                {{-- Pending Approval Cards --}}
                @if(($filter === 'semua' || $filter === 'belum_proses' || $filter === 'approval') && $pendingApprovals->isNotEmpty())
                    @foreach($pendingApprovals as $appr)
                        <div class="p-3.5 rounded-2xl bg-amber-500/10 border border-amber-500/25 space-y-2">
                            <div class="flex items-start gap-3">
                                <div class="p-2 rounded-xl bg-amber-500/20 text-amber-700 dark:text-amber-400 shrink-0 mt-0.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                    </svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-center gap-2 flex-wrap mb-1">
                                        <span class="text-xs font-bold text-up-text">Persetujuan Diperlukan</span>
                                        <x-ui.badge variant="amber" size="xs" label="Menunggu" />
                                    </div>
                                    <p class="text-xs text-up-text-secondary leading-relaxed">
                                        {{ class_basename($appr->entity_type) }} #{{ $appr->entity_id }} diajukan oleh {{ $appr->requestedBy?->name ?? 'Staf' }}.
                                    </p>
                                    <div class="mt-2.5 flex items-center justify-between gap-2 flex-wrap">
                                        <span class="text-xs text-up-text-muted font-mono tabular-nums">
                                            {{ $appr->created_at ? $appr->created_at->diffForHumans() : 'Baru saja' }}
                                        </span>
                                        <x-ui.button href="/app/approvals" variant="warning" size="xs">
                                            Review &amp; Setujui
                                        </x-ui.button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif

                {{-- In-App Notifications --}}
                @forelse($notifications as $notif)
                    @php
                        $isUnprocessed = is_null($notif->read_at);
                        $level = $notif->payload['level'] ?? $notif->payload['type'] ?? 'info';
                        $cat = $notif->kategori ?? 'sistem';
                        $txId = $notif->payload['transaksi_id'] ?? null;
                        $tx = $txId && isset($transaksiMap) ? ($transaksiMap[$txId] ?? null) : null;
                    @endphp
                    <div class="p-3.5 rounded-2xl border transition-[background-color,border-color] duration-150 {{ $isUnprocessed ? 'bg-up-bg-elevated border-up-primary/30' : 'bg-up-bg-surface border-up-border-subtle opacity-80' }}">
                        <div class="flex items-start gap-3">
                            <div class="p-2 rounded-xl shrink-0 mt-0.5 {{ $isUnprocessed ? 'bg-up-primary/12 text-up-primary' : 'bg-up-bg-elevated text-up-text-muted' }}">
                                @if($level === 'error' || str_contains(strtolower($notif->judul ?? ''), 'gagal') || str_contains(strtolower($notif->judul ?? ''), 'peringatan'))
                                    <svg class="w-4 h-4 text-up-red" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                @elseif($level === 'success' || str_contains(strtolower($notif->judul ?? ''), 'berhasil') || str_contains(strtolower($notif->judul ?? ''), 'selesai'))
                                    <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                @elseif($cat === 'stok')
                                    <svg class="w-4 h-4 text-up-primary" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                                @elseif($cat === 'servis')
                                    <svg class="w-4 h-4 text-up-primary" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/></svg>
                                @else
                                    <svg class="w-4 h-4 text-up-primary" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                @endif
                            </div>

                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-1.5 flex-wrap mb-1">
                                    <span class="text-xs font-bold text-up-text truncate max-w-[180px] sm:max-w-[220px]">
                                        {{ $notif->judul ?? 'Notifikasi Sistem' }}
                                    </span>

                                    <x-ui.badge variant="neutral" :dot="false" size="xs" :label="strtoupper($cat)" />

                                    @if($tx)
                                        <x-ui.badge
                                            :variant="in_array($tx->status, ['lunas', 'selesai']) ? 'mint' : ($tx->status === 'menunggu_pembayaran' ? 'amber' : 'primary')"
                                            :dot="false"
                                            size="xs"
                                            :label="strtoupper(str_replace('_', ' ', $tx->status))"
                                        />
                                    @endif

                                    @if($isUnprocessed)
                                        <x-ui.badge variant="danger" size="xs" label="Belum Diproses" />
                                    @else
                                        <span class="text-xs font-medium text-up-text-muted">Selesai</span>
                                    @endif
                                </div>

                                <p class="text-xs text-up-text-secondary leading-relaxed">
                                    {{ $notif->konten }}
                                </p>

                                <div class="mt-2.5 flex items-center justify-between gap-2 flex-wrap">
                                    <span class="text-xs text-up-text-muted font-mono tabular-nums">
                                        {{ $notif->created_at ? $notif->created_at->diffForHumans() : 'Baru saja' }}
                                    </span>

                                    <div class="flex items-center gap-1.5">
                                        @if($notif->action_url)
                                            <x-ui.button variant="primary" size="xs" wire:click="bukaAksi({{ $notif->id }})">
                                                Buka / Proses
                                            </x-ui.button>
                                        @endif

                                        @if($isUnprocessed)
                                            <x-ui.button
                                                variant="secondary"
                                                size="xs"
                                                wire:click="markAsRead({{ $notif->id }})"
                                                title="Tandai Selesai / Diproses"
                                            >
                                                Selesai
                                            </x-ui.button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    @if($pendingApprovals->isEmpty())
                        <div class="py-8 px-4">
                            <x-ui.empty-state
                                size="sm"
                                icon="check"
                                title="Semua Notifikasi Bersih"
                                description="Tidak ada notifikasi atau approval yang tertunda."
                            />
                        </div>
                    @endif
                @endforelse
            @endif
        </div>

        {{-- Footer --}}
        <div class="px-4 py-3 border-t border-up-border-subtle bg-up-bg-elevated/50 flex items-center justify-between text-xs text-up-text-secondary shrink-0">
            <span class="inline-flex items-center gap-1.5 font-medium">
                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                <span>Sinkron aktif</span>
            </span>
            <button
                type="button"
                wire:click="setFilter('{{ $filter === 'pengaturan' ? 'belum_proses' : 'pengaturan' }}')"
                class="hover:text-up-primary transition-colors duration-150 font-semibold inline-flex items-center gap-1 cursor-pointer min-h-[36px]"
            >
                <span>{{ $filter === 'pengaturan' ? 'Lihat Notifikasi' : 'Atur Preferensi Event' }}</span>
                <span aria-hidden="true">&rarr;</span>
            </button>
        </div>
    </div>
</div>
