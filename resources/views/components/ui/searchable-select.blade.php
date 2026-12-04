@props([
    'model',
    'options' => [],
    'placeholder' => 'Pilih...',
    'searchPlaceholder' => 'Cari...',
    'clearable' => true,
    'class' => '',
    'defaultCollapsed' => null, // null (auto), true, false
    'sortable' => false, // tampilkan toggle urutkan di dalam dropdown
    'sortMode' => 'urutan', // 'urutan' | 'nama'
    'sortProperty' => '', // nama property Livewire yang di-toggle
    'groupLabel' => 'Kelompok / Brand',
])

@php
    // Normalisasi opsi ke array [{value, label, display_label?, group?, level?, is_parent?, is_child?, ancestors?, children_count?}]
    $normalizedOptions = [];
    $rawOptions = is_iterable($options) ? $options : [];

    $isAssociative = false;
    if (is_array($rawOptions)) {
        $keys = array_keys($rawOptions);
        $isAssociative = array_keys($keys) !== $keys;
    }

    foreach ($rawOptions as $key => $item) {
        if (is_object($item)) {
            $val = $item->value ?? $item->id ?? $key;
            $lbl = $item->label ?? $item->nama ?? (string)$val;
            $dispLbl = $item->display_label ?? $lbl;
            $grp = $item->group ?? null;
            $lvl = $item->level ?? 0;
            $isParent = !empty($item->is_parent);
            $isChild = !empty($item->is_child) || $lvl > 0;

            $normalizedOptions[] = [
                'value' => (string) $val,
                'label' => (string) $lbl,
                'display_label' => (string) $dispLbl,
                'group' => $grp ? (string) $grp : null,
                'level' => (int) $lvl,
                'is_parent' => (bool) $isParent,
                'is_child' => (bool) $isChild,
            ];
        } elseif (is_array($item)) {
            if (isset($item['value']) || isset($item['label']) || isset($item['id']) || isset($item['nama'])) {
                $val = $item['value'] ?? $item['id'] ?? $key;
                $lbl = $item['label'] ?? $item['nama'] ?? (string)$val;
                $dispLbl = $item['display_label'] ?? $lbl;
                $grp = $item['group'] ?? null;
                $lvl = $item['level'] ?? 0;
                $isParent = !empty($item['is_parent']);
                $isChild = !empty($item['is_child']) || $lvl > 0;

                $normalizedOptions[] = [
                    'value' => (string) $val,
                    'label' => (string) $lbl,
                    'display_label' => (string) $dispLbl,
                    'group' => $grp ? (string) $grp : null,
                    'level' => (int) $lvl,
                    'is_parent' => (bool) $isParent,
                    'is_child' => (bool) $isChild,
                ];
            } else {
                $val = $key;
                $lbl = (string) $item;
                $normalizedOptions[] = [
                    'value' => (string) $val,
                    'label' => $lbl,
                    'display_label' => $lbl,
                    'group' => null,
                    'level' => 0,
                    'is_parent' => false,
                    'is_child' => false,
                ];
            }
        } elseif ($isAssociative) {
            $normalizedOptions[] = [
                'value' => (string) $key,
                'label' => (string) $item,
                'display_label' => (string) $item,
                'group' => null,
                'level' => 0,
                'is_parent' => false,
                'is_child' => false,
            ];
        } else {
            $normalizedOptions[] = [
                'value' => (string) $item,
                'label' => (string) $item,
                'display_label' => (string) $item,
                'group' => null,
                'level' => 0,
                'is_parent' => false,
                'is_child' => false,
            ];
        }
    }

    // Pass 2: Analisis hirarki bertingkat (parentStack, ancestors, is_parent auto-detect)
    $optCount = count($normalizedOptions);
    $parentStack = []; // [level => value]

    for ($i = 0; $i < $optCount; $i++) {
        $curLvl = $normalizedOptions[$i]['level'];
        $nextLvl = ($i + 1 < $optCount) ? $normalizedOptions[$i + 1]['level'] : 0;

        if ($nextLvl > $curLvl) {
            $normalizedOptions[$i]['is_parent'] = true;
        }

        // Simpan hanya parent stack di bawah level saat ini
        $parentStack = array_filter($parentStack, fn($l) => $l < $curLvl, ARRAY_FILTER_USE_KEY);
        $ancestors = array_values($parentStack);
        $normalizedOptions[$i]['ancestors'] = $ancestors;
        $normalizedOptions[$i]['parent_value'] = !empty($ancestors) ? end($ancestors) : null;

        if (!empty($normalizedOptions[$i]['is_parent'])) {
            $parentStack[$curLvl] = $normalizedOptions[$i]['value'];
        }
    }

    // Pass 3: Hitung jumlah sub-item (descendant count) untuk setiap parent
    for ($i = 0; $i < $optCount; $i++) {
        $curVal = $normalizedOptions[$i]['value'];
        $curLvl = $normalizedOptions[$i]['level'];
        $cCount = 0;
        if (!empty($normalizedOptions[$i]['is_parent'])) {
            for ($j = $i + 1; $j < $optCount; $j++) {
                if ($normalizedOptions[$j]['level'] <= $curLvl) {
                    break;
                }
                if (in_array($curVal, $normalizedOptions[$j]['ancestors'] ?? [], true)) {
                    $cCount++;
                }
            }
        }
        $normalizedOptions[$i]['children_count'] = $cCount;
    }

    // Deduplikasi JSON opsi besar dalam satu response HTTP agar tidak mengirim 173KB TipeHp berulang kali
    $optHash = null;
    $optIsCachedReuse = false;
    if ($optCount > 25 && ($__req = request())) {
        $optHash = substr(md5(json_encode($normalizedOptions)), 0, 12);
        $__seenHashes = $__req->attributes->get('__prism_sel_hashes', []);
        if (isset($__seenHashes[$optHash])) {
            $optIsCachedReuse = true;
        } else {
            $__seenHashes[$optHash] = true;
            $__req->attributes->set('__prism_sel_hashes', $__seenHashes);
        }
    }
@endphp

<div
    x-data="{
        open: false,
        alignRight: false,
        search: '',
        @if($optIsCachedReuse)
            options: ((window.__pSelOpts && window.__pSelOpts['{{ $optHash }}']) ? [...window.__pSelOpts['{{ $optHash }}']] : []),
        @elseif($optHash)
            options: ((window.__pSelOpts = window.__pSelOpts || {})['{{ $optHash }}'] = @js($normalizedOptions)).slice(),
        @else
            options: @js($normalizedOptions),
        @endif
        originalOptions: [],
        selected: $wire.entangle('{{ $model }}').live,
        clearable: @js($clearable),
        defaultCollapsedProp: @js($defaultCollapsed),
        collapsedParents: {},
        collapsedGroups: {},
        hasHierarchy: false,
        hasGroups: false,
        sortMode: @js($sortable ? $sortMode : ''),
        sortable: @js($sortable),

        init() {
            if (this.sortable) {
                this.originalOptions = [...this.options];
            }
            this.hasHierarchy = this.options.some(o => o.level > 0 || o.is_parent);
            this.hasGroups = this.options.some(o => !!o.group);
            this.initCollapseState();

            // Sync sort mode from server prop
            this.sortMode = @js($sortMode);

            this.$watch('open', value => {
                if (value) {
                    this.search = '';
                    this.ensureSelectionExpanded();
                    this.$nextTick(() => {
                        const rect = this.$el.getBoundingClientRect();
                        const spaceRight = window.innerWidth - rect.left;
                        this.alignRight = (spaceRight < 340);
                        this.$refs.searchInput?.focus();
                        this.scrollToSelected();
                    });
                }
            });
        },

        initCollapseState() {
            const groupNames = [...new Set(this.options.map(o => o.group).filter(Boolean))];
            const cg = {};
            const cp = {};

            if (this.defaultCollapsedProp === true) {
                groupNames.forEach(g => cg[g] = true);
                this.options.filter(o => o.is_parent && o.children_count > 0).forEach(o => cp[o.value] = true);
            } else if (this.defaultCollapsedProp === false) {
                // Semua terbuka
            } else {
                // Default Cerdas: jika group lebih dari 3 (misal Brand HP), mulai collapse agar ringkas
                if (groupNames.length > 3) {
                    groupNames.forEach(g => cg[g] = true);
                }
                // Kategori hirarkis dimulai terbuka agar subkategori langsung terlihat
            }

            this.collapsedGroups = cg;
            this.collapsedParents = cp;
            this.ensureSelectionExpanded();
        },

        toggleSort() {
            if (!this.sortable) return;
            this.sortMode = this.sortMode === 'urutan' ? 'nama' : 'urutan';
            if (this.sortMode === 'nama') {
                // Sort hierarkis: sort root, lalu anak, lalu cucu (masing-masing per kelompok parent)
                // sehingga struktur induk-anak tetap terjaga
                const cmp = (a, b) => {
                    const la = (a.label || a.display_label || '').toString();
                    const lb = (b.label || b.display_label || '').toString();
                    return la.localeCompare(lb, undefined, { numeric: true, sensitivity: 'base' });
                };
                // Kelompokkan berdasarkan ancestors (parent chain)
                const byParent = new Map();
                for (const opt of this.options) {
                    const key = (opt.ancestors && opt.ancestors.length > 0)
                        ? opt.ancestors[opt.ancestors.length - 1]
                        : '__root__';
                    if (!byParent.has(key)) byParent.set(key, []);
                    byParent.get(key).push(opt);
                }
                // Sort setiap kelompok, lalu gabungkan sesuai urutan root
                const sortedRoots = [...byParent.get('__root__') || []].sort(cmp);
                const result = [];
                for (const root of sortedRoots) {
                    result.push(root);
                    // children of this root
                    const children = (byParent.get(root.value) || []).sort(cmp);
                    for (const child of children) {
                        result.push(child);
                        // grandchildren of this child
                        const grandchildren = (byParent.get(child.value) || []).sort(cmp);
                        for (const gc of grandchildren) {
                            result.push(gc);
                        }
                    }
                }
                // Orphans (jika ada) di akhir
                for (const [key, opts] of byParent) {
                    if (key === '__root__') continue;
                    if (!sortedRoots.some(r => r.value === key) && !result.some(r => r.value === key)) {
                        result.push(...opts.sort(cmp));
                    }
                }
                this.options = result;
            } else {
                // Restore original order (urutan)
                this.options = [...this.originalOptions];
            }
            this.initCollapseState();
            // Sync sort mode ke server di background (tanpa menutup dropdown)
            if (this.sortProperty && typeof $wire !== 'undefined') {
                try { $wire.set(this.sortProperty, this.sortMode); } catch (e) { /* ignore */ }
            }
        },

        ensureSelectionExpanded() {
            if (!this.selectedItem) return;
            if (this.selectedItem.group && this.collapsedGroups[this.selectedItem.group]) {
                this.collapsedGroups[this.selectedItem.group] = false;
            }
            if (this.selectedItem.ancestors && this.selectedItem.ancestors.length > 0) {
                for (const a of this.selectedItem.ancestors) {
                    this.collapsedParents[a] = false;
                }
            }
        },

        get selectedItem() {
            if (this.selected === null || this.selected === undefined || this.selected === '') {
                return null;
            }
            return this.options.find(o => String(o.value) === String(this.selected)) || null;
        },

        get displayLabel() {
            if (!this.selectedItem) {
                return '{{ addslashes($placeholder) }}';
            }
            return this.selectedItem.display_label || this.selectedItem.label;
        },

        get filteredOptions() {
            if (!this.search || this.search.trim() === '') {
                return this.options;
            }
            const q = this.search.toLowerCase().trim();
            return this.options.filter(o => {
                const matchLabel = o.label && o.label.toLowerCase().includes(q);
                const matchGroup = o.group && o.group.toLowerCase().includes(q);
                const matchDisplay = o.display_label && o.display_label.toLowerCase().includes(q);
                return matchLabel || matchGroup || matchDisplay;
            });
        },

        get groupedFilteredOptions() {
            if (!this.hasGroups) {
                return [{ group: null, items: this.filteredOptions }];
            }

            const map = new Map();
            for (const opt of this.filteredOptions) {
                const grp = opt.group || '';
                if (!map.has(grp)) {
                    map.set(grp, []);
                }
                map.get(grp).push(opt);
            }

            const result = [];
            map.forEach((items, groupName) => {
                result.push({
                    group: groupName || null,
                    items: items
                });
            });
            return result;
        },

        isGroupCollapsed(groupName) {
            if (!groupName) return false;
            if (this.search && this.search.trim() !== '') return false;
            return Boolean(this.collapsedGroups[groupName]);
        },

        toggleGroup(groupName) {
            if (!groupName) return;
            this.collapsedGroups[groupName] = !this.isGroupCollapsed(groupName);
        },

        isParentCollapsed(parentVal) {
            if (!parentVal) return false;
            if (this.search && this.search.trim() !== '') return false;
            return Boolean(this.collapsedParents[parentVal]);
        },

        toggleParent(parentVal) {
            if (!parentVal) return;
            this.collapsedParents[parentVal] = !this.isParentCollapsed(parentVal);
        },

        isItemVisible(opt) {
            if (this.search && this.search.trim() !== '') return true;
            if (opt.group && this.isGroupCollapsed(opt.group)) return false;
            if (opt.ancestors && opt.ancestors.length > 0) {
                for (const a of opt.ancestors) {
                    if (this.isParentCollapsed(a)) {
                        return false;
                    }
                }
            }
            return true;
        },

        expandAll() {
            this.collapsedGroups = {};
            this.collapsedParents = {};
        },

        collapseAll() {
            const cg = {};
            for (const opt of this.options) {
                if (opt.group) cg[opt.group] = true;
            }
            const cp = {};
            for (const opt of this.options) {
                if (opt.is_parent && opt.children_count > 0) cp[opt.value] = true;
            }
            this.collapsedGroups = cg;
            this.collapsedParents = cp;
            this.ensureSelectionExpanded();
        },

        get summaryText() {
            if (this.hasGroups) {
                const groupCount = new Set(this.options.map(o => o.group).filter(Boolean)).size;
                return groupCount + ' ' + @js($groupLabel);
            }
            if (this.hasHierarchy) {
                const rootCount = this.options.filter(o => o.level === 0).length;
                return rootCount + ' Kategori Utama';
            }
            return '';
        },

        select(val) {
            this.selected = val;
            this.open = false;
        },

        clear() {
            this.selected = '';
            this.open = false;
        },

        scrollToSelected() {
            const activeEl = this.$refs.listContainer?.querySelector('[data-selected=true]');
            if (activeEl) {
                activeEl.scrollIntoView({ block: 'nearest' });
            }
        }
    }"
    class="ui-v2 relative w-full {{ $class }}"
    :class="{ 'z-50': open, 'z-10': !open }"
    @click.outside="open = false"
    @keydown.escape.window="open = false"
>
    <!-- Trigger Button -->
    <button
        type="button"
        @click="open = !open"
        class="w-full min-w-0 max-w-full text-left flex items-center justify-between gap-1.5 px-3 py-2 rounded-xl text-sm sm:text-xs font-medium text-up-text bg-up-bg-input border border-up-border hover:border-up-border-strong transition-[border-color,box-shadow] min-h-[44px] sm:min-h-[40px] cursor-pointer outline-none focus:border-up-primary focus:ring-2 focus:ring-up-primary/20"
        :aria-expanded="open"
    >
        <span
            class="truncate block flex-1"
            :class="selectedItem ? 'text-up-text font-semibold' : 'text-up-text-muted font-normal'"
            x-text="displayLabel"
            :title="displayLabel"
        ></span>

        <div class="flex items-center gap-1 shrink-0 text-ink-400">
            <!-- Clear Button -->
            <template x-if="clearable && selectedItem">
                <span
                    role="button"
                    tabindex="0"
                    @click.stop="clear()"
                    class="p-0.5 rounded hover:text-up-red hover:bg-up-red/10 cursor-pointer transition-colors"
                    title="Kosongkan Pilihan"
                >
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </span>
            </template>

            <!-- Dropdown Caret -->
            <svg
                class="w-3.5 h-3.5 transition-transform duration-150"
                :class="{ 'rotate-180 text-up-primary': open }"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
            >
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </div>
    </button>

    <!-- Dropdown Panel -->
    <div
        x-show="open"
        x-cloak
        x-transition:enter="transition-[opacity,transform] ease-[cubic-bezier(0.32,0.72,0,1)] duration-150"
        x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition-[opacity,transform] ease-[cubic-bezier(0.23,1,0.32,1)] duration-100"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
        class="absolute z-50 mt-1 min-w-full sm:min-w-[280px] w-max max-w-[min(480px,94vw)] rounded-2xl bg-up-bg-surface border border-up-border shadow-2xl p-2 space-y-1.5 font-normal normal-case text-left"
        :class="alignRight ? 'right-0' : 'left-0'"
        style="display: none;"
    >
        <!-- Search Input Header -->
        <div class="relative">
            <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center pointer-events-none text-up-text-muted">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>
            </span>
            <input
                x-ref="searchInput"
                type="text"
                x-model="search"
                placeholder="{{ $searchPlaceholder }}"
                class="ui-input-native w-full min-h-[40px] pl-9 pr-9 py-1.5 rounded-xl text-base sm:text-sm bg-up-bg-input text-up-text border border-up-border focus:border-up-primary outline-none transition-colors"
                @keydown.enter.prevent="if (filteredOptions.length > 0) select(filteredOptions[0].value)"
            />
            <button
                x-show="search.length > 0"
                type="button"
                @click="search = ''; $refs.searchInput.focus()"
                aria-label="Bersihkan pencarian"
                class="absolute inset-y-0 right-0 px-2.5 flex items-center text-up-text-muted hover:text-up-text cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Toolbar: Expand All / Collapse All -->
        <div
            x-show="(hasHierarchy || hasGroups) && (!search || search.trim() === '')"
            class="flex items-center justify-between px-2 py-1.5 text-[11px] text-up-text-secondary bg-up-bg-elevated rounded-lg border border-up-border-subtle select-none"
        >
            <span class="font-medium" x-text="summaryText"></span>
            <div class="flex items-center gap-2 font-semibold">
                @if($sortable)
                    <button
                        type="button"
                        @click="toggleSort()"
                        class="hover:text-up-primary text-up-text transition-colors cursor-pointer px-1.5 py-0.5 rounded hover:bg-up-bg-hover"
                        :title="sortMode === 'urutan' ? 'No. Urut (klik untuk A-Z)' : 'Nama A-Z (klik untuk No. Urut)'"
                    >
                        <span x-text="sortMode === 'urutan' ? '# Urut' : 'A-Z'"></span>
                    </button>
                    <span class="text-up-border-strong">·</span>
                @endif
                <button
                    type="button"
                    @click="expandAll()"
                    class="hover:text-up-primary text-up-text transition-colors cursor-pointer"
                >
                    Buka Semua
                </button>
                <span class="text-up-border-strong">·</span>
                <button
                    type="button"
                    @click="collapseAll()"
                    class="hover:text-up-primary text-up-text transition-colors cursor-pointer"
                >
                    Tutup Semua
                </button>
            </div>
        </div>

        <!-- Options List -->
        <div x-ref="listContainer" class="max-h-64 overflow-y-auto space-y-0.5 overscroll-contain pr-0.5">
            <template x-for="grp in groupedFilteredOptions" :key="grp.group || '__all__'">
                <div>
                    <!-- Group Header (Optgroup / Brand / Gudang) -->
                    <template x-if="grp.group">
                        <div
                            @click="toggleGroup(grp.group)"
                            class="sticky top-0 z-10 px-2.5 py-1.5 text-[11px] font-bold uppercase tracking-wider text-up-text-secondary bg-up-bg-elevated border-y border-up-border-subtle my-1 flex items-center justify-between cursor-pointer hover:bg-up-bg-hover transition-colors rounded-lg select-none"
                            :title="isGroupCollapsed(grp.group) ? 'Klik untuk buka ' + grp.group : 'Klik untuk tutup ' + grp.group"
                        >
                            <div class="flex items-center gap-1.5 min-w-0">
                                <svg
                                    class="w-3.5 h-3.5 transition-transform duration-150 shrink-0"
                                    :class="{ '-rotate-90 text-up-text-muted': isGroupCollapsed(grp.group), 'rotate-0 text-up-primary': !isGroupCollapsed(grp.group) }"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                                </svg>
                                <span class="break-words line-clamp-1" x-text="grp.group"></span>
                            </div>
                            <span class="text-[11px] font-mono text-up-text-muted shrink-0 ml-1.5 px-1.5 py-0.5 rounded-full bg-up-bg-muted" x-text="grp.items.length"></span>
                        </div>
                    </template>

                    <!-- Items in group -->
                    <div x-show="!isGroupCollapsed(grp.group)">
                        <template x-for="opt in grp.items" :key="opt.value">
                            <div
                                x-show="isItemVisible(opt)"
                                @click="select(opt.value)"
                                :data-selected="String(opt.value) === String(selected)"
                                class="min-h-[40px] sm:min-h-[34px] px-2.5 py-1.5 rounded-lg flex items-center justify-between text-sm sm:text-xs cursor-pointer transition-colors group/item"
                                :class="[
                                    String(opt.value) === String(selected)
                                        ? 'bg-up-primary/12 text-up-primary font-semibold'
                                        : (opt.is_parent ? 'font-semibold text-up-text hover:bg-up-bg-hover bg-up-bg-elevated/40' : 'text-up-text-secondary hover:text-up-text hover:bg-up-bg-hover'),
                                    opt.level === 1 ? 'pl-5' : '',
                                    opt.level >= 2 ? 'pl-8' : ''
                                ]"
                            >
                                <div class="flex items-start gap-1.5 flex-1 min-w-0 mr-2 py-0.5">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-1.5">
                                            <span
                                                class="break-words line-clamp-2 leading-tight block"
                                                x-text="opt.label"
                                                :title="opt.display_label || opt.label"
                                            ></span>
                                            <template x-if="opt.is_parent && opt.children_count > 0">
                                                <button
                                                    type="button"
                                                    @click.stop="toggleParent(opt.value)"
                                                    class="p-0.5 rounded hover:bg-up-bg-hover text-up-text-muted hover:text-up-text transition-transform cursor-pointer shrink-0 flex items-center justify-center"
                                                    :title="isParentCollapsed(opt.value) ? 'Buka sub-kategori' : 'Tutup sub-kategori'"
                                                >
                                                    <svg
                                                        class="w-3.5 h-3.5 transition-transform duration-150"
                                                        :class="{ '-rotate-90 text-up-text-muted': isParentCollapsed(opt.value), 'rotate-0 text-up-primary': !isParentCollapsed(opt.value) }"
                                                        fill="none"
                                                        stroke="currentColor"
                                                        viewBox="0 0 24 24"
                                                    >
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                                                    </svg>
                                                </button>
                                            </template>
                                            <template x-if="opt.level === 1">
                                                <span class="text-up-text-muted select-none text-[11px] shrink-0 ml-1">&rsaquo;</span>
                                            </template>
                                            <template x-if="opt.level >= 2">
                                                <span class="text-up-text-muted select-none text-[11px] shrink-0 ml-1">&rsaquo;&rsaquo;</span>
                                            </template>
                                            <span
                                                x-show="opt.children_count > 0"
                                                class="text-[11px] font-mono text-up-text-muted shrink-0 px-1.5 py-0.5 rounded bg-up-bg-muted"
                                                x-text="opt.children_count"
                                                :title="opt.children_count + ' sub-item'"
                                            ></span>
                                        </div>
                                        <template x-if="search && search.trim().length > 0 && opt.display_label && opt.display_label !== opt.label">
                                            <span class="text-[11px] text-up-text-muted block truncate mt-0.5" x-text="opt.display_label"></span>
                                        </template>
                                    </div>
                                </div>
                                <svg x-show="String(opt.value) === String(selected)" class="w-4 h-4 text-up-mint shrink-0 self-center" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                        </template>
                    </div>
                </div>
            </template>

            <!-- Empty Search State -->
            <div x-show="filteredOptions.length === 0" class="py-4 text-center text-xs text-up-text-muted">
                Tidak ada opsi yang cocok
            </div>
        </div>

        <!-- Result count footer -->
        <div class="pt-1.5 border-t border-up-border-subtle text-[11px] text-center text-up-text-muted flex items-center justify-between px-1">
            <span x-text="filteredOptions.length + ' opsi tersedia'"></span>
            <span x-show="search.length > 0" class="text-up-primary font-medium cursor-pointer hover:underline" @click="search = ''">Reset cari</span>
        </div>
    </div>
</div>
