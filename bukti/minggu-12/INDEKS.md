# Indeks bukti minggu 12 (UAT integrasi)

**Repositori:** `https://github.com/aryahanif/PPL_E5_2026`  
**Versi uji:** diuji pada working tree yang identik dengan commit `0bec50b` (branch `fabregas`). Commit itu dibuat setelah uji, jadi stempel gambar, log, dan kolom SHA masih berakhiran `-dirty`.  
**Mode:** E-5 lokal; F-1, D-1, E-3, E-4 = **LIVE** (tertulis di footer tiap tangkapan layar). Database dipakai apa adanya, tanpa reset.  
**Browser:** UAT-07 dan UAT-05 memakai Chromium Playwright; uji ulang UAT-03 memakai Microsoft Edge. UAT-06 adalah uji API tanpa browser.  
**Versi D-1:** PostgreSQL, branch `main` SHA `66a2086`.  
**Waktu uji:** 2026-12-23 22:57:50 WIB s.d. 2026-12-23 23:07:16 WIB.  
**PIC:** Muhammad Fabregas Garda Samudra. Token disamarkan menjadi `Bearer eyJ***`; password tidak disimpan.

| ID bukti | Path | UAT | Bagian yang diperiksa | Waktu (WIB) | SHA |
|---|---|---|---|---|---|
| B-01 | `bukti/minggu-12/skrip/jalankan_uat.ps1` | semua | Menjalankan pemeriksaan awal, uji API, dan uji UI | — | `d2d75d4-dirty` |
| B-02 | `bukti/minggu-12/skrip/uat_api.py` | semua | Uji API, log, dan penyusun laporan | — | `d2d75d4-dirty` |
| B-03 | `bukti/minggu-12/skrip/uat_ui.py` | semua | Uji UI dan tangkapan layar | — | `d2d75d4-dirty` |
| B-04 | `bukti/minggu-12/uat/UAT-07_01_pm-masuk.png` | UAT-07 | UAT-07_01 PM masuk | 2026-12-23 22:57:50 WIB | `d2d75d4-dirty` |
| B-05 | `bukti/minggu-12/uat/UAT-07_02_tl-masuk.png` | UAT-07 | UAT-07_02 TL masuk | 2026-12-23 22:57:53 WIB | `d2d75d4-dirty` |
| B-06 | `bukti/minggu-12/uat/UAT-07_03_tw-masuk.png` | UAT-07 | UAT-07_03 TW masuk | 2026-12-23 22:57:57 WIB | `d2d75d4-dirty` |
| B-07 | `bukti/minggu-12/uat/UAT-07_04_employee-ditolak.png` | UAT-07 | UAT-07_04 EMPLOYEE ditolak | 2026-12-23 22:57:59 WIB | `d2d75d4-dirty` |
| B-08 | `bukti/minggu-12/uat/UAT-05_01_pm-lihat-indikator.png` | UAT-05 | UAT-05_01 PM melihat indikator | 2026-12-23 22:58:01 WIB | `d2d75d4-dirty` |
| B-09 | `bukti/minggu-12/uat/UAT-05_02_tl-tanpa-indikator.png` | UAT-05 | UAT-05_02 TL tanpa indikator | 2026-12-23 22:58:02 WIB | `d2d75d4-dirty` |
| B-10 | `bukti/minggu-12/uat/UAT-05_03_tw-tanpa-indikator.png` | UAT-05 | UAT-05_03 TW tanpa indikator | 2026-12-23 22:58:03 WIB | `d2d75d4-dirty` |
| B-11 | `bukti/minggu-12/uat/UAT-05_04_e4-mati.png` | UAT-05 | UAT-05_04 E-4 mati | 2026-12-23 22:59:02 WIB | `d2d75d4-dirty` |
| B-12 | `bukti/minggu-12/uat/UAT-06_api-log.json` | UAT-06 | UAT-06_01 Periode valid; UAT-06_02 Periode terbalik; UAT-06_03 Bukan anggota; UAT-06_04 Tanpa token; UAT-06_05 Proyek tidak ada | 2026-12-23 22:59:34 WIB | `d2d75d4-dirty` |
| B-13 | `bukti/minggu-12/uat/UAT-03_01_cr-a-dibuat.png` | UAT-03 | UAT-03_01 CR-A dibuat | 2026-12-23 23:06:50 WIB | `d2d75d4-dirty` |
| B-14 | `bukti/minggu-12/uat/UAT-03_02_cr-a-analisis.png` | UAT-03 | UAT-03_02 CR-A dianalisis | 2026-12-23 23:06:58 WIB | `d2d75d4-dirty` |
| B-15 | `bukti/minggu-12/uat/UAT-03_03_cr-a-disetujui.png` | UAT-03 | UAT-03_03 CR-A disetujui | 2026-12-23 23:07:06 WIB | `d2d75d4-dirty` |
| B-16 | `bukti/minggu-12/uat/UAT-03_04_cr-b-analisis.png` | UAT-03 | UAT-03_04 CR-B dianalisis | 2026-12-23 23:07:12 WIB | `d2d75d4-dirty` |
| B-17 | `bukti/minggu-12/uat/UAT-03_05_cr-b-ditolak.png` | UAT-03 | UAT-03_05 CR-B ditolak | 2026-12-23 23:07:15 WIB | `d2d75d4-dirty` |
| B-18 | `bukti/minggu-12/uat/UAT-03_06_change-log.json` | UAT-03 | UAT-03_06 Change log | 2026-12-23 23:07:16 WIB | `d2d75d4-dirty` |
| B-19 | `bukti/minggu-12/uat/UAT-03_06_change-log.png` | UAT-03 | UAT-03_06 Change log | 2026-12-23 23:07:16 WIB | `d2d75d4-dirty` |
| B-20 | `bukti/minggu-12/uat/UAT-03_07_tw-catat-ditolak.png` | UAT-03 | UAT-03_07 TW mencatat CR | 2026-12-23 23:06:44 WIB | `d2d75d4-dirty` |
| B-21 | `bukti/minggu-12/uat/UAT-03_08_tw-putuskan-ditolak.png` | UAT-03 | UAT-03_08 TW memutuskan CR | 2026-12-23 23:07:00 WIB | `d2d75d4-dirty` |
| B-22 | `bukti/minggu-12/uat/UAT-03_09_pm-analisis-ditolak.png` | UAT-03 | UAT-03_09 PM menganalisis CR | 2026-12-23 23:06:55 WIB | `d2d75d4-dirty` |
| B-23 | `bukti/minggu-12/uat/UAT-03_10_keputusan-tanpa-alasan.png` | UAT-03 | UAT-03_10 Keputusan tanpa alasan | 2026-12-23 23:07:03 WIB | `d2d75d4-dirty` |
| B-24 | `bukti/minggu-12/uat/UAT-03_api-log.json` | UAT-03 | UAT-03_01 CR-A dibuat; UAT-03_02 CR-A dianalisis; UAT-03_03 CR-A disetujui; UAT-03_04 CR-B dianalisis; UAT-03_05 CR-B ditolak; UAT-03_07 TW mencatat CR; UAT-03_08 TW memutuskan CR; UAT-03_09 PM menganalisis CR; UAT-03_10 Keputusan tanpa alasan | 2026-12-23 23:07:03 WIB | `d2d75d4-dirty` |
| B-25 | `bukti/minggu-12/uat/hasil.json` | semua | Hasil per kasus, sumber UAT.md | 2026-12-23 23:07:16 WIB | `d2d75d4-dirty` |

**Catatan sanitasi:** tidak ada token, JWT, atau kata sandi pada berkas di folder ini. Stempel waktu/versi pada dasar gambar ditambahkan oleh `uat_ui.py`; footer aplikasi berasal dari aplikasi.
