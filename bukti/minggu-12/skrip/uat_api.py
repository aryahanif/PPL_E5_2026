#!/usr/bin/env python3
"""UAT minggu 12 (integrasi, semua layanan LIVE): uji API, catatan hasil, dan penyusun laporan.

  python uat_api.py --cek       periksa layanan dan prasyarat, tanpa mengubah data
  python uat_api.py             UAT-06 control-data untuk D-3
  python uat_api.py --laporan   susun UAT.md dan INDEKS.md dari uat/hasil.json

Password F-1 dibaca dari variabel lingkungan UAT_PASSWORD dan tidak pernah disimpan.
Token disamarkan pada log. Database tidak pernah di-reset. uat_ui.py memakai modul ini.
"""
import argparse
import base64
import json
import os
import subprocess
import sys
from datetime import datetime, timedelta, timezone

DIR = os.path.dirname(os.path.abspath(__file__))
OUT = os.path.join(DIR, "..", "uat")
ROOT = os.path.abspath(os.path.join(DIR, "..", "..", ".."))
WIB = timezone(timedelta(hours=7))

BASE = os.environ.get("E5_BASE", "http://127.0.0.1:8000")
API = BASE + "/api/v1"
F1 = os.environ.get("F1_BASE", "http://127.0.0.1:4100")
D1 = os.environ.get("D1_BASE", "http://localhost:3000/api/v1")
E3 = os.environ.get("E3_BASE", "http://127.0.0.1:8001")
E4 = os.environ.get("E4_BASE", "http://127.0.0.1:8002")

AKUN = {"PM": "pm.uji", "TL": "amaliyah.tl", "TW": "maelani.tw", "EMPLOYEE": "dwi.saputra"}
PROYEK = "01924b1e-7f32-7a81-9b12-45e8a1234567"
BUKAN_ANGGOTA = "01924b1e-7f32-7a81-9b12-45e8a1234004"
TIDAK_ADA = "01924b1e-0000-7000-8000-000000000999"
RAPAT_UAT = "Rapat UAT minggu 12"

# ID, kasus, langkah, harapan. Laporan selalu memuat semua kasus, juga yang belum dijalankan.
KASUS = [
    ("UAT-07_01", "PM masuk", "pm.uji masuk lewat /login", "Masuk; nama dan peran Project Manager terlihat di sidebar"),
    ("UAT-07_02", "TL masuk", "amaliyah.tl masuk lewat /login", "Masuk; nama dan peran Technical Lead terlihat di sidebar"),
    ("UAT-07_03", "TW masuk", "maelani.tw masuk lewat /login", "Masuk; nama dan peran Technical Writer terlihat di sidebar"),
    ("UAT-07_04", "EMPLOYEE ditolak", "dwi.saputra masuk lewat /login", "Ditolak: \"Akun ini tidak memiliki akses ke E-5\""),
    ("UAT-05_01", "PM melihat indikator", "PM membuka proyek ...4567", "Badge ON_TRACK/DELAYED, sumber E-3 (live) dan E-4 (live), waktu diperbarui"),
    ("UAT-05_02", "TL tanpa indikator", "TL membuka proyek ...4567", "Hasil indikator tidak tampil"),
    ("UAT-05_03", "TW tanpa indikator", "TW membuka proyek ...4567", "Hasil indikator tidak tampil"),
    ("UAT-05_04", "E-4 mati", "Server E-4 dimatikan, PM membuka proyek ...4567", "\"Progres E-4 tidak tersedia\" dan \"Belum lengkap\"; halaman tetap terbuka"),
    ("UAT-06_01", "Periode valid", "PM: GET control-data 2026-12-01..2026-12-31", "200 dengan riskIssues[] dan changeLog[]"),
    ("UAT-06_02", "Periode terbalik", "PM: GET control-data 2026-12-31..2026-12-01", "400 INVALID_PERIOD"),
    ("UAT-06_03", "Bukan anggota", "PM: GET control-data proyek D-1 yang bukan miliknya", "403 FORBIDDEN"),
    ("UAT-06_04", "Tanpa token", "GET control-data tanpa Authorization", "401 UNAUTHORIZED"),
    ("UAT-06_05", "Proyek tidak ada", "PM: GET control-data proyek ...0999", "404 PROJECT_NOT_FOUND"),
    ("UAT-03_01", "CR-A dibuat", "TL mencatat CR formal SCOPE dari MoM FINAL", "CR tersimpan, status PENDING_ANALYSIS"),
    ("UAT-03_02", "CR-A dianalisis", "TL mengisi dampak, baseline E-3, dan minimal satu task E-4", "Status ANALYZED; baseline dan task tersimpan"),
    ("UAT-03_03", "CR-A disetujui", "PM memilih APPROVED dengan alasan", "Status APPROVED; alasan dan pemutus tampil"),
    ("UAT-03_04", "CR-B dianalisis", "TL mencatat dan menganalisis CR kedua", "Status ANALYZED; baseline dan task tersimpan"),
    ("UAT-03_05", "CR-B ditolak", "TL memilih REJECTED dengan alasan", "Status REJECTED; alasan dan pemutus tampil"),
    ("UAT-03_06", "Change log", "PM: GET change-log dan halaman daftar CR", "CR-A APPROVED dan CR-B REJECTED muncul"),
    ("UAT-03_07", "TW mencatat CR", "TW membuka form CR (UI) dan POST change-requests (API)", "403; tidak ada CR baru"),
    ("UAT-03_08", "TW memutuskan CR", "TW membuka CR ANALYZED (UI) dan PATCH decision (API)", "Form keputusan tidak ada; API 403; status tetap ANALYZED"),
    ("UAT-03_09", "PM menganalisis CR", "PM membuka CR PENDING_ANALYSIS (UI) dan PATCH analysis (API)", "Form analisis tidak ada; API 403; status tetap PENDING_ANALYSIS"),
    ("UAT-03_10", "Keputusan tanpa alasan", "PM memilih APPROVED tanpa alasan (UI dan API)", "UI \"Alasan keputusan wajib diisi\"; API 400; status tetap ANALYZED"),
]
JUDUL = {"UAT-07": "Login F-1 dan peran", "UAT-05": "Indikator (FM-04)",
         "UAT-06": "Control-data untuk D-3 (FM-05)", "UAT-03": "CR ke change log (FM-03)"}

LOGS = {}
_tokens = {}


def git(*args):
    return subprocess.run(["git", *args], cwd=ROOT, capture_output=True, text=True).stdout.strip()


# "-dirty": ada perubahan kode yang belum di-commit saat uji.
VERSI = git("describe", "--tags", "--always", "--dirty")
SHA = git("rev-parse", "--short", "HEAD") + ("-dirty" if VERSI.endswith("-dirty") else "")


def now():
    return datetime.now(WIB).strftime("%Y-%m-%d %H:%M:%S WIB")


def baca(nama, bawaan):
    path = os.path.join(OUT, nama)
    if not os.path.exists(path):
        return bawaan
    with open(path, encoding="utf-8") as f:
        return json.load(f)


def simpan(nama, data):
    with open(os.path.join(OUT, nama), "w", encoding="utf-8") as f:
        json.dump(data, f, indent=2, ensure_ascii=False)


def catat(kid, lulus, aktual, bukti):
    """Hasil satu kasus; menimpa hasil lama kasus yang sama."""
    hasil = baca("hasil.json", {"kasus": {}, "temuan": {}})
    hasil["kasus"][kid] = {"lulus": bool(lulus), "aktual": aktual, "bukti": bukti, "waktu": now(), "sha": SHA}
    simpan("hasil.json", hasil)
    print(f"{'LULUS' if lulus else 'GAGAL'}  {kid}  {aktual}")


def temuan(kunci, teks):
    """Temuan yang bukan kegagalan satu kasus; None menghapus temuan dari uji sebelumnya."""
    hasil = baca("hasil.json", {"kasus": {}, "temuan": {}})
    hasil["temuan"].pop(kunci, None)
    if teks:
        hasil["temuan"][kunci] = teks
        print("TEMUAN", teks)
    simpan("hasil.json", hasil)


def kasus(kid, fn):
    """Jalankan satu kasus. Galat dicatat sebagai Gagal dan kasus berikutnya tetap jalan."""
    try:
        return fn()
    except Exception as e:  # noqa: BLE001
        catat(kid, False, f"Tidak selesai: {type(e).__name__}: {str(e).splitlines()[0][:200]}", [])
        return None


def password():
    return os.environ.get("UAT_PASSWORD") or sys.exit("UAT_PASSWORD belum diisi. Jalankan lewat jalankan_uat.ps1.")


def token(peran):
    import requests
    if peran not in _tokens:
        r = requests.post(F1 + "/auth/login", json={"emailOrUsername": AKUN[peran], "password": password()}, timeout=15)
        if r.status_code != 200 or not r.json().get("accessToken"):
            raise RuntimeError(f"Login F-1 {AKUN[peran]} gagal: HTTP {r.status_code}")
        _tokens[peran] = r.json()["accessToken"]
    return _tokens[peran]


def account_id(peran):
    isi = token(peran).split(".")[1]
    return json.loads(base64.urlsafe_b64decode(isi + "=" * (-len(isi) % 4)))["accountId"]


def ringkas(d):
    """Body ringkas: daftar dipotong ke 3 isi, teks ke 300 karakter."""
    if isinstance(d, dict):
        return {k: ringkas(v) for k, v in d.items()}
    if isinstance(d, list):
        return [ringkas(v) for v in d[:3]] + ([f"... total {len(d)}"] if len(d) > 3 else [])
    return d[:300] + "..." if isinstance(d, str) and len(d) > 300 else d


def call(langkah, peran, method, path, body=None, params=None, catatan=""):
    """Satu request ke API E-5, dicatat di log UAT-nya. Mengembalikan (status, body)."""
    import requests
    headers = {"Accept": "application/json"}
    if peran:
        headers["Authorization"] = "Bearer " + token(peran)
    r = requests.request(method, API + path, json=body, params=params, headers=headers, timeout=60)
    try:
        data = r.json()
    except ValueError:
        data = r.text[:300]
    uat = langkah[:6]
    LOGS.setdefault(uat, []).append({
        "langkah": langkah, "waktu": now(), "versi": VERSI, "peran": peran or "(tanpa token)",
        "akun": AKUN.get(peran), "authorization": "Bearer eyJ***" if peran else None,
        "request": f"{method} /api/v1{path}", "query": params, "body": body,
        "status": r.status_code, "xRequestId": r.headers.get("X-Request-Id"),
        "respons": ringkas(data), "catatan": catatan,
    })
    simpan(f"{uat}_api-log.json", LOGS[uat])
    return r.status_code, data


def kode(data):
    return data.get("code", "") if isinstance(data, dict) else ""


def change_log(langkah, peran="TL"):
    status, data = call(langkah, peran, "GET", f"/projects/{PROYEK}/change-log", catatan="pemeriksaan data")
    if status != 200:
        raise RuntimeError(f"change-log HTTP {status} {kode(data)}")
    return {i["changeRequestId"]: i for i in data}


def mom_final():
    """MoM FINAL dari rapat resmi UAT; bila belum ada dibuat lewat API (PM, TW, TL)."""
    L = "UAT-03_00"
    status, rapat = call(L, "PM", "GET", f"/projects/{PROYEK}/meetings", catatan="cari MoM FINAL")
    if status != 200:
        raise RuntimeError(f"Daftar rapat HTTP {status} {kode(rapat)}")
    final = [m for m in rapat if m.get("momStatus") == "FINAL" and m["title"] == RAPAT_UAT]
    if final:
        m = max(final, key=lambda x: x["scheduledAt"])
        return m["momId"]

    def harus(status_harap, *args, **kw):
        s, d = call(L, *args, **kw)
        if s != status_harap:
            raise RuntimeError(f"Menyiapkan MoM: {args[1]} {args[2]} HTTP {s} {kode(d)}")
        return d

    tanggal = datetime(2026, 12, 22, 9, 0, tzinfo=WIB)
    m = harus(201, "PM", "POST", f"/projects/{PROYEK}/meetings", {
        "title": RAPAT_UAT, "scheduledAt": tanggal.isoformat(),
        "location": "Ruang Rapat 2",
        "participants": [{"participantType": "INTERNAL", "accountId": account_id(p)} for p in ("PM", "TL", "TW")]})
    harus(200, "PM", "PATCH", f"/meetings/{m['meetingId']}/status", {"status": "DONE"})
    mom = harus(201, "TW", "POST", f"/meetings/{m['meetingId']}/mom", {
        "meetingDate": tanggal.date().isoformat(), "discussion": "Pembahasan uji UAT minggu 12.",
        "decision": "Perubahan dicatat sebagai change request.", "changeSummary": "Dua permintaan perubahan.",
        "attendance": [], "actionItems": []})
    harus(200, "TW", "PATCH", f"/moms/{mom['momId']}/status", {"status": "IN_REVIEW"})
    harus(200, "TL", "PATCH", f"/moms/{mom['momId']}/status", {"status": "FINAL"})
    temuan("mom", f"UAT-03 diuji ulang dengan data yang disiapkan lewat API E-5: \"{RAPAT_UAT}\" (22 Des 2026) dibuat PM, MoM ditulis TW dan difinalkan TL. Rapat `{m['meetingId']}`, MoM `{mom['momId']}`; langkahnya tercatat sebagai UAT-03_00 di `UAT-03_api-log.json`.")
    return mom["momId"]


def uat06():
    LOG = "UAT-06_api-log.json"
    valid = {"periodStart": "2026-12-01", "periodEnd": "2026-12-31"}
    path = "/projects/{}/control-data".format

    def periksa(kid, harap, kode_harap, *args, **kw):
        def jalan():
            s, d = call(kid, *args, **kw)
            isi = f", riskIssues {len(d['riskIssues'])}, changeLog {len(d['changeLog'])}" if s == 200 and isinstance(d, dict) and "changeLog" in d else ""
            benar = s == harap and (kode(d) == kode_harap if kode_harap else bool(isi))
            pesan = d.get("message", "") if isinstance(d, dict) else ""
            catat(kid, benar, f"HTTP {s} {kode(d)}{isi}{' · ' + pesan if pesan else ''}".strip(), [LOG])
        kasus(kid, jalan)

    periksa("UAT-06_01", 200, None, "PM", "GET", path(PROYEK), params=valid)
    periksa("UAT-06_02", 400, "INVALID_PERIOD", "PM", "GET", path(PROYEK), params={"periodStart": "2026-12-31", "periodEnd": "2026-12-01"})

    def bukan_anggota():
        proyek = cari_bukan_anggota(path, valid)
        periksa("UAT-06_03", 403, "FORBIDDEN", "PM", "GET", path(proyek), params=valid, catatan=f"proyek {proyek}")
    kasus("UAT-06_03", bukan_anggota)

    periksa("UAT-06_04", 401, "UNAUTHORIZED", None, "GET", path(PROYEK), params=valid)
    periksa("UAT-06_05", 404, "PROJECT_NOT_FOUND", "PM", "GET", path(TIDAK_ADA), params=valid)


def cari_bukan_anggota(path, params):
    """...4004 bila memang bukan milik PM. Bila tidak, dicatat dan dicari proyek D-1 lain."""
    import requests
    s, d = call("UAT-06_03a", "PM", "GET", path(BUKAN_ANGGOTA), params=params, catatan="pemeriksaan proyek ...4004")
    if s == 403:
        temuan("bukan-anggota", None)
        return BUKAN_ANGGOTA
    sebab = {200: "pm.uji ternyata terdaftar sebagai anggota di storage/app/project_members.json",
             404: "proyek tidak ada di D-1"}.get(s, kode(d))
    r = requests.get(D1 + "/projects", params={"limit": 100}, headers={"Authorization": "Bearer " + token("PM")}, timeout=15)
    r.raise_for_status()
    with open(os.path.join(ROOT, "storage", "app", "project_members.json"), encoding="utf-8") as f:
        anggota = json.load(f)
    pm = account_id("PM")
    lain = [p["projectId"] for p in r.json()["data"] if pm not in anggota.get(p["projectId"], [])]
    if not lain:
        raise RuntimeError(f"...4004 menjawab {s} ({sebab}) dan tidak ada proyek D-1 lain di luar keanggotaan pm.uji")
    temuan("bukan-anggota", f"Proyek ...4004 menjawab HTTP {s}, bukan 403: {sebab}. UAT-06_03 memakai proyek D-1 lain, `{lain[0]}`.")
    return lain[0]


def hidup(url):
    import requests
    try:
        requests.get(url, timeout=8)
        return True
    except requests.RequestException:
        return False


def cek():
    """Berhenti sebelum uji bila lingkungan salah, supaya tidak menghasilkan bukti yang menyesatkan."""
    masalah = [f"{n} tidak menjawab di {u}" for n, u in
               [("F-1", F1), ("D-1", D1 + "/projects"), ("E-3", E3), ("E-4", E4), ("E-5", BASE + "/login")] if not hidup(u)]
    if not masalah:
        import requests
        r = requests.get(API + "/projects", headers={"Authorization": "Bearer " + token("PM"), "Accept": "application/json"}, timeout=60)
        if r.status_code != 200:
            masalah.append(f"E-5 tidak dapat membaca proyek (HTTP {r.status_code}: {r.text[:200]}). "
                           "Bila D-1 menolak kredensial, kosongkan D1_TOKEN di .env lalu nyalakan ulang E-5.")
        elif PROYEK not in r.text:
            masalah.append("Proyek ...4567 tidak ada di daftar proyek pm.uji")
    for m in masalah:
        print("MASALAH:", m)
    if masalah:
        sys.exit(1)
    print("Lingkungan siap. Versi", VERSI)


def sel(teks):
    return str(teks).replace("|", "\\|").replace("\n", " ")


def laporan():
    data = baca("hasil.json", {"kasus": {}, "temuan": {}})
    hasil = data["kasus"]
    lulus = sum(1 for k in KASUS if hasil.get(k[0], {}).get("lulus"))
    gagal = sum(1 for k in KASUS if k[0] in hasil and not hasil[k[0]]["lulus"])
    waktu = sorted(h["waktu"] for h in hasil.values())
    rentang = f"{waktu[0]} s.d. {waktu[-1]}" if waktu else "belum dijalankan"
    versi = ", ".join(sorted({h["sha"] for h in hasil.values()})) or SHA
    kepala = [
        "**Repositori:** `https://github.com/aryahanif/PPL_E5_2026`  ",
        "**Versi uji:** diuji pada working tree yang identik dengan commit `0bec50b` (branch `fabregas`). "
        "Commit itu dibuat setelah uji, jadi stempel gambar, log, dan kolom SHA masih berakhiran `-dirty`.  ",
        "**Mode:** E-5 lokal; F-1, D-1, E-3, E-4 = **LIVE** (tertulis di footer tiap tangkapan layar). Database dipakai apa adanya, tanpa reset.  ",
        "**Browser:** UAT-07 dan UAT-05 memakai Chromium Playwright; uji ulang UAT-03 memakai Microsoft Edge. UAT-06 adalah uji API tanpa browser.  ",
        "**Versi D-1:** PostgreSQL, branch `main` SHA `66a2086`.  ",
        f"**Waktu uji:** {rentang}.  ",
        "**PIC:** Muhammad Fabregas Garda Samudra. Token disamarkan menjadi `Bearer eyJ***`; password tidak disimpan.", ""]

    t = ["# UAT E-5 minggu 12: integrasi", ""] + kepala + [
        f"**Ringkasan:** {len(KASUS)} kasus: {lulus} Lulus, {gagal} Gagal, {len(KASUS) - lulus - gagal} belum dijalankan. Indeks bukti: [INDEKS.md](INDEKS.md).", "",
        "Berkas ini disusun oleh `uat_api.py --laporan`; suntingan manual akan tertimpa.", "",
        "**Alur:** UAT-07 login, UAT-05 indikator (termasuk E-4 dimatikan), UAT-06 control-data, lalu UAT-03 change request.", ""]
    for uat, judul in JUDUL.items():
        t += [f"## {uat} {judul}", "", "| ID | Kasus | Langkah | Harapan | Aktual | Hasil | Waktu (WIB) | Bukti |", "|---|---|---|---|---|---|---|---|"]
        for kid, nama, langkah, harap in (k for k in KASUS if k[0].startswith(uat)):
            h = hasil.get(kid)
            bukti = "<br>".join(f"[{b}](uat/{b})" for b in h["bukti"]) if h and h["bukti"] else "—"
            t.append(f"| {kid} | {nama} | {sel(langkah)} | {sel(harap)} | {sel(h['aktual']) if h else '—'} | "
                     f"{('Lulus' if h['lulus'] else '**Gagal**') if h else 'Belum dijalankan'} | {h['waktu'] if h else '—'} | {bukti} |")
        t.append("")
    t += ["## Temuan", ""]
    daftar = [f"- **{k[0]} {k[1]} (Gagal):** harapan: {k[3]}. Aktual: {hasil[k[0]]['aktual']}" for k in KASUS if k[0] in hasil and not hasil[k[0]]["lulus"]]
    daftar += [f"- {v}" for v in data["temuan"].values()]
    t += daftar or ["Tidak ada." if hasil else "Uji belum dijalankan."]

    i = ["# Indeks bukti minggu 12 (UAT integrasi)", ""] + kepala + [
        "| ID bukti | Path | UAT | Bagian yang diperiksa | Waktu (WIB) | SHA |", "|---|---|---|---|---|---|"]
    baris = [(f"skrip/{s}", "semua", b, "—", versi) for s, b in
             [("jalankan_uat.ps1", "Menjalankan pemeriksaan awal, uji API, dan uji UI"), ("uat_api.py", "Uji API, log, dan penyusun laporan"), ("uat_ui.py", "Uji UI dan tangkapan layar")]]
    berkas = {}
    for kid, nama, _, _ in KASUS:
        for b in hasil.get(kid, {}).get("bukti", []):
            berkas.setdefault(b, []).append((kid, nama))
    for b, ks in sorted(berkas.items(), key=lambda x: (list(JUDUL).index(x[0][:6]), x[0])):
        akhir = hasil[ks[-1][0]]
        baris.append((f"uat/{b}", ks[0][0][:6], "; ".join(f"{k} {n}" for k, n in ks), akhir["waktu"], akhir["sha"]))
    if hasil:
        baris.append(("uat/hasil.json", "semua", "Hasil per kasus, sumber UAT.md", waktu[-1], versi))
    i += [f"| B-{n:02d} | `bukti/minggu-12/{p}` | {u} | {sel(b)} | {w} | `{s}` |" for n, (p, u, b, w, s) in enumerate(baris, 1)]
    i += ["", "**Catatan sanitasi:** tidak ada token, JWT, atau kata sandi pada berkas di folder ini. Stempel waktu/versi pada dasar gambar ditambahkan oleh `uat_ui.py`; footer aplikasi berasal dari aplikasi."]
    for nama, isi in (("UAT.md", t), ("INDEKS.md", i)):
        with open(os.path.join(DIR, "..", nama), "w", encoding="utf-8", newline="\n") as f:
            f.write("\n".join(isi) + "\n")
    print(f"UAT.md dan INDEKS.md disusun: {lulus} Lulus, {gagal} Gagal, {len(KASUS) - lulus - gagal} belum dijalankan")


if __name__ == "__main__":
    p = argparse.ArgumentParser()
    p.add_argument("--cek", action="store_true")
    p.add_argument("--laporan", action="store_true")
    a = p.parse_args()
    os.makedirs(OUT, exist_ok=True)
    cek() if a.cek else laporan() if a.laporan else uat06()
