{{-- 7. Drawer Kustomisasi Layout & Urutan Widget Dashboard --}}
@teleport('body')
<div x-show="showCustomizer"
     style="display: none;"
     role="dialog"
     aria-modal="true"
     aria-labelledby="drawer-title-customizer"
     class="ui-v2 fixed inset-0 z-50 flex justify-end overflow-hidden"
     @keydown.escape.window="if (showCustomizer) showCustomizer = false">

    {{-- Solid backdrop without blur --}}
    <div x-show="showCustomizer"
         x-transition:enter="transition-opacity duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="showCustomizer = false"
         class="fixed inset-0 bg-slate-950/60"
         aria-hidden="true"></div>

    {{-- Right Slide-over Panel --}}
    <div x-show="showCustomizer"
         @click.stop
         x-transition:enter="transition-transform duration-200"
         x-transition:enter-start="translate-x-full"
         x-transition:enter-end="translate-x-0"
         x-transition:leave="transition-transform duration-150"
         x-transition:leave-start="translate-x-0"
         x-transition:leave-end="translate-x-full"
         class="relative w-full sm:max-w-lg h-[100dvh] bg-up-bg-surface border-l border-up-border shadow-2xl flex flex-col pb-[env(safe-area-inset-bottom)]">

        <div class="flex items-start justify-between gap-3 px-4 sm:px-6 py-4 border-b border-up-border-subtle shrink-0">
            <div class="min-w-0">
                <h2 id="drawer-title-customizer" class="text-base sm:text-lg font-semibold text-up-text leading-snug">
                    Atur Susunan Widget Dashboard
                </h2>
                <p class="text-xs sm:text-sm text-up-text-secondary mt-0.5 leading-relaxed">
                    Ubah urutan (geser atau tombol panah) maupun tampil/sembunyi widget.
                </p>
            </div>
            <button type="button"
                    @click="showCustomizer = false"
                    aria-label="Tutup panel"
                    class="shrink-0 w-11 h-11 min-h-[44px] min-w-[44px] sm:w-9 sm:h-9 sm:min-h-[36px] sm:min-w-[36px] -mr-2 -mt-1 rounded-xl flex items-center justify-center text-up-text-muted hover:text-up-text hover:bg-up-bg-hover transition-colors cursor-pointer">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="flex-1 overflow-y-auto overscroll-contain p-4 sm:p-6">
            <div class="space-y-2.5">
                <template x-for="(wKey, index) in widgetOrder" :key="wKey">
                    <div class="p-3 sm:p-3.5 rounded-xl border transition-[border-color,opacity,background-color] duration-150 flex items-center justify-between gap-2.5 select-none"
                         :class="{
                             'bg-up-bg-muted/60 border-up-border hover:border-up-border-strong': layoutConfig[wKey]?.visible,
                             'bg-up-bg-muted/25 border-up-border-subtle opacity-60': !layoutConfig[wKey]?.visible,
                             'border-up-primary ring-1 ring-up-primary': overKey === wKey
                         }"
                         draggable="true"
                         @dragstart="onDragStart(wKey)"
                         @dragover.prevent="overKey = wKey"
                         @dragleave="if (overKey === wKey) overKey = null"
                         @drop.prevent="onDrop(wKey)">

                        <div class="flex items-center gap-2.5 min-w-0 flex-1">
                            <div class="hidden sm:flex cursor-grab active:cursor-grabbing text-up-text-muted hover:text-up-text p-1 shrink-0" aria-hidden="true">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 8h16M4 16h16"/>
                                </svg>
                            </div>

                            <div class="min-w-0 flex-1">
                                <p class="text-xs sm:text-sm font-semibold text-up-text truncate" x-text="layoutConfig[wKey]?.label || wKey"></p>
                                <span class="text-xs text-up-text-muted font-mono" x-text="'Urutan #' + (index + 1)"></span>
                            </div>
                        </div>

                        <div class="flex items-center gap-1.5 shrink-0">
                            <button type="button" @click="moveUp(index)" :disabled="index === 0"
                                class="p-2 rounded-lg bg-up-bg-surface border border-up-border hover:bg-up-bg-hover text-up-text-secondary hover:text-up-text disabled:opacity-30 disabled:cursor-not-allowed transition-colors min-h-[40px] min-w-[40px] sm:min-h-[36px] sm:min-w-[36px] flex items-center justify-center cursor-pointer"
                                title="Pindah ke Atas"
                                aria-label="Pindah widget ke atas">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7"/>
                                </svg>
                            </button>

                            <button type="button" @click="moveDown(index)" :disabled="index === widgetOrder.length - 1"
                                class="p-2 rounded-lg bg-up-bg-surface border border-up-border hover:bg-up-bg-hover text-up-text-secondary hover:text-up-text disabled:opacity-30 disabled:cursor-not-allowed transition-colors min-h-[40px] min-w-[40px] sm:min-h-[36px] sm:min-w-[36px] flex items-center justify-center cursor-pointer"
                                title="Pindah ke Bawah"
                                aria-label="Pindah widget ke bawah">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>

                            <button type="button" @click="toggleVisibility(wKey)"
                                class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors min-h-[40px] sm:min-h-[36px] flex items-center justify-center cursor-pointer border"
                                :class="layoutConfig[wKey]?.visible
                                    ? 'bg-emerald-500/12 border-emerald-500/25 text-emerald-700 dark:text-emerald-400 hover:bg-emerald-500/20'
                                    : 'bg-up-bg-surface border-up-border text-up-text-muted hover:text-up-text'">
                                <span x-text="layoutConfig[wKey]?.visible ? 'Tampil' : 'Sembunyi'"></span>
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <div class="px-4 sm:px-6 py-3.5 bg-up-bg-elevated/60 border-t border-up-border-subtle flex items-center justify-between gap-3 shrink-0">
            <button type="button" @click="resetLayout()"
                class="px-3.5 py-2 rounded-xl bg-up-bg-surface border border-up-border hover:bg-up-bg-hover text-up-text-secondary hover:text-up-text text-xs font-semibold transition-colors min-h-[40px] flex items-center cursor-pointer">
                Reset Default
            </button>
            <button type="button" @click="showCustomizer = false"
                class="px-4 py-2 rounded-xl bg-up-primary hover:opacity-90 text-white text-xs font-semibold shadow-xs transition-opacity min-h-[40px] flex items-center cursor-pointer">
                Simpan &amp; Tutup
            </button>
        </div>
    </div>
</div>
@endteleport
