@props([
    'headers' => [],
    'empty' => false,
    'emptyMessage' => 'Tidak ada data ditemukan.',
    'emptyIcon' => null,
    'stickyHeader' => true,
    'target' => null,
])

@php
    $mobileSlot = isset($mobile) ? $mobile : (isset($mobileCards) ? $mobileCards : null);
    $hasMobileCards = $mobileSlot !== null && $mobileSlot->isNotEmpty();
    $isEmpty = is_bool($empty) ? $empty : (is_numeric($empty) ? ((int) $empty === 0) : empty($empty));
@endphp

<div {{ $attributes->merge([
    'class' => 'ui-v2 bg-up-bg-surface border border-up-border rounded-2xl shadow-xs overflow-hidden relative',
]) }}>
    @if(isset($header) && $header->isNotEmpty())
        <div class="px-4 sm:px-5 py-3.5 border-b border-up-border-subtle">
            {{ $header }}
        </div>
    @endif

    @if(isset($toolbar) && $toolbar->isNotEmpty())
        <div class="px-4 sm:px-5 py-3 border-b border-up-border-subtle bg-up-bg-elevated/40 flex flex-wrap items-center justify-between gap-2.5">
            {{ $toolbar }}
        </div>
    @endif

    @if($target)
        <div wire:loading.delay wire:target="{{ $target }}" class="px-4 py-2 border-b border-up-border-subtle bg-up-bg-elevated text-xs text-up-text-secondary">
            Memuat data terbaru...
        </div>
    @endif

    @if($isEmpty)
        @if(isset($emptySlot) && $emptySlot->isNotEmpty())
            {{ $emptySlot }}
        @else
            <x-ui.empty-state :title="$emptyMessage" :icon="$emptyIcon" />
        @endif
    @else
        @if($hasMobileCards)
            <div class="md:hidden divide-y divide-up-border-subtle">
                {{ $mobileSlot }}
            </div>
        @endif

        <div class="{{ $hasMobileCards ? 'hidden md:block' : '' }} overflow-x-auto overscroll-x-contain">
            <table class="min-w-full divide-y divide-up-border-subtle text-left border-collapse">
                @if(isset($thead) && $thead->isNotEmpty())
                    <thead class="bg-up-bg-elevated {{ $stickyHeader ? 'sticky top-0 z-10' : '' }} border-b border-up-border-subtle">
                        {{ $thead }}
                    </thead>
                @elseif(!empty($headers))
                    <thead class="bg-up-bg-elevated {{ $stickyHeader ? 'sticky top-0 z-10' : '' }} border-b border-up-border-subtle">
                        <tr>
                            @foreach($headers as $col)
                                @php
                                    $label = is_array($col) ? ($col['label'] ?? '') : $col;
                                    $align = is_array($col) ? ($col['align'] ?? 'left') : 'left';
                                    $colClass = is_array($col) ? ($col['class'] ?? '') : '';
                                    $alignClass = match ($align) {
                                        'right' => 'text-right',
                                        'center' => 'text-center',
                                        default => 'text-left',
                                    };
                                @endphp
                                <th scope="col" class="px-4 py-3 text-xs font-semibold uppercase tracking-wider text-up-text-secondary whitespace-nowrap {{ $alignClass }} {{ $colClass }}">
                                    {{ $label }}
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                @endif

                <tbody class="divide-y divide-up-border-subtle text-sm text-up-text bg-up-bg-surface">
                    {{ $slot }}
                </tbody>
            </table>
        </div>
    @endif

    @if(isset($pagination) && $pagination->isNotEmpty())
        <div class="px-4 sm:px-5 py-3 border-t border-up-border-subtle bg-up-bg-elevated/40">
            {{ $pagination }}
        </div>
    @endif
</div>
