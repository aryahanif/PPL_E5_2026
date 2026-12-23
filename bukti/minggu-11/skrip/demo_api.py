#!/usr/bin/env python3
"""m11-qa-01: jalankan DEMO-01 s.d. DEMO-05 terhadap E-5 (mode mock) dan catat hasil aktual.

Prasyarat: database sudah di-seed `FreshStartSeeder`, server berjalan di E5_BASE
(default http://127.0.0.1:8000). Gunakan jalankan_demo.sh agar reset + server + skrip
berjalan berurutan. Token mock (`mock-<accountId>`) disamarkan pada log.
"""
import json
import os
import sqlite3
import sys
from datetime import datetime, timedelta, timezone

import requests

BASE = os.environ.get("E5_BASE", "http://127.0.0.1:8000")
API = BASE + "/api/v1"
OUT = os.environ.get("OUT_DIR", os.path.join(os.path.dirname(__file__), "..", "demo"))
DB = os.environ.get("E5_DB", "database/e5.sqlite")
WIB = timezone(timedelta(hours=7))

P14 = "019a0000-d101-7000-8000-000000000014"  # ON_TRACK / proyek utama
P16 = "019a0000-d101-7000-8000-000000000016"  # DELAYED
ACC = {
    "PM": "019a0000-f101-7000-8000-000000000007",
    "TL": "019a0000-f101-7000-8000-000000000042",
    "TW": "019a0000-f101-7000-8000-000000000091",
    "TW2": "019a0000-f101-7000-8000-000000000092",  # bukan anggota P14
}
M_DONE_NO_MOM = "019a0001-1111-7111-8111-000000000003"
MOM_KICKOFF = "019a0001-2222-7222-8222-000000000004"
AI = {"PM": "019a0001-3333-7333-8333-000000000001",
      "TL": "019a0001-3333-7333-8333-000000000002",
      "TW": "019a0001-3333-7333-8333-000000000003"}
CR_SEED = "019a0001-6666-7666-8666-000000000001"
RISK_TL = "019a0001-5555-7555-8555-000000000001"   # PIC TL
ISSUE_PM = "019a0001-5555-7555-8555-000000000002"  # PIC PM
BASELINE_ITEM = "019a0000-e301-7000-8000-000000014002"  # Modul laporan (SCOPE)
TASK = "019a0000-e401-7000-8000-000000014002"

LOGS = {}
RESULTS = []


def now():
    return datetime.now(WIB).strftime("%Y-%m-%d %H:%M:%S WIB")


def call(demo, step, role, method, path, body=None, params=None, expect=None, note="", unchanged=None):
    """Satu langkah API. `unchanged` = (fungsi_snapshot, label) untuk membuktikan data tidak berubah."""
    headers = {"Accept": "application/json", "X-Request-Id": f"REQ-{demo}-{step:02d}"}
    if role:
        headers["Authorization"] = "Bearer mock-" + ACC[role]
    before = unchanged[0]() if unchanged else None
    r = requests.request(method, API + path, json=body, params=params, headers=headers, timeout=30)
    after = unchanged[0]() if unchanged else None
    try:
        data = r.json()
    except Exception:
        data = r.text[:300]
    entry = {
        "demo": demo, "step": step, "waktu": now(), "peran": role or "(tanpa token)",
        "request": f"{method} /api/v1{path}", "query": params, "body": body,
        "authorization": ("Bearer mock-***" + role) if role else None,
        "status": r.status_code, "diharapkan": expect,
        "sesuai": (r.status_code == expect) if expect is not None else None,
        "xRequestId": r.headers.get("X-Request-Id"), "xE5Version": r.headers.get("X-E5-Version"),
        "respons": data, "catatan": note,
    }
    if unchanged:
        entry["dataTidakBerubah"] = (before == after)
        entry["pemeriksaanData"] = unchanged[1]
    LOGS.setdefault(demo, []).append(entry)
    flag = "OK " if entry["sesuai"] in (True, None) and entry.get("dataTidakBerubah", True) else "XX "
    print(f"{flag}{demo} #{step:02d} {role or '-':4} {method:6} {path[:62]:62} -> {r.status_code} (harap {expect}) {note}")
    return r, data


def get_json(role, path, params=None):
    r = requests.get(API + path, params=params,
                     headers={"Accept": "application/json", "Authorization": "Bearer mock-" + ACC[role]})
    return r.json() if r.headers.get("content-type", "").startswith("application/json") else r.text


def snap(role, path, params=None, pick=None):
    return lambda: json.dumps(pick(get_json(role, path, params)) if pick else get_json(role, path, params), sort_keys=True)


def write(demo):
    name = {"DEMO-01": "DEMO-01_api-log.json", "DEMO-02": "DEMO-02_api-log.json", "DEMO-03": "DEMO-03_api-log.json",
            "DEMO-04": "DEMO-04_api-log.json", "DEMO-05": "DEMO-05_api-log.json"}[demo]
    with open(os.path.join(OUT, name), "w") as f:
        json.dump(LOGS[demo], f, indent=2, ensure_ascii=False)


def ids(d, key=None):
    items = d[key] if key else d
    return sorted(i["id"] if "id" in i else str(i) for i in items) if isinstance(items, list) else items


def demo01():
    D = "DEMO-01"
    today = datetime.now(WIB).date()
    sched = (datetime.now(WIB) + timedelta(days=4)).replace(hour=9, minute=0, second=0, microsecond=0).isoformat()
    parts = [{"participantType": "INTERNAL", "accountId": ACC[k]} for k in ("PM", "TL", "TW")] + \
            [{"participantType": "CLIENT", "displayName": "Perwakilan Klien"}]
    meetings = snap("PM", f"/projects/{P14}/meetings", pick=lambda d: ids(d, "items") if isinstance(d, dict) and "items" in d else d)
    call(D, 1, "PM", "GET", f"/projects/{P14}/meetings", expect=200, note="daftar rapat awal")
    r, m = call(D, 2, "PM", "POST", f"/projects/{P14}/meetings",
                {"title": "Weekly Meeting Minggu 4 (demo m11)", "scheduledAt": sched, "location": "Ruang Rapat 2",
                 "participants": parts}, expect=201, note="PM menjadwalkan rapat")
    call(D, 3, "PM", "GET", f"/projects/{P14}/meetings", expect=200, note="rapat baru tampil di daftar")
    call(D, 4, "TL", "POST", f"/projects/{P14}/meetings",
         {"title": "Rapat oleh TL", "scheduledAt": sched, "participants": parts}, expect=403,
         note="TL membuat rapat ditolak", unchanged=(meetings, "daftar rapat proyek"))
    call(D, 5, "TW", "POST", f"/projects/{P14}/meetings",
         {"title": "Rapat oleh TW", "scheduledAt": sched, "participants": parts}, expect=403,
         note="TW membuat rapat ditolak", unchanged=(meetings, "daftar rapat proyek"))
    r, mt = call(D, 6, "TW", "GET", f"/meetings/{M_DONE_NO_MOM}", expect=200, note="detail rapat DONE tanpa MoM")
    plist = mt.get("participants", []) if isinstance(mt, dict) else []
    attend = [p["participantId"] for p in plist if p.get("participantType") == "INTERNAL"]
    mom_body = {"meetingDate": str(today), "discussion": "Progres modul login 70%, server uji bermasalah.",
                "decision": "Server uji dipindah ke lingkungan baru.", "changeSummary": None,
                "attendance": attend,
                "actionItems": [{"description": "Siapkan server uji baru", "picAccountId": ACC["TL"],
                                 "dueDate": str(today + timedelta(days=3))}]}
    mom_state = snap("TW", f"/meetings/{M_DONE_NO_MOM}", pick=lambda d: {"momId": d.get("momId"), "momStatus": d.get("momStatus")} if isinstance(d, dict) else d)
    call(D, 7, "PM", "POST", f"/meetings/{M_DONE_NO_MOM}/mom", mom_body, expect=403,
         note="PM menulis MoM ditolak", unchanged=(mom_state, "MoM pada rapat"))
    call(D, 8, "TL", "POST", f"/meetings/{M_DONE_NO_MOM}/mom", mom_body, expect=403,
         note="TL menulis MoM ditolak", unchanged=(mom_state, "MoM pada rapat"))
    bad = dict(mom_body, decision="")
    call(D, 9, "TW", "POST", f"/meetings/{M_DONE_NO_MOM}/mom", bad, expect=400,
         note="keputusan kosong ditolak", unchanged=(mom_state, "MoM pada rapat"))
    bad2 = dict(mom_body); bad2.pop("meetingDate")
    call(D, 10, "TW", "POST", f"/meetings/{M_DONE_NO_MOM}/mom", bad2, expect=400,
         note="tanggal kosong ditolak", unchanged=(mom_state, "MoM pada rapat"))
    r, mom = call(D, 11, "TW", "POST", f"/meetings/{M_DONE_NO_MOM}/mom", mom_body, expect=201, note="TW menyimpan MoM (DRAFT)")
    mid = (mom.get("momId") or mom.get("id")) if isinstance(mom, dict) else None
    LOGS["_ids"] = {"momDemo01": mid}
    call(D, 12, "TW", "PATCH", f"/moms/{mid}/status", {"status": "IN_REVIEW"}, expect=200, note="TW mengajukan review")
    st = snap("TL", f"/moms/{mid}")
    call(D, 13, "TW", "PATCH", f"/moms/{mid}/status", {"status": "FINAL"}, expect=403,
         note="TW memfinalkan MoM ditolak", unchanged=(st, "MoM"))
    call(D, 14, "PM", "PATCH", f"/moms/{mid}/status", {"status": "FINAL"}, expect=403,
         note="PM memfinalkan MoM ditolak", unchanged=(st, "MoM"))
    call(D, 15, "TL", "PATCH", f"/moms/{mid}/status", {"status": "FINAL"}, expect=200, note="TL memfinalkan MoM")
    call(D, 16, "TL", "GET", f"/moms/{mid}", expect=200, note="status FINAL, tertaut ke rapat asal")
    stf = snap("TL", f"/moms/{mid}")
    put = {k: v for k, v in mom_body.items()}; put["decision"] = "Diubah setelah FINAL"
    call(D, 17, "TW", "PUT", f"/moms/{mid}", put, expect=409, note="MoM FINAL tidak dapat diedit",
         unchanged=(stf, "MoM"))
    write(D)


def demo02():
    D = "DEMO-02"
    call(D, 1, "TW", "GET", "/action-items", params={"projectId": P14, "mine": "true"}, expect=200, note="daftar tindak lanjut milik TW")
    mine = snap("PM", "/action-items", params={"projectId": P14})
    call(D, 2, "TW", "PATCH", f"/action-items/{AI['TW']}/status", {"status": "IN_PROGRESS"}, expect=200, note="PIC TW mengubah miliknya")
    call(D, 3, "PM", "GET", "/action-items", params={"projectId": P14}, expect=200, note="daftar PM ikut berubah")
    st = snap("PM", "/action-items", params={"projectId": P14})
    call(D, 4, "TW", "PATCH", f"/action-items/{AI['TW']}/status", {"status": "SELESAI"}, expect=400,
         note="status tidak dikenali", unchanged=(st, "daftar action item proyek"))
    call(D, 5, "TW", "PATCH", f"/action-items/{AI['TW']}/status", {}, expect=400,
         note="status kosong", unchanged=(st, "daftar action item proyek"))
    call(D, 6, "TL", "PATCH", f"/action-items/{AI['TW']}/status", {"status": "DONE"}, expect=403,
         note="TL (bukan PIC) ditolak", unchanged=(st, "daftar action item proyek"))
    call(D, 7, "PM", "PATCH", f"/action-items/{AI['TW']}/status", {"status": "DONE"}, expect=403,
         note="PM (bukan PIC) ditolak", unchanged=(st, "daftar action item proyek"))
    call(D, 8, "TW", "PATCH", f"/action-items/{AI['TW']}/status", {"status": "DONE"}, expect=200, note="PIC menyelesaikan item")
    # Data uji: buat satu item PIC TL melewati deadline (kemarin) agar penanda overdue dapat diperiksa.
    con = sqlite3.connect(DB)
    yday = (datetime.now(WIB).date() - timedelta(days=1)).isoformat()
    con.execute("UPDATE action_items SET due_date=? WHERE id=?", (yday, AI["TL"]))
    con.commit(); con.close()
    LOGS.setdefault(D, []).append({"demo": D, "step": 9, "waktu": now(), "peran": "(penyiapan data)",
                                   "request": f"UPDATE action_items SET due_date='{yday}' WHERE id='{AI['TL']}'",
                                   "catatan": "Data uji: tenggat item PIC TL dimundurkan satu hari agar lewat deadline."})
    call(D, 10, "PM", "GET", "/action-items", params={"projectId": P14, "overdue": "true"}, expect=200, note="hanya item lewat deadline dan belum DONE")
    call(D, 11, "PM", "GET", "/action-items", params={"projectId": P14}, expect=200, note="daftar penuh dengan penanda overdue")
    write(D)


def demo03():
    D = "DEMO-03"
    cr_body = {"momId": MOM_KICKOFF, "changeDescription": "Tambah ekspor laporan ke PDF", "source": "USER",
               "changeType": "SCOPE", "isFormalCr": True}
    log = snap("PM", f"/projects/{P14}/change-log")
    call(D, 1, "TW", "POST", "/change-requests", cr_body, expect=403, note="TW mencatat CR ditolak",
         unchanged=(log, "change log"))
    nomom = dict(cr_body); nomom.pop("momId")
    call(D, 2, "PM", "POST", "/change-requests", nomom, expect=400, note="tanpa MoM asal ditolak",
         unchanged=(log, "change log"))
    r, cr = call(D, 3, "PM", "POST", "/change-requests", cr_body, expect=201, note="PM mencatat CR formal")
    cid = (cr.get("changeRequestId") or cr.get("id")) if isinstance(cr, dict) else None
    LOGS["_ids"]["crDemo03"] = cid
    st = snap("TL", f"/projects/{P14}/change-log")
    ana = {"impact": "Perlu 2 hari tambahan untuk modul laporan.", "baselineItemId": BASELINE_ITEM, "affectedTaskIds": [TASK]}
    call(D, 4, "PM", "PATCH", f"/change-requests/{cid}/analysis", ana, expect=403, note="PM mengisi impact ditolak", unchanged=(log, "change log"))
    call(D, 5, "TW", "PATCH", f"/change-requests/{cid}/analysis", ana, expect=403, note="TW mengisi impact ditolak", unchanged=(log, "change log"))
    call(D, 6, "TL", "PATCH", f"/change-requests/{cid}/analysis", {"impact": "", "affectedTaskIds": []}, expect=400,
         note="impact kosong ditolak", unchanged=(log, "change log"))
    call(D, 7, "TL", "PATCH", f"/change-requests/{cid}/analysis", ana, expect=200, note="TL mengisi impact + baseline + tugas (ANALYZED)")
    call(D, 8, "TW", "PATCH", f"/change-requests/{cid}/decision", {"decision": "APPROVED", "decisionNote": "setuju"}, expect=403,
         note="TW menyetujui CR ditolak", unchanged=(log, "change log"))
    call(D, 9, "PM", "PATCH", f"/change-requests/{cid}/decision", {"decision": "APPROVED"}, expect=400,
         note="tanpa alasan ditolak", unchanged=(log, "change log"))
    call(D, 10, "PM", "PATCH", f"/change-requests/{cid}/decision", {"decision": "APPROVED", "decisionNote": "Sesuai prioritas klien."}, expect=200,
         note="PM menyetujui CR (APPROVED)")
    call(D, 11, "PM", "GET", f"/projects/{P14}/change-log", expect=200, note="entri masuk change log dengan pemutus dan waktu")
    write(D)


def demo04():
    D = "DEMO-04"
    lst = snap("PM", f"/projects/{P14}/risk-issues")
    body = {"type": "RISK", "title": "Vendor hosting terlambat menyediakan server",
            "description": "Server produksi belum siap, rilis tahap 1 bisa mundur.", "impactLevel": "HIGH",
            "picAccountId": ACC["TL"]}
    call(D, 1, "PM", "GET", f"/projects/{P14}/risk-issues", expect=200, note="daftar risiko awal")
    call(D, 2, "PM", "POST", f"/projects/{P14}/risk-issues", dict(body, title=""), expect=400, note="tanpa judul ditolak", unchanged=(lst, "daftar risiko/isu"))
    nopic = dict(body); nopic.pop("picAccountId")
    call(D, 3, "PM", "POST", f"/projects/{P14}/risk-issues", nopic, expect=400, note="tanpa PIC ditolak", unchanged=(lst, "daftar risiko/isu"))
    call(D, 4, "TL", "POST", f"/projects/{P14}/risk-issues", body, expect=403, note="TL mencatat risiko ditolak", unchanged=(lst, "daftar risiko/isu"))
    call(D, 5, "PM", "POST", f"/projects/{P14}/risk-issues", body, expect=201, note="PM mencatat risiko (OPEN)")
    call(D, 6, "PM", "GET", f"/projects/{P14}/risk-issues", expect=200, note="risiko baru tampil di daftar")
    one = snap("PM", f"/projects/{P14}/risk-issues")
    call(D, 7, "TL", "PATCH", f"/risk-issues/{ISSUE_PM}", {"status": "IN_PROGRESS"}, expect=403, note="TL mengubah isu milik PM ditolak", unchanged=(one, "daftar risiko/isu"))
    call(D, 8, "TL", "PATCH", f"/risk-issues/{RISK_TL}", {"status": "IN_PROGRESS"}, expect=200, note="TL mengubah risiko miliknya")
    call(D, 9, "PM", "GET", f"/projects/{P14}/indicator", expect=200, note="indikator proyek utama")
    call(D, 10, "PM", "GET", f"/projects/{P16}/indicator", expect=200, note="indikator proyek terlambat")
    call(D, 11, "TL", "GET", f"/projects/{P14}/indicator", expect=403, note="TL membuka indikator ditolak")
    call(D, 12, "TW", "GET", f"/projects/{P14}/indicator", expect=403, note="TW membuka indikator ditolak")
    call(D, 13, "PM", "PATCH", f"/projects/{P14}/indicator", {"indicator": "ON_TRACK"}, note="ubah indikator manual (tidak ada rute PATCH)")
    write(D)


def demo05():
    D = "DEMO-05"
    start = str(datetime.now(WIB).date() - timedelta(days=30)); end = str(datetime.now(WIB).date() + timedelta(days=1))
    call(D, 1, "TW", "GET", f"/projects/{P14}/control-data", params={"periodStart": start, "periodEnd": end}, expect=200, note="data pengendalian periode valid")
    call(D, 2, "TW", "GET", f"/projects/{P14}/control-data", params={"periodStart": end, "periodEnd": start}, expect=400, note="periodEnd < periodStart")
    call(D, 3, "TW", "GET", "/projects/019a0000-d101-7000-8000-000000000999/control-data", params={"periodStart": start, "periodEnd": end}, expect=404, note="proyek tidak terdaftar")
    call(D, 4, "TW2", "GET", f"/projects/{P14}/control-data", params={"periodStart": start, "periodEnd": end}, expect=403, note="bukan anggota proyek")
    call(D, 5, None, "GET", f"/projects/{P14}/control-data", params={"periodStart": start, "periodEnd": end}, expect=401, note="tanpa token")
    call(D, 6, "TW", "GET", f"/projects/{P14}/control-data", params={"periodStart": "2020-01-01", "periodEnd": "2020-01-31"}, expect=200, note="periode kosong")
    write(D)


if __name__ == "__main__":
    os.makedirs(OUT, exist_ok=True)
    demo01(); demo02(); demo03(); demo04(); demo05()
    ok = sum(1 for v in LOGS.values() if isinstance(v, list) for e in v if e.get("sesuai") is True)
    bad = [(e["demo"], e["step"], e["request"], e["status"], e["diharapkan"]) for v in LOGS.values() if isinstance(v, list)
           for e in v if e.get("sesuai") is False or e.get("dataTidakBerubah") is False]
    print(f"\nRINGKAS: {ok} langkah sesuai; penyimpangan: {len(bad)}")
    for b in bad:
        print("  PENYIMPANGAN", b)
    json.dump(LOGS.get("_ids", {}), open(os.path.join(OUT, "_ids.json"), "w"))
    sys.exit(0)
