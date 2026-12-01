/**
 * Integrasi QZ Tray — cetak raw ESC/POS ke printer terinstall di PC
 * (Windows/macOS/Linux) lewat tray app QZ di localhost:8181.
 *
 * Syarat di sisi user:
 *  1. Install QZ Tray (https://qz.io) & jalankan.
 *  2. Saat pertama connect, setujui dialog trust di QZ Tray.
 *  3. Di QZ Tray → Settings → Security, aktifkan
 *     "Allow unsigned API requests" (kita kirim tanpa signing).
 *
 * Dipakai sebagai transport pertama di thermal-print.js printViaAny().
 */

const QZ_SCRIPT_SRC = '/vendor/qz-tray.js';
const QZ_WS_TIMEOUT = 12000; // ms — cukup untuk localhost

function loadQzScript() {
  if (window.qz) return Promise.resolve(window.qz);
  if (window.__qzLoading) return window.__qzLoading;

  window.__qzLoading = new Promise((resolve, reject) => {
    const s = document.createElement('script');
    s.src = QZ_SCRIPT_SRC;
    s.async = true;
    s.onload = () => (window.qz ? resolve(window.qz) : reject(new Error('qz-tray.js gagal dimuat')));
    s.onerror = () => reject(new Error('Gagal memuat ' + QZ_SCRIPT_SRC));
    document.head.appendChild(s);
  }).finally(() => { window.__qzLoading = null; });

  return window.__qzLoading;
}

function withTimeout(promise, ms, label) {
  return new Promise((resolve, reject) => {
    const t = setTimeout(() => reject(new Error(label + ' timeout ' + ms + 'ms')), ms);
    promise.then(
      (v) => { clearTimeout(t); resolve(v); },
      (e) => { clearTimeout(t); reject(e); }
    );
  });
}

window.QzPrint = {
  _connected: false,
  _connecting: null,
  _securityReady: false,

  /** Pasang certificate + signature promise QZ (sekali). */
  setupSecurity(qz) {
    if (this._securityReady || ! qz || ! qz.security) return;
    try {
      qz.security.setCertificatePromise(function (resolve, reject) {
        fetch('/app/qz/digital-certificate.txt', { cache: 'no-store' })
          .then(function (r) { r.ok ? resolve(r.text()) : reject(r.text()); });
      });
      qz.security.setSignatureAlgorithm('SHA512');
      qz.security.setSignaturePromise(function (toSign) {
        return function (resolve, reject) {
          fetch('/app/qz/sign?request=' + encodeURIComponent(toSign), { cache: 'no-store' })
            .then(function (r) { r.ok ? resolve(r.text()) : reject(r.text()); });
        };
      });
      qz.security.rejectOnCertFailure = true;
      this._securityReady = true;
    } catch (e) {
      console.warn('QZ security setup failed', e);
    }
  },

  /** QZ Tray aktif & websocket tersambung? (tanpa memaksa connect) */
  isReady() {
    try {
      return Boolean(window.qz && this._connected && window.qz.websocket && window.qz.websocket.isActive());
    } catch (e) {
      return false;
    }
  },

  /** Muat skrip + connect. Aman dipanggil berulang. */
  async connect() {
    if (this.isReady()) return true;
    if (this._connecting) return this._connecting;

    this._connecting = (async () => {
      const qz = await loadQzScript();

      // [AUDIT] Trust permanen: kirim sertifikat demo yang sudah di-install
      // di QZ Tray + tanda tangan SHA512 dari server. Tanpa ini request
      // dianggap anonymous → notifikasi "Untrusted" tiap cetak.
      this.setupSecurity(qz);

      if (qz.websocket.isActive()) {
        this._connected = true;
        return true;
      }

      const url = 'wss://localhost:8181';
      await withTimeout(qz.websocket.connect({ host: 'localhost', usingSecure: true, retries: 1 }), QZ_WS_TIMEOUT, 'QZ connect');
      this._connected = true;
      localStorage.setItem('ute_qz_available', '1');
      return true;
    })();

    try {
      return await this._connecting;
    } catch (e) {
      this._connected = false;
      localStorage.removeItem('ute_qz_available');
      throw e;
    } finally {
      this._connecting = null;
    }
  },

  /** Daftar nama printer terinstall di PC (butuh connect dulu). */
  async listPrinters() {
    await this.connect();
    const qz = await loadQzScript();
    const res = await withTimeout(qz.printers.find(), QZ_WS_TIMEOUT, 'QZ printers');
    if (Array.isArray(res)) return res;
    return res ? [String(res)] : [];
  },

  /** Nama printer default di PC. */
  async defaultPrinter() {
    await this.connect();
    const qz = await loadQzScript();
    const res = await withTimeout(qz.printers.getDefault(), QZ_WS_TIMEOUT, 'QZ default');
    return res ? String(res) : '';
  },

  /**
   * Cetak byte mentah ke printer.
   * @param {Uint8Array|number[]} bytes
   * @param {string} [printerName] kosong = printer default PC
   * @returns {Promise<string>} nama printer yang dipakai
   */
  async print(bytes, printerName) {
    await this.connect();
    const qz = await loadQzScript();

    let name = (printerName || '').trim();
    if (!name) {
      name = await this.defaultPrinter();
    }
    if (!name) throw new Error('QZ Tray: tidak ada printer default');

    const data = bytes instanceof Uint8Array ? Array.from(bytes) : bytes;
    // API QZ: qz.print(configs, data). config dari qz.configs.create(name)
    const config = qz.configs.create(name, { units: 'mm', margin: 0 });

    await withTimeout(
      qz.print(config, [{ type: 'raw', data: data }]),
      15000,
      'QZ print'
    );
    return name;
  },

  /** Cetak HTML dari URL (untuk printer non-thermal / inkjet). */
  async printUrl(url, printerName) {
    await this.connect();
    const qz = await loadQzScript();
    let name = (printerName || '').trim() || await this.defaultPrinter();
    if (!name) throw new Error('QZ Tray: tidak ada printer default');
    const config = qz.configs.create(name, { units: 'mm', margin: 0 });
    await withTimeout(
      qz.print(config, [{ type: 'html', data: url }]),
      15000,
      'QZ print html'
    );
    return name;
  },

  /** Tes cepat apakah QZ bisa dihubungi (untuk UI deteksi). */
  async probe() {
    try {
      await this.connect();
      return { ok: true, printers: await this.listPrinters() };
    } catch (e) {
      return { ok: false, error: e && e.message ? e.message : String(e) };
    }
  },
};
