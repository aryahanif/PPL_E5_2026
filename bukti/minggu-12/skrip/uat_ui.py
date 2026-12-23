#!/usr/bin/env python3
"""UAT minggu 12: uji UI desktop 1366x900 dengan login F-1 asli, stempel waktu WIB dan versi git.

  python uat_ui.py --uat 07 05     login dan indikator (meminta E-4 dimatikan lalu dinyalakan)
  python uat_ui.py --uat 03        CR ke change log (UI, dengan pemeriksaan API)

Tiap uji UAT-03 mencatat dua CR baru. Stempel di dasar gambar ditambahkan skrip ini, bukan aplikasi.
"""
import argparse
import os
import re
from datetime import datetime

from playwright.sync_api import sync_playwright

import uat_api as u

P = f"/projects/{u.PROYEK}"
PERAN = {"PM": "Project Manager", "TL": "Technical Lead", "TW": "Technical Writer"}
LOG3 = "UAT-03_api-log.json"


def luncurkan(p):
    """Chromium bawaan Playwright; bila tidak terpasang, Microsoft Edge di laptop."""
    if os.path.exists(p.chromium.executable_path):
        return p.chromium.launch()
    return p.chromium.launch(channel="msedge")


def shot(page, nama, peran):
    t = datetime.now(u.WIB).strftime("%d %b %Y %H:%M:%S") + " WIB"
    teks = f"{nama} | {u.AKUN[peran]} ({peran}) | {page.url.replace(u.BASE, '')} | {t} | E5 {u.VERSI}"
    page.evaluate("""t => {const d=document.createElement('div');
        d.style.cssText='margin:0;padding:8px 14px;background:#111;color:#fff;font:12px monospace;';
        d.textContent=t;document.body.appendChild(d);}""", teks)
    page.screenshot(path=os.path.join(u.OUT, nama + ".png"), full_page=True)
    return nama + ".png"


def buka(page, path):
    r = page.goto(u.BASE + path)
    page.wait_for_load_state("networkidle")
    return r.status


def isi(page):
    return re.sub(r"\s+", " ", page.locator("main").inner_text())


def masuk(browser, peran):
    page = browser.new_context(viewport={"width": 1366, "height": 900}).new_page()
    page.set_default_timeout(60000)
    buka(page, "/login")
    page.fill("#emailOrUsername", u.AKUN[peran])
    page.fill("#password", u.password())
    page.click("form[action='/login'] button[type=submit]")
    page.wait_for_load_state("networkidle")
    return page


class Sesi:
    """Satu login per peran, dipakai ulang (F-1 login E-5 dibatasi 5 kali per menit)."""

    def __init__(self, browser):
        self.browser, self.pages = browser, {}

    def __getitem__(self, peran):
        if peran not in self.pages:
            page = masuk(self.browser, peran)
            if "/login" in page.url:
                raise RuntimeError(f"Login {u.AKUN[peran]} gagal: {isi(page)[:150]}")
            self.pages[peran] = page
        return self.pages[peran]


def uat07(sesi):
    for no, peran in (("01", "PM"), ("02", "TL"), ("03", "TW")):
        def jalan():
            page = sesi[peran]
            saya = re.sub(r"\s+", " ", page.locator(".sidebar .me").inner_text())
            f = shot(page, f"UAT-07_{no}_{peran.lower()}-masuk", peran)
            u.catat(f"UAT-07_{no}", PERAN[peran] in saya and page.url.endswith("/projects"), f"Masuk ke {page.url.replace(u.BASE, '')}; sidebar: {saya}", [f])
        u.kasus(f"UAT-07_{no}", jalan)

    def employee():
        page = masuk(sesi.browser, "EMPLOYEE")
        alert = page.locator(".alert.danger")
        pesan = alert.first.inner_text().strip() if alert.count() else "(tidak ada pesan)"
        f = shot(page, "UAT-07_04_employee-ditolak", "EMPLOYEE")
        u.catat("UAT-07_04", "/login" in page.url and "Akun ini tidak memiliki akses ke E-5" in pesan, f"Halaman {page.url.replace(u.BASE, '')}; pesan: {pesan}", [f])
    u.kasus("UAT-07_04", employee)


def buka_indikator(page):
    """Rincian indikator ada di halaman detail; pada versi tanpa halaman itu, di kartu /projects."""
    if buka(page, P) == 404:
        buka(page, "/projects")
    return isi(page)


def uat05(sesi):
    def pm():
        teks = buka_indikator(sesi["PM"])
        f = shot(sesi["PM"], "UAT-05_01_pm-lihat-indikator", "PM")
        hasil = re.search(r"ON_TRACK|DELAYED|Belum lengkap", teks)
        rinci = re.findall(r"(?:Target|Progres): E-\d \(\w+\) · [\d.]+%|diperbarui [^W]+WIB|(?:Target|Progres) E-\d tidak tersedia \(\d+\)", teks)
        lulus = bool(hasil) and hasil[0] != "Belum lengkap" and "E-3 (live)" in teks and "E-4 (live)" in teks and "diperbarui" in teks
        u.catat("UAT-05_01", lulus, f"Badge {hasil[0] if hasil else 'tidak ada'}; {'; '.join(rinci) or 'tanpa rincian sumber'}", [f])
    u.kasus("UAT-05_01", pm)

    for no, peran in (("02", "TL"), ("03", "TW")):
        def lain():
            teks = buka_indikator(sesi[peran])
            f = shot(sesi[peran], f"UAT-05_{no}_{peran.lower()}-tanpa-indikator", peran)
            bocor = re.findall(r"ON_TRACK|DELAYED|Belum lengkap|E-[34] \(live\)", teks)
            terbuka = "Proyek" in teks and "Status HTTP" not in teks  # bukan halaman galat
            u.catat(f"UAT-05_{no}", terbuka and not bocor, "Halaman terbuka, indikator tidak tampil" if terbuka and not bocor else f"Terlihat: {bocor}" if terbuka else teks[:200], [f])
        u.kasus(f"UAT-05_{no}", lain)

    def e4_mati():
        input("\n>>> Matikan server E-4 (port 8002), lalu tekan Enter setelah E-4 dimatikan... ")
        while u.hidup(u.E4):
            input(">>> E-4 masih menjawab. Matikan dulu, lalu tekan Enter... ")
        teks = buka_indikator(sesi["PM"])
        f = shot(sesi["PM"], "UAT-05_04_e4-mati", "PM")
        ada = re.search(r"Progres E-4 tidak tersedia( \(\d+\))?", teks)
        u.catat("UAT-05_04", bool(ada) and "Belum lengkap" in teks and not re.search("ON_TRACK|DELAYED", teks),
                f"{ada[0] if ada else 'Pesan E-4 tidak ada'}; badge {'Belum lengkap' if 'Belum lengkap' in teks else 'lain'}", [f])
    try:
        u.kasus("UAT-05_04", e4_mati)
    finally:
        input("\n>>> Nyalakan lagi server E-4, lalu tekan Enter... ")
        while not u.hidup(u.E4):
            input(">>> E-4 belum menjawab. Tunggu sampai menyala, lalu tekan Enter... ")


def pilih(page, nilai):
    page.locator("label.choice", has=page.locator(f"input[value='{nilai}']")).click()


def kirim(page, akhiran):
    page.click(f"form[action$='{akhiran}'] button[type=submit]")
    page.wait_for_load_state("networkidle")


def buat_cr(page, mom, deskripsi, jenis):
    status = buka(page, f"{P}/change-requests/create?momId={mom}")
    if status != 200:
        raise RuntimeError(f"Form CR HTTP {status}")
    page.select_option("#momId", mom)
    page.fill("#changeDescription", deskripsi)
    pilih(page, jenis)
    page.select_option("#source", "USER")
    page.select_option("#isFormalCr", "1")
    kirim(page, "/change-requests")
    cocok = re.search(r"/change-requests/([0-9a-f-]{36})$", page.url)
    if not cocok:
        raise RuntimeError(f"CR tidak tersimpan: {isi(page)[:200]}")
    return cocok[1]


def analisis(page, cid, dampak, tipe_baseline):
    """Isi analisis dengan pilihan nyata dari E-3 dan E-4. Mengembalikan catatan bila pilihan kosong."""
    buka(page, f"/change-requests/{cid}")
    opsi = page.locator("#baselineItemId option").evaluate_all("o => o.filter(x => x.value).map(x => [x.value, x.textContent])")
    tugas = page.locator("input[name='affectedTaskIds[]']")
    kurang = [n for n, ada in (("pilihan baseline E-3", opsi), ("task E-4", tugas.count())) if not ada]
    page.fill("#impact", dampak)
    if opsi:
        page.select_option("#baselineItemId", next((v for v, t in opsi if f"({tipe_baseline})" in t), opsi[0][0]))
    if tugas.count():
        page.locator("label.choice", has=page.locator("input[name='affectedTaskIds[]']")).first.click()
    if page.locator("form[action$='/analysis'] button[type=submit]").is_disabled():
        raise RuntimeError(f"Analisis tidak dapat disimpan; tidak tersedia: {', '.join(kurang) or isi(page)[:200]}")
    kirim(page, "/analysis")
    return kurang


def catat_cr(kid, langkah, cid, harap, berkas, kurang=()):
    """Status dan isi CR dibaca ulang lewat API, bukan hanya dari layar."""
    cr = u.change_log(langkah).get(cid)
    if not cr:
        return u.catat(kid, False, f"CR {cid} tidak ada di change log", [berkas, LOG3])
    lulus = cr["status"] == harap
    teks = f"Status {cr['status']}"
    if harap != "PENDING_ANALYSIS":
        lulus = lulus and bool(cr["baselineItemId"]) and bool(cr["affectedTaskIds"])
        teks += f"; baseline {cr['baselineItemId'] or 'kosong'}; task {', '.join(cr['affectedTaskIds']) or 'kosong'}"
    if harap in ("APPROVED", "REJECTED"):
        lulus = lulus and bool(cr["decisionNote"]) and bool(cr["decidedBy"])
        teks += f"; alasan: {cr['decisionNote']}"
    if kurang:
        teks += f"; tidak tersedia: {', '.join(kurang)}"
    u.catat(kid, lulus, teks, [berkas, LOG3])


def putuskan(page, cid, nilai, alasan):
    buka(page, f"/change-requests/{cid}")
    pilih(page, nilai)
    page.fill("#decisionNote", alasan)
    kirim(page, "/decision")


def butuh(nilai, apa):
    if not nilai:
        raise RuntimeError(f"Dilewati: {apa} tidak tersedia dari langkah sebelumnya")
    return nilai


def uat03(sesi):
    try:
        mom = u.mom_final()
    except Exception as e:  # noqa: BLE001
        for k in (k for k in u.KASUS if k[0].startswith("UAT-03")):
            u.catat(k[0], False, f"Tidak dapat dijalankan: MoM FINAL tidak tersedia ({str(e)[:150]})", [LOG3] if u.LOGS.get("UAT-03") else [])
        return
    cap = datetime.now(u.WIB).strftime("%d/%m %H:%M")
    cr = {}
    baru = {"momId": mom, "changeDescription": "Percobaan TW (harus ditolak)", "source": "USER", "changeType": "TASK", "isFormalCr": True}

    def tw_catat():
        sebelum = set(u.change_log("UAT-03_07"))
        http = buka(sesi["TW"], f"{P}/change-requests/create")
        f = shot(sesi["TW"], "UAT-03_07_tw-catat-ditolak", "TW")
        s, d = u.call("UAT-03_07", "TW", "POST", "/change-requests", baru)
        tetap = sebelum == set(u.change_log("UAT-03_07"))
        u.catat("UAT-03_07", http == 403 and s == 403 and tetap, f"UI HTTP {http}; API HTTP {s} {u.kode(d)} \"{d.get('message')}\"; jumlah CR {'tetap' if tetap else 'BERUBAH'}", [f, LOG3])
    u.kasus("UAT-03_07", tw_catat)

    def a_buat():
        cr["A"] = buat_cr(sesi["TL"], mom, f"CR-A UAT minggu 12 ({cap}): tambah ekspor laporan settlement ke Excel", "SCOPE")
        catat_cr("UAT-03_01", "UAT-03_01", cr["A"], "PENDING_ANALYSIS", shot(sesi["TL"], "UAT-03_01_cr-a-dibuat", "TL"))
    u.kasus("UAT-03_01", a_buat)

    def ditolak(kid, nama, peran, aksi, body, status_tetap):
        """Peran tanpa hak: form tidak ada di UI, API 403, dan status CR tidak berubah."""
        cid = butuh(cr.get("A"), "CR-A")
        awal = u.change_log(kid)[cid]["status"]
        butuh(awal == status_tetap, f"CR-A berstatus {status_tetap} (sekarang {awal})")
        http = buka(sesi[peran], f"/change-requests/{cid}")
        form = sesi[peran].locator(f"form[action$='/{aksi}']").count()
        f = shot(sesi[peran], nama, peran)
        s, d = u.call(kid, peran, "PATCH", f"/change-requests/{cid}/{aksi}", body)
        akhir = u.change_log(kid)[cid]["status"]
        u.catat(kid, http == 200 and form == 0 and s == 403 and akhir == status_tetap,
                f"UI HTTP {http}, form {'tidak ada' if not form else 'ADA'}; API HTTP {s} {u.kode(d)} \"{d.get('message')}\"; status {akhir}", [f, LOG3])

    u.kasus("UAT-03_09", lambda: ditolak("UAT-03_09", "UAT-03_09_pm-analisis-ditolak", "PM", "analysis",
                                         {"impact": "Percobaan PM (harus ditolak)", "affectedTaskIds": []}, "PENDING_ANALYSIS"))

    def a_analisis():
        cid = butuh(cr.get("A"), "CR-A")
        kurang = analisis(sesi["TL"], cid, "Menambah satu layar ekspor; estimasi 3 hari kerja.", "SCOPE")
        catat_cr("UAT-03_02", "UAT-03_02", cid, "ANALYZED", shot(sesi["TL"], "UAT-03_02_cr-a-analisis", "TL"), kurang)
    u.kasus("UAT-03_02", a_analisis)

    u.kasus("UAT-03_08", lambda: ditolak("UAT-03_08", "UAT-03_08_tw-putuskan-ditolak", "TW", "decision",
                                         {"decision": "APPROVED", "decisionNote": "Percobaan TW (harus ditolak)"}, "ANALYZED"))

    def tanpa_alasan():
        cid = butuh(cr.get("A"), "CR-A")
        putuskan(sesi["PM"], cid, "APPROVED", "")
        galat = sesi["PM"].locator(".field-error")
        pesan = galat.first.inner_text().strip() if galat.count() else "(tidak ada pesan)"
        f = shot(sesi["PM"], "UAT-03_10_keputusan-tanpa-alasan", "PM")
        s, d = u.call("UAT-03_10", "PM", "PATCH", f"/change-requests/{cid}/decision", {"decision": "APPROVED"})
        akhir = u.change_log("UAT-03_10")[cid]["status"]
        u.catat("UAT-03_10", "Alasan keputusan wajib diisi" in pesan and s == 400 and akhir == "ANALYZED",
                f"UI: {pesan}; API HTTP {s} {u.kode(d)} \"{d.get('message')}\"; status {akhir}", [f, LOG3])
    u.kasus("UAT-03_10", tanpa_alasan)

    def a_setuju():
        cid = butuh(cr.get("A"), "CR-A")
        putuskan(sesi["PM"], cid, "APPROVED", "Disetujui: dampak kecil dan dibutuhkan klien.")
        catat_cr("UAT-03_03", "UAT-03_03", cid, "APPROVED", shot(sesi["PM"], "UAT-03_03_cr-a-disetujui", "PM"))
    u.kasus("UAT-03_03", a_setuju)

    def b_analisis():
        cr["B"] = buat_cr(sesi["TL"], mom, f"CR-B UAT minggu 12 ({cap}): ganti pustaka grafik dashboard", "TASK")
        kurang = analisis(sesi["TL"], cr["B"], "Mengubah semua grafik; estimasi 10 hari kerja.", "DELIVERABLE")
        catat_cr("UAT-03_04", "UAT-03_04", cr["B"], "ANALYZED", shot(sesi["TL"], "UAT-03_04_cr-b-analisis", "TL"), kurang)
    u.kasus("UAT-03_04", b_analisis)

    def b_tolak():
        cid = butuh(cr.get("B"), "CR-B")
        putuskan(sesi["TL"], cid, "REJECTED", "Ditolak: biaya tidak sebanding dengan manfaat.")
        catat_cr("UAT-03_05", "UAT-03_05", cid, "REJECTED", shot(sesi["TL"], "UAT-03_05_cr-b-ditolak", "TL"))
    u.kasus("UAT-03_05", b_tolak)

    def log_perubahan():
        data = u.change_log("UAT-03_06", "PM")
        dua = {k: data.get(v) for k, v in cr.items()}
        u.simpan("UAT-03_06_change-log.json", {"waktu": u.now(), "versi": u.VERSI, "request": f"GET /api/v1{P}/change-log",
                                               "akun": u.AKUN["PM"], "authorization": "Bearer eyJ***", "status": 200, "jumlah": len(data), "crUat": dua})
        buka(sesi["PM"], f"{P}/change-requests")
        f = shot(sesi["PM"], "UAT-03_06_change-log", "PM")
        st = {k: (v or {}).get("status", "tidak ada") for k, v in dua.items()}
        u.catat("UAT-03_06", st == {"A": "APPROVED", "B": "REJECTED"},
                f"HTTP 200, {len(data)} entri; CR-A {st.get('A', 'tidak dibuat')}, CR-B {st.get('B', 'tidak dibuat')}", [f, "UAT-03_06_change-log.json"])
    u.kasus("UAT-03_06", log_perubahan)


if __name__ == "__main__":
    a = argparse.ArgumentParser()
    a.add_argument("--uat", nargs="+", choices=["07", "05", "03"], default=["07", "05", "03"])
    pilihan = a.parse_args().uat
    os.makedirs(u.OUT, exist_ok=True)
    with sync_playwright() as p:
        browser = luncurkan(p)
        sesi = Sesi(browser)
        for kode, uji in (("07", uat07), ("05", uat05), ("03", uat03)):
            if kode in pilihan:
                uji(sesi)
        browser.close()
