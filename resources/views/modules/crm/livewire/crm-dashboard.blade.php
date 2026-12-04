<div class="ui-v2 space-y-6">
    {{-- Tab Content: Only Active Tab Rendered in DOM --}}
    @if($activeTab === 'pelanggan')
        @include('modules.crm.livewire.partials.tab-pelanggan')
    @elseif($activeTab === 'tier')
        @include('modules.crm.livewire.partials.tab-tier')
    @elseif($activeTab === 'broadcast')
        @include('modules.crm.livewire.partials.tab-broadcast')
    @elseif($activeTab === 'voucher')
        @livewire(\App\Modules\Crm\Livewire\VoucherManager::class)
    @endif

    {{-- Modals: Pelanggan (Detail 360, Tambah, Edit, Reset Password, Aktivasi) --}}
    @include('modules.crm.livewire.partials.modals-pelanggan')

    {{-- Modals: Tier Membership & Broadcast Promo --}}
    @include('modules.crm.livewire.partials.modals-tier-broadcast')

    {{-- [F1-4] Modal riwayat audit trail per pelanggan --}}
    @include('partials.riwayat-modal')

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
                    @this.call('switchTab', last);
                }
            });
        });
    </script>
</div>
