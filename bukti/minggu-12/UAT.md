# UAT E-5 minggu 12: integrasi

**Repositori:** `https://github.com/aryahanif/PPL_E5_2026`  
**Versi uji:** diuji pada working tree yang identik dengan commit `0bec50b` (branch `fabregas`). Commit itu dibuat setelah uji, jadi stempel gambar, log, dan kolom SHA masih berakhiran `-dirty`.  
**Mode:** E-5 lokal; F-1, D-1, E-3, E-4 = **LIVE** (tertulis di footer tiap tangkapan layar). Database dipakai apa adanya, tanpa reset.  
**Browser:** UAT-07 dan UAT-05 memakai Chromium Playwright; uji ulang UAT-03 memakai Microsoft Edge. UAT-06 adalah uji API tanpa browser.  
**Versi D-1:** PostgreSQL, branch `main` SHA `66a2086`.  
**Waktu uji:** 2026-12-23 22:57:50 WIB s.d. 2026-12-23 23:07:16 WIB.  
**PIC:** Muhammad Fabregas Garda Samudra. Token disamarkan menjadi `Bearer eyJ***`; password tidak disimpan.

**Ringkasan:** 23 kasus: 23 Lulus, 0 Gagal, 0 belum dijalankan. Indeks bukti: [INDEKS.md](INDEKS.md).

Berkas ini disusun oleh `uat_api.py --laporan`; suntingan manual akan tertimpa.

**Alur:** UAT-07 login, UAT-05 indikator (termasuk E-4 dimatikan), UAT-06 control-data, lalu UAT-03 change request.

## UAT-07 Login F-1 dan peran

| ID | Kasus | Langkah | Harapan | Aktual | Hasil | Waktu (WIB) | Bukti |
|---|---|---|---|---|---|---|---|
| UAT-07_01 | PM masuk | pm.uji masuk lewat /login | Masuk; nama dan peran Project Manager terlihat di sidebar | Masuk ke /projects; sidebar: PU PM Uji (Demo) Project Manager | Lulus | 2026-12-23 22:57:50 WIB | [UAT-07_01_pm-masuk.png](uat/UAT-07_01_pm-masuk.png) |
| UAT-07_02 | TL masuk | amaliyah.tl masuk lewat /login | Masuk; nama dan peran Technical Lead terlihat di sidebar | Masuk ke /projects; sidebar: AT Amaliyah (TL) Technical Lead | Lulus | 2026-12-23 22:57:53 WIB | [UAT-07_02_tl-masuk.png](uat/UAT-07_02_tl-masuk.png) |
| UAT-07_03 | TW masuk | maelani.tw masuk lewat /login | Masuk; nama dan peran Technical Writer terlihat di sidebar | Masuk ke /projects; sidebar: MT Maelani (TW) Technical Writer | Lulus | 2026-12-23 22:57:57 WIB | [UAT-07_03_tw-masuk.png](uat/UAT-07_03_tw-masuk.png) |
| UAT-07_04 | EMPLOYEE ditolak | dwi.saputra masuk lewat /login | Ditolak: "Akun ini tidak memiliki akses ke E-5" | Halaman /login; pesan: Akun ini tidak memiliki akses ke E-5 | Lulus | 2026-12-23 22:57:59 WIB | [UAT-07_04_employee-ditolak.png](uat/UAT-07_04_employee-ditolak.png) |

## UAT-05 Indikator (FM-04)

| ID | Kasus | Langkah | Harapan | Aktual | Hasil | Waktu (WIB) | Bukti |
|---|---|---|---|---|---|---|---|
| UAT-05_01 | PM melihat indikator | PM membuka proyek ...4567 | Badge ON_TRACK/DELAYED, sumber E-3 (live) dan E-4 (live), waktu diperbarui | Badge DELAYED; Target: E-3 (live) · 100%; diperbarui 23 Des 2026 22:57 WIB; Progres: E-4 (live) · 43.5%; diperbarui 23 Des 2026 22:57 WIB | Lulus | 2026-12-23 22:58:01 WIB | [UAT-05_01_pm-lihat-indikator.png](uat/UAT-05_01_pm-lihat-indikator.png) |
| UAT-05_02 | TL tanpa indikator | TL membuka proyek ...4567 | Hasil indikator tidak tampil | Halaman terbuka, indikator tidak tampil | Lulus | 2026-12-23 22:58:02 WIB | [UAT-05_02_tl-tanpa-indikator.png](uat/UAT-05_02_tl-tanpa-indikator.png) |
| UAT-05_03 | TW tanpa indikator | TW membuka proyek ...4567 | Hasil indikator tidak tampil | Halaman terbuka, indikator tidak tampil | Lulus | 2026-12-23 22:58:03 WIB | [UAT-05_03_tw-tanpa-indikator.png](uat/UAT-05_03_tw-tanpa-indikator.png) |
| UAT-05_04 | E-4 mati | Server E-4 dimatikan, PM membuka proyek ...4567 | "Progres E-4 tidak tersedia" dan "Belum lengkap"; halaman tetap terbuka | Progres E-4 tidak tersedia (503); badge Belum lengkap | Lulus | 2026-12-23 22:59:02 WIB | [UAT-05_04_e4-mati.png](uat/UAT-05_04_e4-mati.png) |

## UAT-06 Control-data untuk D-3 (FM-05)

| ID | Kasus | Langkah | Harapan | Aktual | Hasil | Waktu (WIB) | Bukti |
|---|---|---|---|---|---|---|---|
| UAT-06_01 | Periode valid | PM: GET control-data 2026-12-01..2026-12-31 | 200 dengan riskIssues[] dan changeLog[] | HTTP 200 , riskIssues 1, changeLog 1 | Lulus | 2026-12-23 22:59:31 WIB | [UAT-06_api-log.json](uat/UAT-06_api-log.json) |
| UAT-06_02 | Periode terbalik | PM: GET control-data 2026-12-31..2026-12-01 | 400 INVALID_PERIOD | HTTP 400 INVALID_PERIOD · periodStart dan periodEnd wajib berformat YYYY-MM-DD, dan periodEnd tidak boleh sebelum periodStart | Lulus | 2026-12-23 22:59:31 WIB | [UAT-06_api-log.json](uat/UAT-06_api-log.json) |
| UAT-06_03 | Bukan anggota | PM: GET control-data proyek D-1 yang bukan miliknya | 403 FORBIDDEN | HTTP 403 FORBIDDEN · Anda bukan anggota proyek ini | Lulus | 2026-12-23 22:59:34 WIB | [UAT-06_api-log.json](uat/UAT-06_api-log.json) |
| UAT-06_04 | Tanpa token | GET control-data tanpa Authorization | 401 UNAUTHORIZED | HTTP 401 UNAUTHORIZED · Token tidak ada atau tidak sah | Lulus | 2026-12-23 22:59:34 WIB | [UAT-06_api-log.json](uat/UAT-06_api-log.json) |
| UAT-06_05 | Proyek tidak ada | PM: GET control-data proyek ...0999 | 404 PROJECT_NOT_FOUND | HTTP 404 PROJECT_NOT_FOUND · Proyek 01924b1e-0000-7000-8000-000000000999 tidak ditemukan | Lulus | 2026-12-23 22:59:34 WIB | [UAT-06_api-log.json](uat/UAT-06_api-log.json) |

## UAT-03 CR ke change log (FM-03)

| ID | Kasus | Langkah | Harapan | Aktual | Hasil | Waktu (WIB) | Bukti |
|---|---|---|---|---|---|---|---|
| UAT-03_01 | CR-A dibuat | TL mencatat CR formal SCOPE dari MoM FINAL | CR tersimpan, status PENDING_ANALYSIS | Status PENDING_ANALYSIS | Lulus | 2026-12-23 23:06:50 WIB | [UAT-03_01_cr-a-dibuat.png](uat/UAT-03_01_cr-a-dibuat.png)<br>[UAT-03_api-log.json](uat/UAT-03_api-log.json) |
| UAT-03_02 | CR-A dianalisis | TL mengisi dampak, baseline E-3, dan minimal satu task E-4 | Status ANALYZED; baseline dan task tersimpan | Status ANALYZED; baseline 01a25aa7-ecb0-7000-bf64-08189786c47f; task 01a282ee-069e-724b-a86e-722998638122 | Lulus | 2026-12-23 23:06:58 WIB | [UAT-03_02_cr-a-analisis.png](uat/UAT-03_02_cr-a-analisis.png)<br>[UAT-03_api-log.json](uat/UAT-03_api-log.json) |
| UAT-03_03 | CR-A disetujui | PM memilih APPROVED dengan alasan | Status APPROVED; alasan dan pemutus tampil | Status APPROVED; baseline 01a25aa7-ecb0-7000-bf64-08189786c47f; task 01a282ee-069e-724b-a86e-722998638122; alasan: Disetujui: dampak kecil dan dibutuhkan klien. | Lulus | 2026-12-23 23:07:06 WIB | [UAT-03_03_cr-a-disetujui.png](uat/UAT-03_03_cr-a-disetujui.png)<br>[UAT-03_api-log.json](uat/UAT-03_api-log.json) |
| UAT-03_04 | CR-B dianalisis | TL mencatat dan menganalisis CR kedua | Status ANALYZED; baseline dan task tersimpan | Status ANALYZED; baseline 01a25aa7-ecbb-7216-b8bf-55045c1ac9ef; task 01a282ee-069e-724b-a86e-722998638122 | Lulus | 2026-12-23 23:07:12 WIB | [UAT-03_04_cr-b-analisis.png](uat/UAT-03_04_cr-b-analisis.png)<br>[UAT-03_api-log.json](uat/UAT-03_api-log.json) |
| UAT-03_05 | CR-B ditolak | TL memilih REJECTED dengan alasan | Status REJECTED; alasan dan pemutus tampil | Status REJECTED; baseline 01a25aa7-ecbb-7216-b8bf-55045c1ac9ef; task 01a282ee-069e-724b-a86e-722998638122; alasan: Ditolak: biaya tidak sebanding dengan manfaat. | Lulus | 2026-12-23 23:07:15 WIB | [UAT-03_05_cr-b-ditolak.png](uat/UAT-03_05_cr-b-ditolak.png)<br>[UAT-03_api-log.json](uat/UAT-03_api-log.json) |
| UAT-03_06 | Change log | PM: GET change-log dan halaman daftar CR | CR-A APPROVED dan CR-B REJECTED muncul | HTTP 200, 6 entri; CR-A APPROVED, CR-B REJECTED | Lulus | 2026-12-23 23:07:16 WIB | [UAT-03_06_change-log.png](uat/UAT-03_06_change-log.png)<br>[UAT-03_06_change-log.json](uat/UAT-03_06_change-log.json) |
| UAT-03_07 | TW mencatat CR | TW membuka form CR (UI) dan POST change-requests (API) | 403; tidak ada CR baru | UI HTTP 403; API HTTP 403 FORBIDDEN "Hanya PM atau TL yang dapat mencatat perubahan"; jumlah CR tetap | Lulus | 2026-12-23 23:06:44 WIB | [UAT-03_07_tw-catat-ditolak.png](uat/UAT-03_07_tw-catat-ditolak.png)<br>[UAT-03_api-log.json](uat/UAT-03_api-log.json) |
| UAT-03_08 | TW memutuskan CR | TW membuka CR ANALYZED (UI) dan PATCH decision (API) | Form keputusan tidak ada; API 403; status tetap ANALYZED | UI HTTP 200, form tidak ada; API HTTP 403 FORBIDDEN "Hanya PM atau TL yang dapat memutuskan change request"; status ANALYZED | Lulus | 2026-12-23 23:07:00 WIB | [UAT-03_08_tw-putuskan-ditolak.png](uat/UAT-03_08_tw-putuskan-ditolak.png)<br>[UAT-03_api-log.json](uat/UAT-03_api-log.json) |
| UAT-03_09 | PM menganalisis CR | PM membuka CR PENDING_ANALYSIS (UI) dan PATCH analysis (API) | Form analisis tidak ada; API 403; status tetap PENDING_ANALYSIS | UI HTTP 200, form tidak ada; API HTTP 403 FORBIDDEN "Hanya TL yang dapat menganalisis change request"; status PENDING_ANALYSIS | Lulus | 2026-12-23 23:06:55 WIB | [UAT-03_09_pm-analisis-ditolak.png](uat/UAT-03_09_pm-analisis-ditolak.png)<br>[UAT-03_api-log.json](uat/UAT-03_api-log.json) |
| UAT-03_10 | Keputusan tanpa alasan | PM memilih APPROVED tanpa alasan (UI dan API) | UI "Alasan keputusan wajib diisi"; API 400; status tetap ANALYZED | UI: Alasan keputusan wajib diisi; API HTTP 400 VALIDATION_ERROR "Data tidak valid: decisionNote"; status ANALYZED | Lulus | 2026-12-23 23:07:03 WIB | [UAT-03_10_keputusan-tanpa-alasan.png](uat/UAT-03_10_keputusan-tanpa-alasan.png)<br>[UAT-03_api-log.json](uat/UAT-03_api-log.json) |

## Temuan

- Proyek ...4004 menjawab HTTP 200, bukan 403: pm.uji ternyata terdaftar sebagai anggota di storage/app/project_members.json. UAT-06_03 memakai proyek D-1 lain, `01924b1e-7f32-7a81-9b12-45e8a1234003`.
- Tiga dari enam anggota proyek ...4567 di `storage/app/project_members.json` adalah ID akun mock (`019a0000-f101-...`) yang tidak dikenal F-1. Di halaman detail tampil "Akun tidak aktif atau tidak dikenal di F-1" (UAT-05_01), dan dua CR lama menampilkan ID, bukan nama (UAT-03_06). Tidak memengaruhi hasil uji.
- Indikator yang terbukti hanya DELAYED: target E-3 terakhir bertanggal 17 Nov 2026 (100%), sedangkan progres E-4 43,5%. Kondisi ON_TRACK belum diuji pada UAT ini.
- UAT-03 diuji ulang dengan data yang disiapkan lewat API E-5: "Rapat UAT minggu 12" (22 Des 2026) dibuat PM, MoM ditulis TW dan difinalkan TL. Rapat `01a2a3a7-90a4-7047-bfb8-9b1ee0a1bcaa`, MoM `01a2a3a7-92e3-72ba-a95b-f56830027e5f`; langkahnya tercatat sebagai UAT-03_00 di `UAT-03_api-log.json`.
- Baris CR lama di daftar CR (UAT-03_06) bersumber dari rapat uji sebelumnya. Baris itu sengaja tidak dihapus supaya jejak audit utuh. CR-A dan CR-B pada UAT ini bersumber dari "Rapat UAT minggu 12".
