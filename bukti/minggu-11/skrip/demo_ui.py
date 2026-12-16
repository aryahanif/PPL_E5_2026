#!/usr/bin/env python3
"""m11-qa-01: tangkapan layar UI per demo (desktop dan ponsel 390x844) dengan stempel waktu WIB dan versi.

Dijalankan setelah demo_api.py (memakai data yang tercipta di sana: _ids.json).
Stempel di bagian bawah gambar ditambahkan oleh skrip ini (bukan bagian aplikasi);
footer aplikasi sendiri (versi E5 dan mode layanan) tetap terlihat pada gambar.
"""
import json
import os
import subprocess
from datetime import datetime, timedelta, timezone

from playwright.sync_api import sync_playwright

BASE = os.environ.get("E5_BASE", "http://127.0.0.1:8000")
OUT = os.environ.get("OUT_DIR", os.path.join(os.path.dirname(__file__), "..", "demo"))
WIB = timezone(timedelta(hours=7))
VERSION = subprocess.run(["git", "describe", "--tags", "--always"], capture_output=True, text=True).stdout.strip()

P14 = "019a0000-d101-7000-8000-000000000014"
ACC = {"PM": "019a0000-f101-7000-8000-000000000007", "TL": "019a0000-f101-7000-8000-000000000042",
       "TW": "019a0000-f101-7000-8000-000000000091"}
M_DONE = "019a0001-1111-7111-8111-000000000003"
AI_TW = "019a0001-3333-7333-8333-000000000003"
AI_PM = "019a0001-3333-7333-8333-000000000001"
CR_SEED = "019a0001-6666-7666-8666-000000000001"
ISSUE_PM = "019a0001-5555-7555-8555-000000000002"
IDS = json.load(open(os.path.join(OUT, "_ids.json")))
LOG = []


def stamp_js(label):
    t = datetime.now(WIB).strftime("%d %b %Y %H:%M:%S") + " WIB"
    return ("(() => {const d=document.createElement('div');"
            "d.style.cssText='margin:0;padding:8px 14px;background:#111;color:#fff;font:12px monospace;';"
            f"d.textContent={json.dumps(f'{label} | {t} | E5 {VERSION}')};document.body.appendChild(d);}})()")


def login(browser, role, mobile=False):
    ctx = browser.new_context(viewport={"width": 390, "height": 844} if mobile else {"width": 1366, "height": 900},
                              device_scale_factor=1, is_mobile=mobile, has_touch=mobile)
    page = ctx.new_page()
    page.goto(BASE + "/dev-login")
    page.check(f'input[name="accountId"][value="{ACC[role]}"]')
    page.click('button[type="submit"]')
    page.wait_for_load_state("networkidle")
    return ctx, page


PROBE = """() => ({
  tombolUbahStatus: document.querySelectorAll('form[action$="/status"] button[name="status"]').length,
  formAnalisis: document.querySelectorAll('form[action$="/analysis"]').length,
  formKeputusan: document.querySelectorAll('form[action$="/decision"]').length,
  formSimpanRisiko: document.querySelectorAll('form[action*="/risk-issues"] button[type="submit"]').length,
  pesanKunci: Array.from(document.querySelectorAll('.alert.info')).map(e => e.textContent.trim()).filter(t => t.length < 140),
  pesanGalat: Array.from(document.querySelectorAll('.field-error, .alert.danger')).map(e => e.textContent.trim()),
  melebihiLayar: document.documentElement.scrollWidth > document.documentElement.clientWidth,
  lebarDokumen: document.documentElement.scrollWidth,
  lebarLayar: document.documentElement.clientWidth
})"""


def shot(page, demo, name, role, path, note, mobile=False, action=None):
    resp = page.goto(BASE + path)
    page.wait_for_load_state("networkidle")
    if action:
        action(page)
        page.wait_for_load_state("networkidle")
    dom = page.evaluate(PROBE)
    final_url = page.url.replace(BASE, "")
    fname = f"{demo}_{name}.png"
    page.evaluate(stamp_js(f"{demo} {name} | peran {role} | {path}" + (" | ponsel 390x844" if mobile else "")))
    page.screenshot(path=os.path.join(OUT, fname), full_page=True)
    LOG.append({"demo": demo, "berkas": fname, "peran": role, "url": path, "statusHttp": resp.status if resp else None,
                "urlAkhir": final_url, "dialihkan": final_url.split("?")[0] != path, "dom": dom,
                "ponsel": mobile, "waktu": datetime.now(WIB).strftime("%Y-%m-%d %H:%M:%S WIB"), "versi": VERSION,
                "catatan": note})
    print(f"{fname:42} {role:3} {path[:60]:60} HTTP {resp.status if resp else '-'}  {note}")


def submit_empty(page):
    page.click('button[type="submit"].primary')


def main():
    mid = IDS.get("momDemo01"); cid = IDS.get("crDemo03")
    with sync_playwright() as p:
        b = p.chromium.launch()
        pm, pm_page = login(b, "PM"); tl, tl_page = login(b, "TL"); tw, tw_page = login(b, "TW")

        # DEMO-01
        shot(pm_page, "DEMO-01", "pm-daftar-rapat", "PM", f"/projects/{P14}/meetings", "rapat baru tampil di daftar")
        shot(tw_page, "DEMO-01", "tw-buat-rapat-ditolak", "TW", f"/projects/{P14}/meetings/create", "TW membuka form jadwal rapat")
        shot(tl_page, "DEMO-01", "tl-buat-mom-ditolak", "TL", f"/meetings/{M_DONE}/mom/create", "TL membuka form MoM")
        shot(tl_page, "DEMO-01", "tl-mom-final", "TL", f"/moms/{mid}", "MoM FINAL tertaut ke rapat asal")
        shot(tw_page, "DEMO-01", "tw-edit-mom-final-ditolak", "TW", f"/moms/{mid}/edit", "TW mengedit MoM FINAL")

        # DEMO-02
        shot(tw_page, "DEMO-02", "tw-action-item-milik-sendiri", "TW", f"/projects/{P14}/action-items", "daftar tindak lanjut TW")
        shot(pm_page, "DEMO-02", "pm-item-milik-sendiri", "PM", f"/action-items/{AI_PM}", "PIC melihat tombol ubah status (item TODO)")
        shot(tl_page, "DEMO-02", "tl-item-milik-pm", "TL", f"/action-items/{AI_PM}", "bukan PIC: tombol ubah status tidak ada (item TODO)")
        shot(pm_page, "DEMO-02", "pm-daftar-overdue", "PM", f"/projects/{P14}/action-items", "penanda overdue pada daftar PM")

        # DEMO-03
        shot(pm_page, "DEMO-03", "pm-cr-approved", "PM", f"/change-requests/{cid}", "CR APPROVED, tertaut MoM/baseline/tugas")
        shot(pm_page, "DEMO-03", "pm-daftar-cr", "PM", f"/projects/{P14}/change-requests", "daftar CR dan change log")
        shot(tw_page, "DEMO-03", "tw-catat-cr-ditolak", "TW", f"/projects/{P14}/change-requests/create", "TW membuka form CR")
        shot(tw_page, "DEMO-03", "tw-cr-menunggu-analisis", "TW", f"/change-requests/{CR_SEED}", "TW tidak melihat form analisis/keputusan")

        # DEMO-04
        shot(pm_page, "DEMO-04", "pm-ringkasan-indikator", "PM", "/projects", "indikator ON_TRACK dan DELAYED")
        shot(pm_page, "DEMO-04", "pm-daftar-risiko", "PM", f"/projects/{P14}/risk-issues", "risiko baru tampil di daftar")
        shot(pm_page, "DEMO-04", "pm-form-risiko-kosong", "PM", f"/projects/{P14}/risk-issues/create", "simpan tanpa kolom wajib", action=submit_empty)
        shot(tl_page, "DEMO-04", "tl-isu-milik-pm", "TL", f"/risk-issues/{ISSUE_PM}", "TL membuka isu milik PM")
        shot(tl_page, "DEMO-04", "tl-ringkasan-tanpa-indikator", "TL", "/projects", "TL tidak melihat indikator")

        # Ponsel 390x844: satu tindakan per fitur (DEMO-05 API only, tanpa UI)
        for role, demo, name, path, note in [
            ("PM", "DEMO-01", "ponsel-daftar-rapat", f"/projects/{P14}/meetings", "daftar rapat di ponsel"),
            ("TW", "DEMO-02", "ponsel-action-item", f"/action-items/{AI_TW}", "detail action item di ponsel"),
            ("PM", "DEMO-03", "ponsel-cr", f"/change-requests/{cid}", "detail CR di ponsel"),
            ("PM", "DEMO-04", "ponsel-risiko", f"/projects/{P14}/risk-issues", "daftar risiko di ponsel"),
            ("PM", "DEMO-04", "ponsel-ringkasan-indikator", "/projects", "ringkasan proyek + indikator di ponsel"),
        ]:
            ctx, page = login(b, role, mobile=True)
            shot(page, demo, name, role, path, note, mobile=True)
            ctx.close()
        b.close()
    json.dump(LOG, open(os.path.join(OUT, "ui-log.json"), "w"), indent=2, ensure_ascii=False)


if __name__ == "__main__":
    main()
