@php
    $kondisiMeta = [
        'baru' => ['bg' => 'bg-emerald-500/15', 'border' => 'border-emerald-500/30', 'text' => 'text-emerald-700 dark:text-emerald-400', 'dot' => 'bg-emerald-500', 'desc' => 'Baru (Segel Pabrik / Fresh Stock)'],
        'copotan' => ['bg' => 'bg-sky-500/15', 'border' => 'border-sky-500/30', 'text' => 'text-sky-700 dark:text-sky-400', 'dot' => 'bg-sky-500', 'desc' => 'Copotan (Cabutan Unit Asli Normal)'],
        'second' => ['bg' => 'bg-amber-500/15', 'border' => 'border-amber-500/30', 'text' => 'text-amber-700 dark:text-amber-400', 'dot' => 'bg-amber-500', 'desc' => 'Second (Bekas Pakai Teruji Normal)'],
        'rekondisi' => ['bg' => 'bg-purple-500/15', 'border' => 'border-purple-500/30', 'text' => 'text-purple-700 dark:text-purple-400', 'dot' => 'bg-purple-500', 'desc' => 'Rekondisi (Servis / Refurbished)'],
    ];

    $kategoriFilterOptions = [];
    foreach ($kategoriTree as $parent) {
        $kategoriFilterOptions[] = ['id' => $parent->id, 'label' => $parent->nama];
        foreach ($parent->children as $child) {
            $kategoriFilterOptions[] = ['id' => $child->id, 'label' => '↳ ' . $child->nama];
            foreach ($child->children as $grandchild) {
                $kategoriFilterOptions[] = ['id' => $grandchild->id, 'label' => '↳↳ ' . $grandchild->nama];
            }
        }
    }

    $brandFilterOptions = $brands->map(fn ($b) => ['id' => $b->id, 'label' => $b->nama])->values()->all();
    $supplierFilterOptions = $suppliers->map(fn ($sup) => ['id' => $sup->id, 'label' => $sup->nama])->values()->all();
@endphp

<div
    class="ui-v2 space-y-4"
    x-data="{
        wmsViewMode: localStorage.getItem('wms_produk_view_mode') || (window.innerWidth < 768 ? 'grid' : 'table'),
        previewImageUrl: null,
        previewImageName: '',
        setWmsView(mode) {
            this.wmsViewMode = mode;
            localStorage.setItem('wms_produk_view_mode', mode);
        },
        openImagePreview(url, name) {
            this.previewImageUrl = url;
            this.previewImageName = name || 'Preview Foto';
        },
        closeImagePreview() {
            this.previewImageUrl = null;
            this.previewImageName = '';
        },
        ...window.kameraProdukHandler()
    }"
    @keydown.escape.window="if (previewImageUrl) closeImagePreview()"
    @wms-produk-modal.window="$wire.bukaModalTambah()"
    @wms-edit-produk-modal.window="$wire.openEditProdukModal($event.detail?.id ?? $event.detail)"
    @wms-export-master.window="$wire.exportMaster()"
    @wms-export-terpilih.window="$wire.exportTerpilih()"
>
    @include('modules.wms.livewire.partials.produk.toolbar-and-drawer')
    @include('modules.wms.livewire.partials.produk.bulk-action-bar')
    @include('modules.wms.livewire.partials.produk.table-and-grid')
    @include('modules.wms.livewire.partials.produk.modals-produk')

    {{-- Datalist Autocomplete Brand & Model Kompatibel --}}
    <datalist id="brand-kompatibel-list">
        @foreach($brandKompatibelList as $b)
            <option value="{{ $b }}"></option>
        @endforeach
    </datalist>
    <datalist id="model-kompatibel-list">
        @foreach($modelKompatibelList as $m)
            <option value="{{ $m }}"></option>
        @endforeach
    </datalist>

    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        window.kameraProdukHandler = function() {
            return {
                showModalKamera: false,
                kameraTarget: 'tambah',
                streamKamera: null,
                isLoadingKamera: false,
                kameraError: '',
                facingModeKamera: 'environment',

                bukaLiveKamera(target = 'tambah') {
                    this.kameraTarget = target;
                    const hasMediaDevices = typeof navigator !== 'undefined' && navigator.mediaDevices && navigator.mediaDevices.getUserMedia;
                    const isSecure = typeof window !== 'undefined' && (window.isSecureContext || ['localhost', '127.0.0.1'].includes(window.location.hostname));

                    if (!hasMediaDevices || !isSecure) {
                        const inputId = target === 'tambah' ? 'input-kamera-tambah' : 'input-kamera-edit';
                        const inputEl = document.getElementById(inputId);
                        if (inputEl) {
                            inputEl.click();
                            window.dispatchEvent(new CustomEvent('alert', {
                                detail: { type: 'info', message: 'Membuka kamera native perangkat...' }
                            }));
                            return;
                        }
                    }

                    this.showModalKamera = true;
                    this.$nextTick(() => {
                        this.mulaiStream();
                    });
                },

                async mulaiStream() {
                    this.hentikanStream();
                    this.isLoadingKamera = true;
                    this.kameraError = '';

                    try {
                        const constraints = {
                            video: {
                                facingMode: { ideal: this.facingModeKamera },
                                width: { ideal: 1280 },
                                height: { ideal: 720 }
                            },
                            audio: false
                        };
                        const stream = await navigator.mediaDevices.getUserMedia(constraints);
                        this.streamKamera = stream;
                        if (this.$refs.kameraVideo) {
                            this.$refs.kameraVideo.srcObject = stream;
                            await this.$refs.kameraVideo.play().catch(() => {});
                        }
                    } catch (err) {
                        if (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError') {
                            this.kameraError = 'Izin akses kamera ditolak. Harap izinkan akses kamera di pengaturan browser.';
                        } else if (err.name === 'NotFoundError' || err.name === 'DevicesNotFoundError') {
                            this.kameraError = 'Perangkat kamera tidak ditemukan.';
                        } else {
                            this.kameraError = 'Tidak dapat membuka kamera: ' + (err.message || 'Error hardware kamera');
                        }
                    } finally {
                        this.isLoadingKamera = false;
                    }
                },

                switchKamera() {
                    this.facingModeKamera = (this.facingModeKamera === 'environment' ? 'user' : 'environment');
                    this.mulaiStream();
                },

                hentikanStream() {
                    if (this.streamKamera) {
                        try {
                            this.streamKamera.getTracks().forEach(track => track.stop());
                        } catch (e) {}
                        this.streamKamera = null;
                    }
                    if (this.$refs.kameraVideo) {
                        this.$refs.kameraVideo.srcObject = null;
                    }
                },

                tutupKamera() {
                    this.hentikanStream();
                    this.showModalKamera = false;
                    this.kameraError = '';
                },

                jepretFoto() {
                    const video = this.$refs.kameraVideo;
                    const canvas = this.$refs.kameraCanvas;
                    if (!video || !canvas || !video.videoWidth) {
                        window.dispatchEvent(new CustomEvent('alert', {
                            detail: { type: 'error', message: 'Kamera belum siap, tunggu sebentar.' }
                        }));
                        return;
                    }

                    canvas.width = video.videoWidth;
                    canvas.height = video.videoHeight;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);

                    canvas.toBlob((blob) => {
                        if (!blob) {
                            window.dispatchEvent(new CustomEvent('alert', {
                                detail: { type: 'error', message: 'Gagal mengambil gambar dari sensor kamera.' }
                            }));
                            return;
                        }

                        const fileName = 'foto-kamera-' + Date.now() + '.jpg';
                        const file = new File([blob], fileName, { type: 'image/jpeg' });
                        const targetField = this.kameraTarget === 'tambah' ? 'fotoKameraUpload' : 'editFotoKameraUpload';

                        this.tutupKamera();
                        window.dispatchEvent(new CustomEvent('alert', {
                            detail: { type: 'info', message: 'Mengompresi dan mengunggah foto kamera...' }
                        }));

                        @this.upload(
                            targetField,
                            file,
                            () => {},
                            (error) => {
                                window.dispatchEvent(new CustomEvent('alert', {
                                    detail: { type: 'error', message: 'Gagal mengunggah foto kamera: ' + error }
                                }));
                            }
                        );
                    }, 'image/jpeg', 0.92);
                }
            };
        };

        document.addEventListener('livewire:init', () => {
            Livewire.on('salin-teks', (event) => {
                const data = Array.isArray(event) ? event[0] : event;
                const teks = data.teks || '';
                const msg = data.message || 'Berhasil disalin ke clipboard!';
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(teks).then(() => {
                        window.dispatchEvent(new CustomEvent('alert', { detail: { type: 'success', message: msg } }));
                    }).catch(() => fallbackCopyText(teks, msg));
                } else {
                    fallbackCopyText(teks, msg);
                }
            });

            Livewire.on('buka-tab-baru', (event) => {
                const data = Array.isArray(event) ? event[0] : event;
                if (data.url) {
                    window.open(data.url, '_blank');
                }
            });

            function fallbackCopyText(teks, msg) {
                const textArea = document.createElement('textarea');
                textArea.value = teks;
                textArea.style.position = 'fixed';
                textArea.style.left = '-999999px';
                textArea.style.top = '-999999px';
                document.body.appendChild(textArea);
                textArea.focus();
                textArea.select();
                try {
                    document.execCommand('copy');
                    window.dispatchEvent(new CustomEvent('alert', { detail: { type: 'success', message: msg } }));
                } catch (e) {}
                document.body.removeChild(textArea);
            }
        });
    </script>
</div>

@push('scripts')
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
(function () {
    function bind() {
        document.querySelectorAll('[data-produk-scroll]').forEach(function (el) {
            if (el.dataset.produkBound) return;
            el.dataset.produkBound = '1';
            el.addEventListener('scroll', function () {
                if (el.scrollTop + el.clientHeight < el.scrollHeight - 240) return;
                if (el.dataset.produkLoading || !window.Livewire) return;

                var now = Date.now();
                var lastAt = parseInt(el.dataset.produkLastAt || '0', 10);
                var lastTop = parseInt(el.dataset.produkLastTop || '-1', 10);

                // Cegah dispatch berulang pada posisi scroll yang sama setelah morph.
                if (now - lastAt < 1500) return;
                if (lastTop >= 0 && Math.abs(el.scrollTop - lastTop) < 120) return;

                el.dataset.produkLoading = '1';
                el.dataset.produkLastAt = String(now);
                el.dataset.produkLastTop = String(el.scrollTop);
                window.Livewire.dispatch('produk-muat-lebih');
                window.setTimeout(function () { delete el.dataset.produkLoading; }, 1500);
            }, { passive: true });
        });
    }

    document.addEventListener('DOMContentLoaded', bind);
    document.addEventListener('livewire:navigated', bind);
    document.addEventListener('livewire:load', bind);
    if (window.Livewire && Livewire.hook) {
        Livewire.hook('morph.updated', function () { window.setTimeout(bind, 0); });
    }
})();
</script>
@endpush
