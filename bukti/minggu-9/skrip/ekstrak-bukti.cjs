#!/usr/bin/env node
/**
 * Mengubah hasil newman (newman-hasil.json) menjadi berkas bukti per kasus, sesuai penamaan isu m9-qa-03:
 *   TC-07_sebelum.json   state sebelum  (permintaan GET + respons)
 *   TC-07_respons.json   permintaan aksi + respons (status HTTP, X-Request-Id, X-E5-Version, isi)
 *   TC-07_sesudah.json   state sesudah
 * Token pada header Authorization disamarkan. Pakai:
 *   node ekstrak-bukti.js newman-hasil.json bukti/minggu-9 [SHA] [tag]
 */
const fs = require('fs');
const path = require('path');

const [, , input = 'newman-hasil.json', outDir = 'bukti/minggu-9', sha = '', tag = ''] = process.argv;
const report = JSON.parse(fs.readFileSync(input, 'utf8'));
fs.mkdirSync(outDir, { recursive: true });

const headersOf = (list = []) => Object.fromEntries(list.map((h) => [h.key, h.value]));
const mask = (h) => Object.fromEntries(Object.entries(h).map(([k, v]) => [k, k.toLowerCase() === 'authorization' ? 'Bearer ***disamarkan***' : v]));
const KEEP = ['X-Request-Id', 'X-E5-Version', 'Content-Type'];

const written = [];
for (const ex of report.run.executions) {
  const m = ex.item.name.match(/^((?:TC|UJI)-\d+)\s+(sebelum|aksi|sesudah)/);
  if (!m) continue;
  const [, id, phase] = m;
  const file = `${id}_${phase === 'aksi' ? 'respons' : phase}.json`;

  const reqHeaders = headersOf(ex.request.header);
  const resHeaders = headersOf(ex.response.header);
  let body = null;
  try { body = JSON.parse(Buffer.from(ex.response.stream.data).toString('utf8')); } catch { body = Buffer.from(ex.response.stream.data || []).toString('utf8'); }

  const content = {
    kasus: id,
    langkah: ex.item.name,
    versi: { sha, tag, 'X-E5-Version': resHeaders['X-E5-Version'] },
    sesi: { mulai: new Date(report.run.timings.started).toISOString(), selesai: new Date(report.run.timings.completed).toISOString() },
    waktuRespons_ms: ex.response.responseTime,
    request: {
      method: ex.request.method,
      url: `${ex.request.url.protocol}://${ex.request.url.host.join('.')}${ex.request.url.port ? ':' + ex.request.url.port : ''}/${(ex.request.url.path || []).join('/')}${ex.request.url.query && ex.request.url.query.length ? '?' + ex.request.url.query.map((q) => q.key + '=' + q.value).join('&') : ''}`,
      headers: mask(reqHeaders),
      body: ex.request.body && ex.request.body.raw ? JSON.parse(ex.request.body.raw) : null,
    },
    response: {
      status: ex.response.code,
      reason: ex.response.status,
      headers: Object.fromEntries(KEEP.filter((k) => resHeaders[k]).map((k) => [k, resHeaders[k]])),
      body,
    },
    asersi: (ex.assertions || []).map((a) => ({ nama: a.assertion, lulus: !a.error })),
  };
  fs.writeFileSync(path.join(outDir, file), JSON.stringify(content, null, 2));
  written.push(file);
}
console.log(`${written.length} berkas ditulis ke ${outDir}`);
console.log(written.sort().join('\n'));
