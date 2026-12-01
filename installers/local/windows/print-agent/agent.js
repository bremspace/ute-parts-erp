/**
 * Bremspace Local Print Agent
 * HTTP localhost:19190 — tanpa sertifikat/QZ.
 * Endpoint:
 *   GET  /health
 *   GET  /printers
 *   POST /print  { printer, lines:[...] } | { printer, image:"data:image/png;base64,..." }
 */
'use strict';
const http = require('http');
const cp = require('child_process');
const fs = require('fs');
const os = require('os');
const path = require('path');

const PORT = Number(process.env.BREMSPACE_PRINT_AGENT_PORT || 19190);
const SCRIPT = path.join(__dirname, 'print.ps1');

function cors(req, res) {
  // Agent hanya listen di 127.0.0.1, aman menerima origin mana pun
  // (dipakai dari http://localhost dan https://uteparts.id).
  res.setHeader('Access-Control-Allow-Origin', req.headers.origin || '*');
  res.setHeader('Access-Control-Allow-Headers', 'Content-Type');
  res.setHeader('Access-Control-Allow-Methods', 'GET,POST,OPTIONS');
  res.setHeader('Cache-Control', 'no-store');
}

function send(req, res, code, obj) {
  cors(req, res);
  res.writeHead(code, { 'Content-Type': 'application/json; charset=utf-8' });
  res.end(JSON.stringify(obj));
}

function runPS(args) {
  return new Promise((resolve, reject) => {
    cp.execFile('powershell', ['-NoProfile', '-ExecutionPolicy', 'Bypass', ...args],
      { windowsHide: true, maxBuffer: 4 * 1024 * 1024 },
      (err, stdout, stderr) => {
        if (err) return reject(new Error(stderr || stdout || err.message));
        resolve(stdout.trim());
      });
  });
}

async function printers() {
  const out = await runPS(['-Command', 'Get-Printer | Select-Object -ExpandProperty Name']);
  return out.split(/\r?\n/).map(s => s.trim()).filter(Boolean);
}

async function printJob(job) {
  const printer = String(job.printer || '').trim();
  if (!printer) throw new Error('Nama printer wajib diisi');

  const tmpDir = fs.mkdtempSync(path.join(os.tmpdir(), 'brems-print-'));
  const args = ['-File', SCRIPT, '-PrinterName', printer];
  let textFile = '';
  let imageFile = '';

  try {
    if (Array.isArray(job.lines) && job.lines.length) {
      textFile = path.join(tmpDir, 'receipt.txt');
      fs.writeFileSync(textFile, job.lines.map(v => String(v)).join('\n'), 'utf8');
      args.push('-TextFile', textFile, '-FontSize', String(job.fontSize || 9));
    } else if (typeof job.image === 'string' && job.image.startsWith('data:image/')) {
      const m = /^data:image\/(png|jpe?g);base64,(.*)$/i.exec(job.image);
      if (!m) throw new Error('Format image tidak dikenal');
      imageFile = path.join(tmpDir, 'label.' + (m[1].toLowerCase() === 'png' ? 'png' : 'jpg'));
      fs.writeFileSync(imageFile, Buffer.from(m[2], 'base64'));
      args.push('-ImageFile', imageFile);
    } else {
      throw new Error('Payload print kosong (lines/image)');
    }

    if (job.landscape) args.push('-Landscape');
    const out = await runPS(args);
    return { ok: true, printer, output: out };
  } finally {
    try { fs.rmSync(tmpDir, { recursive: true, force: true }); } catch (_) {}
  }
}

const server = http.createServer(async (req, res) => {
  if (req.method === 'OPTIONS') { cors(req, res); res.writeHead(204); return res.end(); }

  const url = new URL(req.url || '/', 'http://localhost');
  try {
    if (url.pathname === '/health') {
      return send(req, res, 200, { ok: true, service: 'bremspace-print-agent', version: 1 });
    }
    if (url.pathname === '/printers' && req.method === 'GET') {
      return send(req, res, 200, { ok: true, printers: await printers() });
    }
    if (url.pathname === '/print' && req.method === 'POST') {
      let body = '';
      for await (const chunk of req) {
        body += chunk;
        if (body.length > 8 * 1024 * 1024) { body = ''; throw new Error('Payload terlalu besar'); }
      }
      let job;
      try { job = JSON.parse(body || '{}'); } catch (_) { throw new Error('JSON tidak valid'); }
      return send(req, res, 200, await printJob(job));
    }
    return send(req, res, 404, { ok: false, error: 'Not found' });
  } catch (e) {
    return send(req, res, 500, { ok: false, error: e.message || String(e) });
  }
});

server.listen(PORT, '127.0.0.1', () => {
  console.log(`Bremspace Print Agent listening on http://127.0.0.1:${PORT}`);
});
