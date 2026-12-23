# Indeks bukti minggu 11 (m11-qa-01, isu #97)

**Repositori:** `https://github.com/aryahanif/PPL_E5_2026`  
**Versi uji:** branch `dev`, SHA `a50ea5d3891445463af698c9e211f04a9a387539` (`a50ea5d`), OpenAPI `v0.6.0`. **Tag `minggu-11` belum ada saat uji**; jalankan ulang skrip pada tag itu (m11-pm-02).  
**Mode:** E-5 lokal (`php artisan serve`, SQLite, `FreshStartSeeder`); F-1, D-1, E-3, E-4 = **mock** (tertulis di footer tiap tangkapan layar).  
**Waktu uji:** 16 Des 2026, 09:08-09:09 WIB (API) dan 09:09 WIB (UI).  
**PIC QA:** Harits Fadhil Kurnia. Seluruh data fiktif; token `mock-<accountId>` disamarkan menjadi `Bearer mock-***<peran>` pada log.

| ID bukti | Path | FM/DEMO | Bagian yang diperiksa | Waktu (WIB) | SHA |
|---|---|---|---|---|---|
| B-01 | `bukti/minggu-11/skrip/jalankan_demo.sh` | semua | Skrip reset data, server lokal, demo API dan UI (dapat diulang) | 16 Des 2026 | `a50ea5d` |
| B-02 | `bukti/minggu-11/skrip/demo_api.py` | semua | Skrip reset data, server lokal, demo API dan UI (dapat diulang) | 16 Des 2026 | `a50ea5d` |
| B-03 | `bukti/minggu-11/skrip/demo_ui.py` | semua | Skrip reset data, server lokal, demo API dan UI (dapat diulang) | 16 Des 2026 | `a50ea5d` |
| B-04 | `bukti/minggu-11/demo/DEMO-01_api-log.json` | DEMO-01 | Log 17 langkah API (token disamarkan), status, respons, pemeriksaan data sebelum/sesudah | 2026-12-16 09:08:55 WIB | `a50ea5d` |
| B-05 | `bukti/minggu-11/demo/DEMO-02_api-log.json` | DEMO-02 | Log 11 langkah API (token disamarkan), status, respons, pemeriksaan data sebelum/sesudah | 2026-12-16 09:08:55 WIB | `a50ea5d` |
| B-06 | `bukti/minggu-11/demo/DEMO-03_api-log.json` | DEMO-03 | Log 11 langkah API (token disamarkan), status, respons, pemeriksaan data sebelum/sesudah | 2026-12-16 09:08:56 WIB | `a50ea5d` |
| B-07 | `bukti/minggu-11/demo/DEMO-04_api-log.json` | DEMO-04 | Log 13 langkah API (token disamarkan), status, respons, pemeriksaan data sebelum/sesudah | 2026-12-16 09:08:56 WIB | `a50ea5d` |
| B-08 | `bukti/minggu-11/demo/DEMO-05_api-log.json` | DEMO-05 | Log 6 langkah API (token disamarkan), status, respons, pemeriksaan data sebelum/sesudah | 2026-12-16 09:08:57 WIB | `a50ea5d` |
| B-09 | `bukti/minggu-11/demo/DEMO-01_pm-daftar-rapat.png` | DEMO-01 | rapat baru tampil di daftar | 2026-12-16 09:09:00 WIB | `a50ea5d` |
| B-10 | `bukti/minggu-11/demo/DEMO-01_tw-buat-rapat-ditolak.png` | DEMO-01 | TW membuka form jadwal rapat | 2026-12-16 09:09:01 WIB | `a50ea5d` |
| B-11 | `bukti/minggu-11/demo/DEMO-01_tl-buat-mom-ditolak.png` | DEMO-01 | TL membuka form MoM | 2026-12-16 09:09:02 WIB | `a50ea5d` |
| B-12 | `bukti/minggu-11/demo/DEMO-01_tl-mom-final.png` | DEMO-01 | MoM FINAL tertaut ke rapat asal | 2026-12-16 09:09:02 WIB | `a50ea5d` |
| B-13 | `bukti/minggu-11/demo/DEMO-01_tw-edit-mom-final-ditolak.png` | DEMO-01 | TW mengedit MoM FINAL | 2026-12-16 09:09:03 WIB | `a50ea5d` |
| B-14 | `bukti/minggu-11/demo/DEMO-02_tw-action-item-milik-sendiri.png` | DEMO-02 | daftar tindak lanjut TW | 2026-12-16 09:09:04 WIB | `a50ea5d` |
| B-15 | `bukti/minggu-11/demo/DEMO-02_pm-item-milik-sendiri.png` | DEMO-02 | PIC melihat tombol ubah status (item TODO) | 2026-12-16 09:09:04 WIB | `a50ea5d` |
| B-16 | `bukti/minggu-11/demo/DEMO-02_tl-item-milik-pm.png` | DEMO-02 | bukan PIC: tombol ubah status tidak ada (item TODO) | 2026-12-16 09:09:05 WIB | `a50ea5d` |
| B-17 | `bukti/minggu-11/demo/DEMO-02_pm-daftar-overdue.png` | DEMO-02 | penanda overdue pada daftar PM | 2026-12-16 09:09:06 WIB | `a50ea5d` |
| B-18 | `bukti/minggu-11/demo/DEMO-03_pm-cr-approved.png` | DEMO-03 | CR APPROVED, tertaut MoM/baseline/tugas | 2026-12-16 09:09:07 WIB | `a50ea5d` |
| B-19 | `bukti/minggu-11/demo/DEMO-03_pm-daftar-cr.png` | DEMO-03 | daftar CR dan change log | 2026-12-16 09:09:07 WIB | `a50ea5d` |
| B-20 | `bukti/minggu-11/demo/DEMO-03_tw-catat-cr-ditolak.png` | DEMO-03 | TW membuka form CR | 2026-12-16 09:09:08 WIB | `a50ea5d` |
| B-21 | `bukti/minggu-11/demo/DEMO-03_tw-cr-menunggu-analisis.png` | DEMO-03 | TW tidak melihat form analisis/keputusan | 2026-12-16 09:09:09 WIB | `a50ea5d` |
| B-22 | `bukti/minggu-11/demo/DEMO-04_pm-ringkasan-indikator.png` | DEMO-04 | indikator ON_TRACK dan DELAYED | 2026-12-16 09:09:09 WIB | `a50ea5d` |
| B-23 | `bukti/minggu-11/demo/DEMO-04_pm-daftar-risiko.png` | DEMO-04 | risiko baru tampil di daftar | 2026-12-16 09:09:10 WIB | `a50ea5d` |
| B-24 | `bukti/minggu-11/demo/DEMO-04_pm-form-risiko-kosong.png` | DEMO-04 | simpan tanpa kolom wajib | 2026-12-16 09:09:11 WIB | `a50ea5d` |
| B-25 | `bukti/minggu-11/demo/DEMO-04_tl-isu-milik-pm.png` | DEMO-04 | TL membuka isu milik PM | 2026-12-16 09:09:12 WIB | `a50ea5d` |
| B-26 | `bukti/minggu-11/demo/DEMO-04_tl-ringkasan-tanpa-indikator.png` | DEMO-04 | TL tidak melihat indikator | 2026-12-16 09:09:13 WIB | `a50ea5d` |
| B-27 | `bukti/minggu-11/demo/DEMO-01_ponsel-daftar-rapat.png` | DEMO-01 | daftar rapat di ponsel (ponsel 390x844) | 2026-12-16 09:09:14 WIB | `a50ea5d` |
| B-28 | `bukti/minggu-11/demo/DEMO-02_ponsel-action-item.png` | DEMO-02 | detail action item di ponsel (ponsel 390x844) | 2026-12-16 09:09:16 WIB | `a50ea5d` |
| B-29 | `bukti/minggu-11/demo/DEMO-03_ponsel-cr.png` | DEMO-03 | detail CR di ponsel (ponsel 390x844) | 2026-12-16 09:09:17 WIB | `a50ea5d` |
| B-30 | `bukti/minggu-11/demo/DEMO-04_ponsel-risiko.png` | DEMO-04 | daftar risiko di ponsel (ponsel 390x844) | 2026-12-16 09:09:18 WIB | `a50ea5d` |
| B-31 | `bukti/minggu-11/demo/DEMO-04_ponsel-ringkasan-indikator.png` | DEMO-04 | ringkasan proyek + indikator di ponsel (ponsel 390x844) | 2026-12-16 09:09:20 WIB | `a50ea5d` |
| B-32 | `bukti/minggu-11/demo/ui-log.json` | DEMO-01..04 | Log tangkapan layar: HTTP, URL akhir, probe DOM, lebar dokumen | 2026-12-16 09:09:20 WIB | `a50ea5d` |

**Catatan sanitasi:** tidak ada token, JWT, atau kata sandi pada berkas di folder ini. Stempel waktu/versi pada dasar gambar ditambahkan oleh `demo_ui.py`; footer aplikasi (versi E5, mode layanan) berasal dari aplikasi.
