@props(['badges' => []])

@if(!empty($badges))
    <div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-1']) }}>
        @foreach($badges as $badge)
            @php
                $tone = $badge['tone'] ?? 'slate';
                $classes = match($tone) {
                    'mint' => 'bg-up-mint/12 text-up-mint border-up-mint/25 dark:bg-up-mint/10',
                    'emerald' => 'bg-emerald-500/12 text-emerald-600 border-emerald-500/25 dark:text-emerald-300',
                    'sky' => 'bg-sky-500/12 text-sky-600 border-sky-500/25 dark:text-sky-300',
                    'amber' => 'bg-up-amber/15 text-amber-600 border-up-amber/30 dark:text-amber-300',
                    'red' => 'bg-up-red/12 text-up-red border-up-red/25',
                    'violet' => 'bg-violet-500/12 text-violet-600 border-violet-500/25 dark:text-violet-300',
                    default => 'bg-ink-500/10 text-ink-600 border-ink-500/20 dark:text-ink-300',
                };
            @endphp
            <span class="inline-flex items-center max-w-full px-1.5 py-0.5 rounded-md border text-[9px] sm:text-[10px] font-semibold leading-tight tabular-nums {{ $classes }}"
                  title="{{ $badge['label'] }}">
                <span class="truncate">{{ $badge['label'] }}</span>
            </span>
        @endforeach
    </div>
@endif
