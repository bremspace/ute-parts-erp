<div class="ui-v2 p-4 sm:p-6 space-y-5">
    {{-- Header --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 dark:text-white">Approval Inbox</h1>
            <p class="text-slate-600 dark:text-slate-400 text-xs sm:text-sm mt-0.5">Permintaan persetujuan yang perlu diproses</p>
        </div>
        <div class="text-xs sm:text-sm text-slate-600 dark:text-slate-400">
            Total: <span class="font-semibold tabular-nums font-mono text-slate-900 dark:text-white">{{ $requests->total() }}</span> permintaan
        </div>
    </div>

    {{-- Pencarian --}}
    <div class="relative">
        <input
            wire:model.live.debounce.300ms="search"
            type="search"
            placeholder="Cari entity, jumlah, nomor PO..."
            class="w-full px-4 py-2.5 pl-10 border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-900 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 text-base sm:text-sm min-h-[44px]"
        >
        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
            <svg class="h-5 w-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
            </svg>
        </div>
    </div>

    @if($requests->isEmpty())
        <x-ui.card class="py-8">
            <x-ui.empty-state
                size="sm"
                icon="check"
                title="Tidak Ada Permintaan Approval"
                description="Semua permohonan persetujuan telah selesai diproses."
            />
        </x-ui.card>
    @else
        <x-ui.data-table :headers="['Entity', 'Jumlah', 'Diajukan Oleh', 'Waktu', 'Status', 'Aksi']">
            @foreach($requests as $request)
                @php
                    $statusVariant = match ($request->status) {
                        'disetujui', 'approved' => 'success',
                        'ditolak', 'rejected' => 'danger',
                        default => 'warning',
                    };
                    $statusLabel = match ($request->status) {
                        'pending' => 'Menunggu',
                        'disetujui', 'approved' => 'Disetujui',
                        'ditolak', 'rejected' => 'Ditolak',
                        default => ucfirst((string) $request->status),
                    };
                @endphp
                <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/40 transition-colors">
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="flex items-center">
                            <div class="shrink-0 h-10 w-10">
                                <div class="h-10 w-10 rounded-full bg-indigo-500/15 border border-indigo-500/30 flex items-center justify-center">
                                    <span class="text-indigo-600 dark:text-indigo-400 font-semibold uppercase">
                                        {{ substr((string) $request->entity_type, 0, 1) }}
                                    </span>
                                </div>
                            </div>
                            <div class="ml-4">
                                <div class="text-sm font-medium text-slate-900 dark:text-white">
                                    @if($request->entity_type === 'member')
                                        Member: {{ $request->payload_json['nama'] ?? ('#' . $request->entity_id) }}
                                    @elseif($request->entity_type === 'reset_password_pelanggan')
                                        Reset Password: {{ $request->payload_json['nama'] ?? ('Pelanggan #' . $request->entity_id) }}
                                    @else
                                        {{ $request->entity_type }} #{{ $request->entity_id }}
                                    @endif
                                </div>
                                <div class="text-xs text-slate-500 dark:text-slate-400">
                                    @if($request->entity_type === 'member')
                                        HP: {{ $request->payload_json['telepon'] ?? '-' }} · Rule: {{ $request->rule?->approver_role }} (Lv{{ $request->rule?->level }})
                                    @elseif($request->entity_type === 'reset_password_pelanggan')
                                        HP: {{ $request->payload_json['telepon'] ?? '-' }} · CS/Staf: {{ $request->requestedBy?->name ?? '-' }}
                                    @else
                                        Rule: {{ $request->rule?->approver_role }} (Lv{{ $request->rule?->level }})
                                    @endif
                                </div>
                            </div>
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm font-mono tabular-nums font-semibold text-slate-900 dark:text-white">
                            Rp {{ number_format($request->payload_json['amount'] ?? 0, 0, ',', '.') }}
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-sm text-slate-900 dark:text-white">
                            {{ $request->requestedBy->name ?? '-' }}
                        </div>
                        <div class="text-xs text-slate-500 dark:text-slate-400">
                            {{ $request->requestedBy->email ?? '-' }}
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <div class="text-xs font-mono text-slate-600 dark:text-slate-300">
                            {{ $request->created_at?->format('d/m/Y H:i') ?? '-' }}
                        </div>
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap">
                        <x-ui.badge :variant="$statusVariant">
                            {{ $statusLabel }}
                        </x-ui.badge>
                        @if($request->catatan)
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 max-w-[200px] truncate" title="{{ $request->catatan }}">
                                Catatan: {{ $request->catatan }}
                            </p>
                        @endif
                    </td>
                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                        @if($request->status === 'pending')
                            <div class="flex items-center gap-2">
                                @if($request->entity_type === 'member')
                                    <x-ui.button
                                        wire:click="openApproveMemberModal({{ $request->id }})"
                                        variant="success"
                                        size="sm"
                                        :disabled="$processing"
                                    >
                                        Setujui &amp; Kategori
                                    </x-ui.button>
                                @elseif($request->entity_type === 'reset_password_pelanggan')
                                    <x-ui.button
                                        wire:click="openApproveResetPasswordModal({{ $request->id }})"
                                        variant="primary"
                                        size="sm"
                                        :disabled="$processing"
                                    >
                                        Setujui Reset
                                    </x-ui.button>
                                @elseif($request->entity_type === 'grn')
                                    <x-ui.button
                                        wire:click="openApproveGrnModal({{ $request->id }})"
                                        variant="success"
                                        size="sm"
                                        :disabled="$processing"
                                    >
                                        Setujui GRN
                                    </x-ui.button>
                                @else
                                    <x-ui.button
                                        wire:click="approveRequest({{ $request->id }})"
                                        variant="success"
                                        size="sm"
                                        :disabled="$processing"
                                    >
                                        Setujui
                                    </x-ui.button>
                                @endif
                                <x-ui.button
                                    wire:click="openRejectModal({{ $request->id }})"
                                    variant="danger"
                                    size="sm"
                                    :disabled="$processing"
                                >
                                    Tolak
                                </x-ui.button>
                            </div>
                        @else
                            <div class="text-xs text-slate-500 dark:text-slate-400">
                                <span>{{ $request->actioned_at?->format('d/m/Y H:i') ?? '-' }}</span>
                                @if($request->actionedBy)
                                    <span class="block text-xs text-slate-400">oleh {{ $request->actionedBy->name }}</span>
                                @endif
                            </div>
                        @endif
                    </td>
                </tr>
            @endforeach

            {{-- Mobile Approval Cards (48px Setujui/Tolak touch targets) --}}
            <x-slot:mobileCards>
                @foreach($requests as $request)
                    @php
                        $statusVariant = match ($request->status) {
                            'disetujui', 'approved' => 'success',
                            'ditolak', 'rejected' => 'danger',
                            default => 'warning',
                        };
                        $statusLabel = match ($request->status) {
                            'pending' => 'Menunggu',
                            'disetujui', 'approved' => 'Disetujui',
                            'ditolak', 'rejected' => 'Ditolak',
                            default => ucfirst((string) $request->status),
                        };
                        $cabangLabel = ($request->relationLoaded('cabang') ? $request->cabang?->nama : null)
                            ?? ($request->payload_json['cabang_nama'] ?? session('cabang_nama'));
                    @endphp
                    <div class="p-4 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white truncate">
                                    @if($request->entity_type === 'member')
                                        Member: {{ $request->payload_json['nama'] ?? ('#' . $request->entity_id) }}
                                    @elseif($request->entity_type === 'reset_password_pelanggan')
                                        Reset Password: {{ $request->payload_json['nama'] ?? ('Pelanggan #' . $request->entity_id) }}
                                    @else
                                        {{ $request->entity_type }} #{{ $request->entity_id }}
                                    @endif
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                    Rule: {{ $request->rule?->approver_role }} (Lv{{ $request->rule?->level }})
                                    @if($cabangLabel) · {{ $cabangLabel }} @endif
                                </p>
                            </div>
                            <x-ui.badge :variant="$statusVariant" class="shrink-0">
                                {{ $statusLabel }}
                            </x-ui.badge>
                        </div>

                        <div class="grid grid-cols-2 gap-2 text-xs pt-2.5 border-t border-slate-200 dark:border-slate-800">
                            <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                                <span class="text-slate-500 dark:text-slate-400 text-xs uppercase font-semibold block">Nominal</span>
                                <span class="font-bold text-slate-900 dark:text-white tabular-nums font-mono text-sm">
                                    Rp {{ number_format($request->payload_json['amount'] ?? 0, 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                                <span class="text-slate-500 dark:text-slate-400 text-xs uppercase font-semibold block">Pengaju</span>
                                <span class="font-semibold text-slate-900 dark:text-white truncate block">{{ $request->requestedBy->name ?? '-' }}</span>
                                <span class="text-xs text-slate-500 dark:text-slate-400 font-mono">{{ $request->created_at?->format('d/m H:i') ?? '-' }}</span>
                            </div>
                        </div>

                        @if($request->catatan)
                            <p class="text-xs text-slate-600 dark:text-slate-300 bg-slate-50 dark:bg-slate-800/50 rounded-lg px-3 py-2 border border-slate-200 dark:border-slate-700">
                                Catatan: {{ $request->catatan }}
                            </p>
                        @endif

                        @if($request->status === 'pending')
                            <div class="grid grid-cols-2 gap-2 pt-1">
                                @if($request->entity_type === 'member')
                                    <x-ui.button
                                        wire:click="openApproveMemberModal({{ $request->id }})"
                                        variant="success"
                                        class="min-h-[48px] w-full"
                                        :disabled="$processing"
                                    >
                                        Setujui &amp; Kategori
                                    </x-ui.button>
                                @elseif($request->entity_type === 'reset_password_pelanggan')
                                    <x-ui.button
                                        wire:click="openApproveResetPasswordModal({{ $request->id }})"
                                        variant="primary"
                                        class="min-h-[48px] w-full"
                                        :disabled="$processing"
                                    >
                                        Setujui Reset
                                    </x-ui.button>
                                @elseif($request->entity_type === 'grn')
                                    <x-ui.button
                                        wire:click="openApproveGrnModal({{ $request->id }})"
                                        variant="success"
                                        class="min-h-[48px] w-full"
                                        :disabled="$processing"
                                    >
                                        Setujui GRN
                                    </x-ui.button>
                                @else
                                    <x-ui.button
                                        wire:click="approveRequest({{ $request->id }})"
                                        variant="success"
                                        class="min-h-[48px] w-full"
                                        :disabled="$processing"
                                    >
                                        Setujui
                                    </x-ui.button>
                                @endif
                                <x-ui.button
                                    wire:click="openRejectModal({{ $request->id }})"
                                    variant="danger"
                                    class="min-h-[48px] w-full"
                                    :disabled="$processing"
                                >
                                    Tolak
                                </x-ui.button>
                            </div>
                        @else
                            <div class="text-xs text-slate-500 dark:text-slate-400 pt-1">
                                Diproses {{ $request->actioned_at?->format('d/m/Y H:i') ?? '-' }}
                                @if($request->actionedBy) oleh {{ $request->actionedBy->name }} @endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </x-slot:mobileCards>

            <x-slot:pagination>{{ $requests->links() }}</x-slot:pagination>
        </x-ui.data-table>
    @endif

    {{-- Reject Modal --}}
    @if($showRejectModal)
        @teleport('body')
            <div
                class="fixed inset-0 bg-slate-950/60 overflow-y-auto h-full w-full z-50 flex items-center justify-center p-4"
                role="dialog"
                aria-modal="true"
                aria-label="Konfirmasi Penolakan"
            >
                <x-ui.card title="Konfirmasi Penolakan" class="w-full max-w-md shadow-xl">
                    <x-slot:action>
                        <x-ui.button wire:click="closeRejectModal" variant="ghost" size="sm" class="min-h-11 min-w-11" aria-label="Tutup">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </x-ui.button>
                    </x-slot:action>

                    <div class="space-y-3">
                        <p class="text-xs text-slate-600 dark:text-slate-300">
                            Berikan alasan penolakan (wajib) agar kasir/pemohon mengetahui tindak lanjut yang perlu dilakukan:
                        </p>
                        <textarea
                            wire:model="catatan"
                            class="w-full px-3 py-2.5 border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-900 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-rose-500 text-base sm:text-sm"
                            rows="3"
                            placeholder="Contoh: Tolong hitung ulang uang fisik di laci kasir..."
                        ></textarea>
                        @error('catatan')
                            <p class="text-xs text-rose-600 dark:text-rose-400 font-medium">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-4 mt-4 border-t border-slate-200 dark:border-slate-700">
                        <x-ui.button wire:click="closeRejectModal" variant="ghost" class="min-h-11">
                            Batal
                        </x-ui.button>
                        <x-ui.button wire:click="rejectRequest" variant="danger" class="min-h-11" :disabled="$processing">
                            Tolak Permintaan
                        </x-ui.button>
                    </div>
                </x-ui.card>
            </div>
        @endteleport
    @endif

    {{-- Approve Member Modal --}}
    @if($showApproveMemberModal)
        @teleport('body')
            <div
                class="fixed inset-0 bg-slate-950/60 overflow-y-auto h-full w-full z-50 flex items-center justify-center p-3 sm:p-4"
                role="dialog"
                aria-modal="true"
                aria-label="Persetujuan Pendaftaran Member"
            >
                <x-ui.card
                    title="Persetujuan Pendaftaran Member"
                    subtitle="Tetapkan kategori dan tier untuk menentukan benefit & hak istimewa harga"
                    class="w-full max-w-lg max-h-[90vh] flex flex-col shadow-xl"
                >
                    <x-slot:action>
                        <x-ui.button wire:click="closeApproveMemberModal" variant="ghost" size="sm" class="min-h-11 min-w-11" aria-label="Tutup">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </x-ui.button>
                    </x-slot:action>

                    <div class="overflow-y-auto pr-1 flex-1 space-y-4">
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700">
                            <div class="grid grid-cols-2 gap-2 text-xs">
                                <div>
                                    <span class="text-slate-500 dark:text-slate-400 block text-xs uppercase font-semibold">Nama Lengkap</span>
                                    <span class="font-bold text-slate-900 dark:text-white text-sm">{{ $memberApprovalForm['nama'] }}</span>
                                </div>
                                <div>
                                    <span class="text-slate-500 dark:text-slate-400 block text-xs uppercase font-semibold">No. HP / WhatsApp</span>
                                    <span class="font-bold font-mono text-slate-900 dark:text-white text-sm">{{ $memberApprovalForm['telepon'] }}</span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">
                                Kategori &amp; Hak Istimewa Member *
                            </label>
                            <div class="grid grid-cols-1 gap-2.5">
                                <label class="p-3 rounded-xl border cursor-pointer transition-colors flex items-start gap-3 {{ $memberApprovalForm['tipe_konsumen'] === 'retail' ? 'border-indigo-500 bg-indigo-500/10' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900' }}">
                                    <input type="radio" wire:model.live="memberApprovalForm.tipe_konsumen" value="retail" class="mt-0.5 accent-indigo-600 cursor-pointer" />
                                    <div class="text-xs">
                                        <div class="font-bold text-slate-900 dark:text-white">Member Biasa (Retail / Konsumen)</div>
                                        <div class="text-slate-500 dark:text-slate-400 text-xs mt-0.5 leading-relaxed">
                                            Pelanggan ritel umum. Berhak atas akumulasi belanja 12 bulan, perolehan poin loyalitas, serta diskon belanja sesuai Tier Membership.
                                        </div>
                                    </div>
                                </label>

                                <label class="p-3 rounded-xl border cursor-pointer transition-colors flex items-start gap-3 {{ $memberApprovalForm['tipe_konsumen'] === 'reseller' ? 'border-amber-500 bg-amber-500/10' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900' }}">
                                    <input type="radio" wire:model.live="memberApprovalForm.tipe_konsumen" value="reseller" class="mt-0.5 accent-amber-600 cursor-pointer" />
                                    <div class="text-xs">
                                        <div class="font-bold text-slate-900 dark:text-white flex items-center gap-1.5 flex-wrap">
                                            <span>Mitra Reseller</span>
                                            <x-ui.badge variant="info">HARGA RESELLER</x-ui.badge>
                                        </div>
                                        <div class="text-slate-500 dark:text-slate-400 text-xs mt-0.5 leading-relaxed">
                                            Mitra penjualan toko/bengkel rekanan. Otomatis mendapatkan tarif harga khusus Reseller pada katalog POS, web toko, dan suku cadang servis.
                                        </div>
                                    </div>
                                </label>

                                <label class="p-3 rounded-xl border cursor-pointer transition-colors flex items-start gap-3 {{ $memberApprovalForm['tipe_konsumen'] === 'agen' ? 'border-amber-500 bg-amber-500/10' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900' }}">
                                    <input type="radio" wire:model.live="memberApprovalForm.tipe_konsumen" value="agen" class="mt-0.5 accent-amber-500 cursor-pointer" />
                                    <div class="text-xs">
                                        <div class="font-bold text-slate-900 dark:text-white flex items-center gap-1.5 flex-wrap">
                                            <span>Agen / Mitra B2B</span>
                                            <x-ui.badge variant="warning">HARGA AGEN + DOWNLINE</x-ui.badge>
                                        </div>
                                        <div class="text-slate-500 dark:text-slate-400 text-xs mt-0.5 leading-relaxed">
                                            Tingkat kemitraan B2B tertinggi. Mendapatkan harga khusus Agen, kode agen unik untuk merekrut downline, serta hak komisi penjualan jaringan.
                                        </div>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Tier Membership (Level Diskon &amp; Poin)
                            </label>
                            <select
                                wire:model.live="memberApprovalForm.tier_membership_id"
                                class="w-full px-3 py-2.5 border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-900 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 text-xs font-medium"
                            >
                                <option value="">Tanpa Tier Khusus / Tier Dasar</option>
                                @foreach($tiers as $t)
                                    <option value="{{ $t->id }}">
                                        {{ $t->nama }} (Diskon POS: {{ number_format($t->diskon_persen, 1) }}%, Poin: {{ number_format($t->poin_multiplier, 1) }}x)
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                Diskon tier diterapkan pada kasir POS sesuai strategi loyalitas.
                            </p>
                        </div>

                        @if($memberApprovalForm['tipe_konsumen'] === 'agen')
                            <div class="p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/20 space-y-3">
                                <div class="text-xs font-bold text-amber-600 dark:text-amber-400">
                                    Konfigurasi Keagenan
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                                            Kode Agen Unik (Opsional)
                                        </label>
                                        <input
                                            type="text"
                                            wire:model="memberApprovalForm.kode_agen"
                                            placeholder="Otomatis jika kosong"
                                            class="w-full px-3 py-2 border border-slate-200 dark:border-slate-700 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-white font-mono text-xs uppercase focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                        />
                                        @error('memberApprovalForm.kode_agen') <span class="text-rose-600 dark:text-rose-400 text-xs block mt-0.5">{{ $message }}</span> @enderror
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                                            Kode Referral Upline (Opsional)
                                        </label>
                                        <input
                                            type="text"
                                            wire:model="memberApprovalForm.referral_kode"
                                            placeholder="Misal: AGN-XXXXXX"
                                            class="w-full px-3 py-2 border border-slate-200 dark:border-slate-700 rounded-lg bg-white dark:bg-slate-900 text-slate-900 dark:text-white font-mono text-xs uppercase focus:outline-none focus:ring-2 focus:ring-indigo-500"
                                        />
                                        @error('memberApprovalForm.referral_kode') <span class="text-rose-600 dark:text-rose-400 text-xs block mt-0.5">{{ $message }}</span> @enderror
                                    </div>
                                </div>
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Catatan Persetujuan (Opsional)
                            </label>
                            <textarea
                                wire:model="memberApprovalForm.catatan"
                                rows="2"
                                placeholder="Contoh: Disetujui sebagai agen perwakilan area..."
                                class="w-full px-3 py-2 border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-900 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 text-base sm:text-xs"
                            ></textarea>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-200 dark:border-slate-700 mt-4 shrink-0">
                        <x-ui.button wire:click="closeApproveMemberModal" variant="ghost" class="min-h-11">
                            Batal
                        </x-ui.button>
                        <x-ui.button wire:click="confirmApproveMember" variant="success" class="min-h-11" :disabled="$processing">
                            Setujui &amp; Aktifkan Member
                        </x-ui.button>
                    </div>
                </x-ui.card>
            </div>
        @endteleport
    @endif

    {{-- Approve Reset Password Modal --}}
    @if($showApproveResetPasswordModal)
        @teleport('body')
            <div
                class="fixed inset-0 bg-slate-950/60 overflow-y-auto h-full w-full z-50 flex items-center justify-center p-3 sm:p-4"
                role="dialog"
                aria-modal="true"
                aria-label="Persetujuan Reset Kata Sandi Pelanggan"
            >
                <x-ui.card
                    title="Persetujuan Reset Kata Sandi Pelanggan"
                    subtitle="Permohonan reset password via CS WhatsApp atau Toko"
                    class="w-full max-w-lg max-h-[90vh] flex flex-col shadow-xl"
                >
                    <x-slot:action>
                        <x-ui.button wire:click="closeApproveResetPasswordModal" variant="ghost" size="sm" class="min-h-11 min-w-11" aria-label="Tutup">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </x-ui.button>
                    </x-slot:action>

                    <div class="overflow-y-auto pr-1 flex-1 space-y-4">
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-2">
                            <div class="grid grid-cols-2 gap-2 text-xs">
                                <div>
                                    <span class="text-slate-500 dark:text-slate-400 block text-xs uppercase font-semibold">Nama Konsumen</span>
                                    <span class="font-bold text-slate-900 dark:text-white text-sm">{{ $resetPasswordApprovalForm['nama'] }}</span>
                                </div>
                                <div>
                                    <span class="text-slate-500 dark:text-slate-400 block text-xs uppercase font-semibold">No. HP / WhatsApp</span>
                                    <span class="font-bold font-mono text-slate-900 dark:text-white text-sm">{{ $resetPasswordApprovalForm['telepon'] }}</span>
                                </div>
                            </div>
                            @if(!empty($resetPasswordApprovalForm['username']) && $resetPasswordApprovalForm['username'] !== '-')
                                <div class="pt-2 border-t border-slate-200 dark:border-slate-700 text-xs">
                                    <span class="text-slate-500 dark:text-slate-400 text-xs uppercase font-semibold">Username:</span>
                                    <span class="font-mono font-semibold text-indigo-600 dark:text-indigo-400">&#64;{{ $resetPasswordApprovalForm['username'] }}</span>
                                </div>
                            @endif
                            <div class="pt-2 border-t border-slate-200 dark:border-slate-700 text-xs">
                                <span class="text-slate-500 dark:text-slate-400 block text-xs uppercase font-semibold">Alasan / Catatan Pengajuan</span>
                                <span class="text-slate-700 dark:text-slate-300 font-medium">{{ $resetPasswordApprovalForm['alasan'] }}</span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Kata Sandi Baru untuk Konsumen *
                            </label>
                            <input
                                type="text"
                                wire:model="resetPasswordApprovalForm.new_password"
                                placeholder="Minimal 6 karakter"
                                class="w-full px-3.5 py-2.5 border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-900 text-slate-900 dark:text-white font-mono text-base sm:text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                            />
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                Kata sandi ini akan dienkripsi dan disimpan permanen. Konsumen dapat langsung login menggunakan password ini.
                            </p>
                            @error('resetPasswordApprovalForm.new_password') <span class="text-rose-600 dark:text-rose-400 text-xs block mt-1">{{ $message }}</span> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">
                                Catatan Persetujuan (Opsional)
                            </label>
                            <textarea
                                wire:model="resetPasswordApprovalForm.catatan"
                                rows="2"
                                placeholder="Contoh: Terverifikasi via WhatsApp resmi atau KTP di toko..."
                                class="w-full px-3 py-2 border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-900 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 text-base sm:text-xs"
                            ></textarea>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-200 dark:border-slate-700 mt-4 shrink-0">
                        <x-ui.button wire:click="closeApproveResetPasswordModal" variant="ghost" class="min-h-11">
                            Batal
                        </x-ui.button>
                        <x-ui.button wire:click="approveResetPasswordSubmit" variant="primary" class="min-h-11" :disabled="$processing">
                            Setujui &amp; Perbarui Password
                        </x-ui.button>
                    </div>
                </x-ui.card>
            </div>
        @endteleport
    @endif

    {{-- Approve GRN Modal (PO Tunai & Penerimaan) --}}
    @if($showApproveGrnModal)
        @teleport('body')
            <div
                class="fixed inset-0 bg-slate-950/60 overflow-y-auto h-full w-full z-50 flex items-center justify-center p-3 sm:p-4"
                role="dialog"
                aria-modal="true"
                aria-label="Persetujuan Penerimaan GRN"
            >
                <x-ui.card
                    :title="'Persetujuan Penerimaan GRN: ' . $grnApprovalForm['no_grn']"
                    subtitle="Otorisasi penerimaan fisik & pembayaran kas pengadaan barang"
                    class="w-full max-w-lg max-h-[90vh] flex flex-col shadow-xl"
                >
                    <x-slot:action>
                        <x-ui.button wire:click="closeApproveGrnModal" variant="ghost" size="sm" class="min-h-11 min-w-11" aria-label="Tutup">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </x-ui.button>
                    </x-slot:action>

                    <div class="overflow-y-auto pr-1 flex-1 space-y-4">
                        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200 dark:border-slate-700 space-y-2">
                            <div class="grid grid-cols-2 gap-2 text-xs">
                                <div>
                                    <span class="text-slate-500 dark:text-slate-400 block text-xs uppercase font-semibold">Nomor PO</span>
                                    <span class="font-bold font-mono text-slate-900 dark:text-white text-sm">{{ $grnApprovalForm['no_po'] }}</span>
                                </div>
                                <div>
                                    <span class="text-slate-500 dark:text-slate-400 block text-xs uppercase font-semibold">Supplier</span>
                                    <span class="font-bold text-slate-900 dark:text-white text-sm">{{ $grnApprovalForm['supplier_nama'] }}</span>
                                </div>
                            </div>
                            <div class="pt-2 border-t border-slate-200 dark:border-slate-700 flex items-center justify-between text-xs">
                                <span class="text-slate-500 dark:text-slate-400 text-xs uppercase font-semibold">Total Pembayaran / HPP:</span>
                                <span class="font-mono tabular-nums font-bold text-emerald-600 dark:text-emerald-400 text-base">Rp {{ number_format($grnApprovalForm['amount'], 0, ',', '.') }}</span>
                            </div>
                        </div>

                        @if($grnApprovalForm['is_tunai'])
                            <div>
                                <div class="flex items-center justify-between mb-1.5 gap-2">
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300">
                                        Arahkan Sumber Kas / Bank (Saldo Cukup) *
                                    </label>
                                    <span class="text-xs text-slate-500 dark:text-slate-400 font-mono tabular-nums">Dibutuhkan: Rp {{ number_format($grnApprovalForm['amount'], 0, ',', '.') }}</span>
                                </div>
                                <select wire:model.live="grnApprovalForm.akun_kas_bank" class="w-full px-3 py-2.5 border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-900 text-slate-900 dark:text-white text-base sm:text-xs font-medium min-h-[44px] focus:outline-none focus:ring-2 focus:ring-indigo-500">
                                    @forelse($kasCukupList ?? [] as $ak)
                                        <option value="{{ $ak->kode }}">
                                            [{{ $ak->kode }}] {{ $ak->nama }} ({{ ucfirst($ak->kelompok) }}) — Saldo: Rp {{ number_format($ak->saldo_aktual ?? 0, 0, ',', '.') }}
                                        </option>
                                    @empty
                                        <option value="" disabled selected>
                                            Tidak ada kas/bank dengan saldo cukup
                                        </option>
                                    @endforelse
                                </select>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1.5 leading-relaxed">
                                    Jika diarahkan ke <strong>Kas Laci (110-04)</strong>, uang kasir otomatis tercatat keluar di mutasi kas laci sehingga closing shift kasir tidak selisih dan audit trail tercatat jelas.
                                </p>
                            </div>
                        @endif

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                                Catatan Persetujuan (Opsional)
                            </label>
                            <textarea
                                wire:model="grnApprovalForm.catatan"
                                rows="2"
                                placeholder="Contoh: Disetujui dikeluarkan dari kas laci kasir cabang..."
                                class="w-full px-3 py-2 border border-slate-200 dark:border-slate-700 rounded-xl bg-white dark:bg-slate-900 text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500 text-base sm:text-xs"
                            ></textarea>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-4 mt-4 border-t border-slate-200 dark:border-slate-700 shrink-0">
                        <x-ui.button wire:click="closeApproveGrnModal" variant="ghost" class="min-h-11">
                            Batal
                        </x-ui.button>
                        <x-ui.button wire:click="submitApproveGrn" variant="success" class="min-h-11" :disabled="$processing">
                            Setujui &amp; Eksekusi GRN
                        </x-ui.button>
                    </div>
                </x-ui.card>
            </div>
        @endteleport
    @endif
</div>
