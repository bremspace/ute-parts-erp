@props([
    'model',
    'options' => [],
    'placeholder' => 'Cari & pilih...',
])

<div
    x-data="{
        open: false,
        search: '',
        options: @js($options),
        selected: $wire.entangle('{{ $model }}'),
        get filteredOptions() {
            if (!this.search.trim()) return this.options.slice(0, 50);
            const q = this.search.toLowerCase();
            return this.options.filter(o => o.label.toLowerCase().includes(q)).slice(0, 50);
        },
        get selectedLabels() {
            if (!Array.isArray(this.selected)) return [];
            return this.options.filter(o => this.selected.map(Number).includes(Number(o.id)));
        },
        toggle(id) {
            id = Number(id);
            if (!Array.isArray(this.selected)) this.selected = [];
            const idx = this.selected.map(Number).indexOf(id);
            if (idx > -1) {
                this.selected.splice(idx, 1);
            } else {
                this.selected.push(id);
            }
        },
        remove(id) {
            id = Number(id);
            if (!Array.isArray(this.selected)) return;
            const idx = this.selected.map(Number).indexOf(id);
            if (idx > -1) this.selected.splice(idx, 1);
        },
        isSelected(id) {
            if (!Array.isArray(this.selected)) return false;
            return this.selected.map(Number).includes(Number(id));
        }
    }"
    class="relative w-full"
    @click.outside="open = false"
>
    <!-- Container displaying badges + input -->
    <div
        class="ui-v2 min-h-[44px] sm:min-h-[40px] px-3 py-1.5 rounded-xl bg-up-bg-input text-sm sm:text-xs flex flex-wrap items-center gap-1.5 cursor-pointer border border-up-border hover:border-up-border-strong transition-colors"
        @click="open = true; $nextTick(() => $refs.searchInput?.focus())"
    >
        <template x-for="item in selectedLabels" :key="item.id">
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-up-primary/12 text-up-primary border border-up-primary/25 text-xs font-medium">
                <span x-text="item.label"></span>
                <button
                    type="button"
                    @click.stop="remove(item.id)"
                    aria-label="Hapus pilihan"
                    class="w-5 h-5 rounded-md inline-flex items-center justify-center text-up-primary/80 hover:text-up-primary hover:bg-up-primary/15 ml-0.5 cursor-pointer"
                >
                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </span>
        </template>

        <span x-show="selectedLabels.length === 0 && !open" class="text-up-text-muted py-1" x-text="'{{ $placeholder }}'"></span>

        <input
            x-ref="searchInput"
            x-show="open"
            type="text"
            x-model="search"
            placeholder="{{ $placeholder }}"
            class="ui-input-native flex-1 min-w-[120px] bg-transparent outline-none text-up-text text-base sm:text-sm py-1"
            @keydown.escape="open = false"
        />

        <div class="ml-auto text-up-text-muted pl-1 shrink-0">
            <svg class="w-4 h-4 transition-transform duration-150" :class="{ 'rotate-180': open }" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </div>
    </div>

    <!-- Dropdown Panel -->
    <div
        x-show="open"
        x-transition:enter="transition-[opacity,transform] ease-[cubic-bezier(0.32,0.72,0,1)] duration-150"
        x-transition:enter-start="opacity-0 scale-95"
        x-transition:enter-end="opacity-100 scale-100"
        x-transition:leave="transition-[opacity,transform] ease-[cubic-bezier(0.23,1,0.32,1)] duration-100"
        x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave-end="opacity-0 scale-95"
        class="ui-v2 absolute z-50 left-0 right-0 mt-1 origin-top max-h-60 overflow-y-auto overscroll-contain rounded-xl bg-up-bg-surface border border-up-border shadow-xl p-1.5 space-y-0.5"
        style="display: none;"
    >
        <template x-for="opt in filteredOptions" :key="opt.id">
            <div
                @click="toggle(opt.id)"
                class="min-h-[40px] sm:min-h-[34px] px-2.5 py-1.5 rounded-lg flex items-center justify-between text-sm sm:text-xs cursor-pointer hover:bg-up-bg-hover transition-colors"
                :class="isSelected(opt.id) ? 'bg-up-primary/12 text-up-primary font-semibold' : 'text-up-text'"
            >
                <span x-text="opt.label"></span>
                <svg x-show="isSelected(opt.id)" class="w-4 h-4 text-up-mint shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </div>
        </template>
        <div x-show="filteredOptions.length === 0" class="py-3 text-center text-xs text-up-text-muted">
            Tidak ditemukan item yang cocok
        </div>
    </div>
</div>
