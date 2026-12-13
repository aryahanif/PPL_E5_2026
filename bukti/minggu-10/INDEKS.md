# Indeks Berkas Bukti Pengujian Integrasi Minggu 10

**Repositori:** `https://github.com/aryahanif/PPL_E5_2026`
**PIC QA:** Harits Fadhil Kurnia (`233040077` / `@Ritsadhil`)
**Mode Integrasi:** `"live"` lokal (`INTEGRATION_MODE=live`; F-1 port `4100`, D-1 port `3000`, E-3 port `8001`, E-4 port `8002`, E-5 port `8000`)
**Tag Rilis E-5 (`minggu-10`):** Commit SHA `4782c9aa4dbfa304989f4bd20b6501228e62787e` (`4782c9a`, OpenAPI `v0.6.0`)
**Basis Versi Dry-Run QA (`qa/minggu-10`):** `<isi hasil git rev-parse HEAD setelah run ulang>`
**Dokumen Skenario & Laporan Dry-Run:** [`SKENARIO.md`](SKENARIO.md) | `m10-qa-02-dry-run.md`

---

## 1. Indeks Bukti Dry-Run Integrasi Lintas Layanan (`INT-01` s.d. `INT-08`)

Seluruh log JSON Newman di bawah ini dieksekusi terhadap layanan nyata lokal (`"live"`) memakai akun seed fiktif dan telah disanitasi dari token aktif maupun rahasia `.env`.

| ID Bukti | Nama Berkas                                           | Path Relatif (`bukti/minggu-10/`)                                                                                                        | Skenario / AC Terkait                                                                                                           | Tanggal & Waktu Uji (WIB) | Commit SHA           | Keterangan & Label Mode                                                                                                                                         |
| -------- | ----------------------------------------------------- | ---------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------- | ------------------------- | -------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **B-01** | `SKENARIO.md` & `E5-minggu10.postman_collection.json` | `bukti/minggu-10/SKENARIO.md`<br>`bukti/minggu-10/skrip/E5-minggu10.postman_collection.json`<br>`bukti/minggu-10/dry-run/env-lokal.json` | Spesifikasi skenario & koleksi uji Minggu 10                                                                                    | `<tanggal uji WIB>`       | `<SHA qa/minggu-10>` | Daftar skenario `INT-01` s.d. `INT-08`, koleksi Postman, dan environment lokal tanpa kredensial produksi (`"live"`)                                             |
| **B-02** | `INT-01-04-05_d1-d3-e5-hasil.json`                    | `bukti/minggu-10/dry-run/INT-01-04-05_d1-d3-e5-hasil.json`                                                                               | **INT-01** (D-1 $\rightarrow$ E-5), **INT-04** (`control-data`), **INT-05** (Token & peran F-1)                                 | `<tanggal uji WIB>`       | `<SHA qa/minggu-10>` | Hasil run Newman: validasi proyek `REGISTERED`/`DRAFT` D-1, endpoint `control-data` E-5, serta penolakan token/peran `401`/`403` (`"live"`)                     |
| **B-03** | `INT-02-06-08_e3-e5-hasil.json`                       | `bukti/minggu-10/dry-run/INT-02-06-08_e3-e5-hasil.json`                                                                                  | **INT-02** (E-3 $\rightarrow$ E-5), **INT-06** (ID tidak dikenal `404`/`400`), **INT-08** (`INT-08a` keputusan CR & audit AC 3) | `<tanggal uji WIB>`       | `<SHA qa/minggu-10>` | Hasil run Newman: analisis CR dengan `baselineItemId` E-3, penolakan ID tidak dikenal, dan persetujuan CR `APPROVED` beserta korelasi `X-Request-Id` (`"live"`) |
| **B-04** | `INT-03_e4-e5-hasil.json`                             | `bukti/minggu-10/dry-run/INT-03_e4-e5-hasil.json`                                                                                        | **INT-03** (E-4 $\rightarrow$ E-5: sinkronisasi progres deliverable)                                                            | `<tanggal uji WIB>`       | `<SHA qa/minggu-10>` | Hasil run Newman: pencocokan persentase progres sebelum & sesudah penyelesaian tugas di E-4 (`"live"`)                                                          |
| **B-05** | `INT-07a_d1-mati.json` & `INT-07b_e3-mati.json`       | `bukti/minggu-10/dry-run/INT-07a_d1-mati.json`<br>`bukti/minggu-10/dry-run/INT-07b_e3-mati.json`                                         | **INT-07** (`INT-07a` D-1 mati, `INT-07b` E-3/E-4 mati)                                                                         | `<tanggal uji WIB>`       | `<SHA qa/minggu-10>` | Uji manual _fail-closed_: E-5 mengembalikan HTTP `503` saat layanan hulu dimatikan (`"live"`)                                                                   |

---

## 2. Bukti Integrasi Hilir `INT-04` (E-5 $\rightarrow$ Kelompok D-3)

| ID Bukti    | Nama Berkas                                              | Path Relatif (`bukti/minggu-10/`)                                                         | Skenario / AC Terkait                                                     | Tanggal & Waktu Uji (WIB) | Commit SHA                                                                                                     | Keterangan & Label Mode                                                                                                                                                                                  |
| ----------- | -------------------------------------------------------- | ----------------------------------------------------------------------------------------- | ------------------------------------------------------------------------- | ------------------------- | -------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **B-D3-01** | `Koordinasi_Minggu10_E5_ke_D3_Laporan_D3.docx`           | `bukti/minggu-10/Koordinasi_Minggu10_E5_ke_D3_Laporan_D3.docx`                            | **INT-04** (`INT-04A-D3`, `INT-04B-D3`), Konsumsi `control-data` oleh D-3 | 9 Des 2026, 13:15 WIB     | E-5: salinan lokal lama (`v0.3.0`, tanpa `.git`)<br>D-3: `aeeb8367a616ae763fb7c9ca8576d43b63510e9a` (`v0.7.2`) | Lembar koordinasi bertandatangan PIC D-3 (Renu / `233040117`) berisi log HTTP dan bukti UI (`B-01` & `B-02`) (`"live"` lokal E-5 + `"mock"` F-1)                                                         |
| **B-D3-02** | `INT-04A-D3_ui-risiko-isu.png` & `INT-04B-D3_ui-503.png` | `bukti/minggu-10/INT-04A-D3_ui-risiko-isu.png`<br>`bukti/minggu-10/INT-04B-D3_ui-503.png` | **INT-04A-D3** (`200 OK`) & **INT-04B-D3** (`503 DEPENDENCY_UNAVAILABLE`) | 9 Des 2026, 13:15 WIB     | D-3: `aeeb836` (`v0.7.2`)                                                                                      | Ekstrak screenshot UI laporan bulanan D-3: 3/3 item (`2 RISK`, `1 ISSUE`) cocok dengan respons `control-data` E-5 (`X-Request-Id: REQ-W10-INT01`), dan galat `503` saat E-5 dimatikan (`REQ-W10-INT02d`) |

### Ringkasan Hasil Koordinasi & Pencocokan `INT-04` (E-5 $\rightarrow$ D-3)

- **Status:** **Terkonfirmasi & Diuji Langsung (9 Des 2026, 13:15 WIB)** oleh PIC D-3 Renu (`233040117`) pada repo `https://github.com/renuputra/d3-evaluasi-proyek` (branch `main`, tag `v0.7.2`, SHA `aeeb836`).
- **Hasil Uji Positif (`INT-04A-D3`):** Panggilan langsung `GET http://127.0.0.1:8000/api/v1/projects/PRJ-2026-014/control-data?periodStart=2026-10-01&periodEnd=2026-10-31` mengembalikan `200 OK` (`riskIssues`: 2 `RISK MEDIUM/OPEN` dan 1 `ISSUE HIGH/IN_PROGRESS`; `changeLog`: 1 item). Seluruh 3 item `riskIssues` tampil identik di UI D-3 (`B-01`), `changeLog` sudah diterima di payload meski belum dirender di UI, dan data MoM dikonfirmasi **tidak dibutuhkan** D-3 pada Minggu 10.
- **Hasil Uji Penolakan (`INT-04B-D3`):** Saat E-5 tidak terjangkau, D-3 mengembalikan `503 DEPENDENCY_UNAVAILABLE` tanpa membuat laporan kosong/palsu (`B-02`).
- **Catatan Terbuka & Tindak Lanjut:**
    - **`BUG-INT-02` (P1 — Target 12 Des 2026):** D-3 menguji terhadap salinan lokal E-5 versi lama (OpenAPI `v0.3.0`, proyek `PRJ-2026-014`, token `mock-acc-pm-0007`), bukan tag `minggu-10` (`SHA 4782c9a`, OpenAPI `v0.6.0`, proyek `019a0000-d101-7000-8000-000000000014`). Uji kasus tolak langsung dari E-5 (`401`, `400 INVALID_PERIOD`, `404 PROJECT_NOT_FOUND`) menunggu D-3 menarik tag `minggu-10`.
    - **`BUG-INT-01` (P1 — Target 16 Des 2026):** Risiko baru (`createdAt: 2026-12-09`) ikut muncul pada laporan periode lama (`2026-10`) karena aturan E-5 menyertakan seluruh risiko/isu selain `CLOSED` tanpa batas `createdAt`.
    - **`DEP-E5-01` (P2):** Token layanan khusus D-3 dari F-1 belum tersedia (sementara menggunakan token mock PM).

---

## 3. Pernyataan Sanitasi Data

- Seluruh berkas log Newman (`bukti/minggu-10/dry-run/*.json`) dan lampiran koordinasi D-3 hanya menggunakan akun seed/fiktif lokal dan telah menyamarkan token JWT/kredensial sebelum di-commit ke repositori.
