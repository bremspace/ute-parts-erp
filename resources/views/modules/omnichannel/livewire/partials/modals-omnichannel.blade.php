{{-- MODAL: QC TERIMA RETUR MARKETPLACE --}}
@if($showQcModal)
    <x-ui.modal wire:model="showQcModal" title="Inspeksi QC Retur Marketplace" maxWidth="md">
        <div class="space-y-4">
            <x-ui.select wire:model="qcKondisi" label="Hasil Pemeriksaan Fisik" required>
                <option value="rusak">Cacat / Rusak (Masuk Pool Karantina Retur Supplier)</option>
                <option value="bagus">Normal / Layak Jual (Kembali ke Stok Toko)</option>
            </x-ui.select>

            <div>
                <label for="omni-qc-catatan" class="block text-xs sm:text-sm font-medium text-up-text-secondary mb-1.5">
                    Catatan QC / Nomor Seri Unboxing
                </label>
                <textarea
                    id="omni-qc-catatan"
                    wire:model="qcCatatan"
                    rows="3"
                    placeholder="Tuliskan catatan segel, kondisi fisik, dan nomor seri yang tertera pada produk..."
                    class="ui-input-native block w-full px-3.5 py-2.5 text-base sm:text-sm bg-up-bg-input text-up-text placeholder:text-up-text-muted rounded-xl border border-up-border focus:outline-none focus:ring-2 focus:border-up-primary focus:ring-up-primary/20 transition-[border-color,box-shadow] duration-150"
                ></textarea>
            </div>
        </div>

        <x-slot:footer>
            <div class="flex flex-col-reverse sm:flex-row gap-2.5">
                <x-ui.button variant="secondary" class="flex-1" wire:click="tutupQcModal">
                    Batal
                </x-ui.button>
                <x-ui.button variant="primary" class="flex-1" wire:click="konfirmasiTerimaReturChannel" target="konfirmasiTerimaReturChannel">
                    Konfirmasi Terima
                </x-ui.button>
            </div>
        </x-slot:footer>
    </x-ui.modal>
@endif

{{-- MODAL: AJUKAN BANDING / SENGKETA FRAUD --}}
@if($showBandingModal)
    <x-ui.modal wire:model="showBandingModal" title="Ajukan Banding Fraud ke Marketplace" maxWidth="md">
        <div class="space-y-4">
            <div class="p-3.5 rounded-xl bg-red-500/10 border border-red-500/25 text-xs sm:text-sm text-up-text-secondary leading-relaxed">
                Gunakan fitur ini jika pembeli mengirimkan <strong class="text-up-text">bukan barang resmi toko</strong>, segel toko rusak dibongkar, atau paket kosong/unit ditukar.
            </div>

            <div>
                <label for="omni-banding-alasan" class="block text-xs sm:text-sm font-medium text-up-text-secondary mb-1.5">
                    Alasan Penolakan / Bukti Sengketa <span class="text-up-red" aria-hidden="true">*</span>
                </label>
                <textarea
                    id="omni-banding-alasan"
                    wire:model="bandingAlasan"
                    rows="3"
                    class="ui-input-native block w-full px-3.5 py-2.5 text-base sm:text-sm bg-up-bg-input text-up-text placeholder:text-up-text-muted rounded-xl border border-up-border focus:outline-none focus:ring-2 focus:border-up-primary focus:ring-up-primary/20 transition-[border-color,box-shadow] duration-150"
                ></textarea>
            </div>
        </div>

        <x-slot:footer>
            <div class="flex flex-col-reverse sm:flex-row gap-2.5">
                <x-ui.button variant="secondary" class="flex-1" wire:click="tutupBandingModal">
                    Batal
                </x-ui.button>
                <x-ui.button variant="danger" class="flex-1" wire:click="konfirmasiBandingChannel" target="konfirmasiBandingChannel">
                    Catat &amp; Ajukan Banding
                </x-ui.button>
            </div>
        </x-slot:footer>
    </x-ui.modal>
@endif

{{-- MODAL: CONNECT CHANNEL --}}
@if($showConnectModal)
    <x-ui.modal wire:model="showConnectModal" title="Hubungkan Channel Baru" maxWidth="md">
        <div class="space-y-4">
            <x-ui.select wire:model.live="connectForm.platform" label="Platform" required>
                <option value="shopee">Shopee (MVP)</option>
                <option value="tokopedia">Tokopedia (Fase 2)</option>
                <option value="blibli">Blibli (Fase 2)</option>
                <option value="tiktok">TikTok Shop (Fase 2)</option>
                <option value="lazada">Lazada (Fase 2)</option>
            </x-ui.select>

            <x-ui.input
                wire:model="connectForm.nama"
                label="Nama Channel"
                placeholder="Bremspace Official — Shopee"
                required
                :error="$errors->first('connectForm.nama')"
            />

            @if(($connectForm['platform'] ?? 'shopee') === 'shopee')
                <div class="p-3.5 rounded-xl bg-up-bg-elevated border border-up-border-subtle space-y-3">
                    <p class="text-xs font-semibold uppercase tracking-wider text-up-text-secondary">Kredensial Shopee Open API</p>
                    <x-ui.input
                        wire:model="connectForm.partner_id"
                        placeholder="Partner ID"
                        mono
                    />
                    <x-ui.input
                        type="password"
                        wire:model="connectForm.partner_key"
                        placeholder="Partner Key"
                        mono
                    />
                    <x-ui.input
                        wire:model="connectForm.shop_id"
                        placeholder="Shop ID"
                        mono
                    />
                </div>
            @else
                <div class="p-3.5 rounded-xl bg-amber-500/10 border border-amber-500/25 text-xs sm:text-sm text-amber-700 dark:text-amber-300 leading-relaxed">
                    Adapter {{ $connectForm['platform'] }} fase 2 — channel tersimpan, integrasi penuh menyusul. Kredensial OAuth akan ditambahkan saat adapter rilis.
                </div>
            @endif
        </div>

        <x-slot:footer>
            <div class="flex flex-col-reverse sm:flex-row gap-2.5">
                <x-ui.button variant="secondary" class="flex-1" wire:click="$set('showConnectModal', false)">
                    Batal
                </x-ui.button>
                <x-ui.button variant="primary" class="flex-1" wire:click="connectChannel" target="connectChannel">
                    Hubungkan
                </x-ui.button>
            </div>
        </x-slot:footer>
    </x-ui.modal>
@endif
