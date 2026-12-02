/**
 * Bremspace Local Print Agent client.
 * Agent jalan di PC (Windows) pada http://127.0.0.1:19190.
 * Tidak pakai sertifikat / QZ Tray.
 */
(function () {
  'use strict';

  const URLS = ['http://127.0.0.1:19190', 'http://localhost:19190'];

  async function request(path, options) {
    let lastError = null;
    for (const base of URLS) {
      try {
        const res = await fetch(base + path, Object.assign({ cache: 'no-store' }, options || {}));
        const data = await res.json().catch(() => ({}));
        if (!res.ok || data.ok === false) throw new Error(data.error || ('HTTP ' + res.status));
        return data;
      } catch (e) {
        lastError = e;
      }
    }
    throw new Error('Print Agent tidak berjalan. Install & jalankan Bremspace Print Agent di PC. '
      + (lastError && lastError.message ? '(' + lastError.message + ')' : ''));
  }

  window.PrintAgent = {
    async available() {
      try {
        const r = await request('/health');
        return Boolean(r.ok);
      } catch (e) {
        return false;
      }
    },

    async printers() {
      const r = await request('/printers');
      return Array.isArray(r.printers) ? r.printers : [];
    },

    /** Cetak barisan teks ke printer tertentu. */
    async printLines(printer, lines, opts) {
      const o = opts || {};
      return request('/print', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          printer: printer,
          lines: lines.map(function (v) { return String(v); }),
          fontSize: o.fontSize || 9,
          landscape: Boolean(o.landscape),
        }),
      });
    },

    /** Cetak byte ESC/POS mentah — hasil presisi, tidak di-scale driver GDI. */
    async printRaw(printer, bytes, opts) {
      const o = opts || {};
      const arr = bytes instanceof Uint8Array ? bytes : new Uint8Array(bytes || []);
      let binary = '';
      for (let i = 0; i < arr.length; i += 1) binary += String.fromCharCode(arr[i]);
      return request('/print-raw', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          printer: printer,
          data: btoa(binary),
          jobName: o.jobName || 'Bremspace Struk',
        }),
      });
    },

    /** Cetak gambar (data URL PNG/JPEG) ke printer tertentu. */
    async printImage(printer, dataUrl, opts) {
      const o = opts || {};
      return request('/print', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          printer: printer,
          image: dataUrl,
          landscape: Boolean(o.landscape),
        }),
      });
    },
  };
})();
