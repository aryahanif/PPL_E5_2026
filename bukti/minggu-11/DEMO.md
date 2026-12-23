# Kartu demo E-5 minggu 11 (m11-qa-01, isu #97)

Format mengikuti Template Minggu 11 (Daftar fitur dan jalur demo, Rincian jalur demo, Pemeriksaan akses dan tampilan ponsel). Fitur mengikuti Spesifikasi Fitur Minimum E5 v0.2: FTR-K05-01..05 = FM-01..05. Indeks bukti: [INDEKS.md](INDEKS.md).

## 0. Versi dan lingkungan

| Butir | Isi |
|---|---|
| Versi demo | `dev` SHA `a50ea5d3891445463af698c9e211f04a9a387539`; **tag `minggu-11` belum ada, uji ulang pada tag** |
| Mode layanan | E-5 nyata lokal; F-1, D-1, E-3, E-4 **mock** (`INTEGRATION_MODE=mock`) |
| Menjalankan | `composer install`, `cp .env.example .env`, `php artisan key:generate`, set `DB_CONNECTION=sqlite` + `DB_DATABASE`, lalu dari akar repo `RUN_UI=1 bash bukti/minggu-11/skrip/jalankan_demo.sh` (reset data, server `:8000`, demo API, tangkapan layar) |
| Reset data | `php artisan migrate:fresh --seed --seeder=FreshStartSeeder` |
| Tes bawaan | `php artisan test`: 621 lulus (16 Des 2026) |
| Akun uji | PM `019a0000-f101-7000-8000-000000000007`, TL `...0042`, TW `...0091`, TW lain (bukan anggota) `...0092`; API: `Authorization: Bearer mock-<accountId>`; web: `/dev-login` |
| Proyek | `019a0000-d101-7000-8000-000000000014` (ON_TRACK), `...0016` (DELAYED) |
| Catatan | Berkas profil demo m11-pm-01 tidak ditemukan di repo; akun dan ID diambil dari seeder dan `database/mocks`. Cocokkan dengan profil PM. |

## 1. Daftar fitur dan jalur demo

| ID dan fitur | Kriteria penerimaan | Jalur demo dan bukti | Status |
|---|---|---|---|
| FM-01 Jadwal rapat dan MoM (FTR-K05-01) | PM jadwalkan rapat; TW isi MoM; TL finalkan; MoM FINAL tak dapat diedit; keputusan/tanggal kosong ditolak; bukan TW ditolak | DEMO-01; B-04, B-09, B-12 | Siap demo (desktop dan API); ponsel Sebagian |
| FM-02 Tindak lanjut action item (FTR-K05-02) | PIC ubah status miliknya; status tak dikenal/kosong ditolak; bukan PIC ditolak; overdue ditandai | DEMO-02; B-05, B-17, B-16 | Siap demo (desktop dan API); ponsel Sebagian |
| FM-03 Change request dan log (FTR-K05-03) | CR formal dicatat PM/TL dari MoM FINAL; TL isi impact+baseline+tugas; PM/TL putuskan; tanpa MoM/impact ditolak; TW tak boleh memutuskan | DEMO-03; B-06, B-18, B-21 | Siap demo (desktop dan API); ponsel Sebagian |
| FM-04 Risiko, isu dan indikator (FTR-K05-04) | PM catat risiko (OPEN); kolom wajib kosong ditolak; TL hanya ubah miliknya; indikator hanya PM dan tak dapat diubah manual | DEMO-04; B-07, B-22, B-25 | Siap demo (desktop dan API); ponsel Sebagian. E-3/E-4 mock |
| FM-05 Data pengendalian untuk D-3 (FTR-K05-05) | 200 berisi `riskIssues[]` dan `changeLog[]`; 400 INVALID_PERIOD; 404 PROJECT_NOT_FOUND; 401; 403 | DEMO-05 (hanya API); B-08 | Siap demo dari sisi E-5; konsumsi D-3 belum diuji pada uji ini |

## 2. Rincian jalur demo

### DEMO-01 (FM-01) Jadwal rapat dan MoM
**Peran dan data awal.** PM, TW, TL pada proyek ...0014. Rapat `019a0001-1111-7111-8111-000000000003` berstatus DONE tanpa MoM.  
**Langkah.** (1) PM `POST /projects/{id}/meetings` lalu lihat daftar. (2) TL dan TW mencoba hal sama. (3) PM dan TL mencoba `POST /meetings/{id}/mom`. (4) TW mengirim MoM dengan `decision` kosong, lalu `meetingDate` hilang. (5) TW mengirim MoM lengkap, mengajukan IN_REVIEW. (6) TW dan PM mencoba FINAL. (7) TL memfinalkan. (8) TW mencoba `PUT` MoM FINAL. Web: TW buka form jadwal, TL buka form MoM, TW buka `/edit` MoM FINAL.  
**Hasil diharapkan.** Spesifikasi v0.2 FTR-K05-01: rapat tampil; MoM tersimpan, tertaut ke rapat; FINAL tak dapat diedit; kolom wajib kosong ditolak dan data tak berubah; bukan TW ditolak.  
**Hasil aktual dan bukti.** Sesuai pada semua 17 langkah (B-04). Rapat baru muncul di daftar (B-09). TL/TW membuat rapat: 403 `Hanya PM yang dapat menjadwalkan rapat`. PM dan TL menulis MoM: 403. Keputusan atau tanggal kosong: 400 `VALIDATION_ERROR`, MoM pada rapat tak berubah. TW/PM memfinalkan: 403. TL memfinalkan: 200 FINAL, `reviewedBy` TL, `meetingId` tertaut (B-12). `PUT` MoM FINAL: 409 `MOM_NOT_EDITABLE`, data tak berubah. Web: form jadwal untuk TW 403 (B-10); form MoM untuk TL 403 (B-11); `/edit` MoM FINAL dialihkan ke tampilan baca tanpa form (B-13). Action item dari MoM FINAL muncul di daftar tindak lanjut (DEMO-02).  
**Hambatan dan tindak lanjut.** Ponsel: halaman Rapat melebar 711 px pada layar 390 px (B-27); lihat bagian 4.

### DEMO-02 (FM-02) Action item
**Peran dan data awal.** PIC TW (item `...3333...0003`), TL (`...0002`), PM (`...0001`); semua TODO, tenggat masa depan.  
**Langkah.** TW daftar `mine=true`; TW ubah item miliknya IN_PROGRESS; PM lihat daftar; TW kirim `SELESAI` dan body kosong; TL dan PM ubah item TW; TW set DONE; tenggat item TL dimundurkan satu hari (**data uji via update database**, langkah 9 pada log); PM lihat `overdue=true` dan daftar penuh.  
**Hasil diharapkan.** FTR-K05-02: status tersimpan dan terlihat di daftar PM/TL; status tak dikenal ditolak dan status valid terakhir tetap; bukan PIC ditolak; lewat deadline dan belum DONE = overdue.  
**Hasil aktual dan bukti.** Sesuai pada langkah yang diuji (B-05). IN_PROGRESS tampil di daftar PM; `SELESAI` dan body kosong: 400, daftar tak berubah; TL dan PM bukan PIC: 403 `Hanya PIC yang dapat mengubah status action item`, data tak berubah. Filter `overdue=true` hanya memuat item TL (`overdue: true`), item DONE tidak overdue (B-17). UI: PIC melihat 1 tombol ubah status (B-15); TL pada item TODO milik PM melihat 0 tombol dan pesan kunci (B-16). Status `TODO` tidak diuji sebagai input (skema hanya IN_PROGRESS/DONE).  
**Hambatan dan tindak lanjut.** Ponsel: detail item 583 px (B-28).

### DEMO-03 (FM-03) Change request dan log
**Peran dan data awal.** PM, TL, TW; MoM FINAL `019a0001-2222-7222-8222-000000000004`; baseline `...e301...014002` (Modul laporan, SCOPE) dan tugas `...e401...014002` dari mock E-3/E-4.  
**Langkah.** TW catat CR; PM catat tanpa `momId`; PM catat CR formal SCOPE; PM dan TW isi impact; TL kirim impact kosong lalu impact+baseline+tugas; TW putuskan; PM putuskan tanpa alasan lalu APPROVED dengan alasan; baca change log. Web: TW buka form CR dan halaman CR berstatus PENDING_ANALYSIS.  
**Hasil diharapkan.** FTR-K05-03: CR APPROVED masuk change log dengan pemutus dan waktu, tertaut MoM, baseline, tugas; tanpa MoM atau impact ditolak; TW tak dapat memutuskan.  
**Hasil aktual dan bukti.** Sesuai pada 11 langkah (B-06). TW mencatat CR: 403; tanpa `momId`: 400; PM/TW isi impact: 403; impact kosong: 400; TW putuskan: 403; tanpa alasan: 400; semuanya dengan change log tak berubah. Alur sukses: PENDING_ANALYSIS, ANALYZED, APPROVED; entri log memuat `decidedBy`, `decidedAt`, `momId`, `baselineItemId`, `affectedTaskIds` (B-18, B-19). Web: form CR untuk TW 403 (B-20); TW pada CR PENDING_ANALYSIS: 0 form analisis, 0 form keputusan (B-21). Sesuai kontrak, `GET /change-log` memuat semua entri termasuk yang masih diproses; `control-data` mengecualikannya.  
**Hambatan dan tindak lanjut.** Baseline dan tugas masih mock E-3/E-4; uji ulang saat adapter live siap (#71, #72). Ponsel: detail CR 564 px (B-29). Penolakan TL memutuskan CR dan keputusan REJECTED tidak dijalankan pada uji ini.

### DEMO-04 (FM-04) Risiko, isu dan indikator
**Peran dan data awal.** PM, TL; risiko `...5555...0001` (PIC TL), isu `...0002` (PIC PM); proyek ...0014 (progres 48% vs target 45%) dan ...0016 (40% vs 60%).  
**Langkah.** PM catat risiko tanpa judul, tanpa PIC, lalu lengkap; TL catat risiko; TL ubah isu milik PM dan risiko miliknya; PM buka indikator kedua proyek; TL dan TW buka indikator; `PATCH` indikator. Web: form kosong, halaman isu milik PM oleh TL, ringkasan proyek oleh PM dan TL.  
**Hasil diharapkan.** FTR-K05-04: risiko OPEN tampil; kolom wajib kosong ditolak dan disorot; TL hanya ubah miliknya; indikator hanya hasil perhitungan.  
**Hasil aktual dan bukti.** Sesuai pada 13 langkah (B-07). Tanpa judul atau PIC: 400, daftar tak berubah; TL mencatat risiko: 403; TL ubah isu milik PM: 403 `TL hanya dapat mengubah risiko/isu yang PIC-nya dirinya`, data tak berubah; TL ubah miliknya: 200. Indikator: `ON_TRACK` (48 vs 45) dan `DELAYED` (40 vs 60), sumber E-3/E-4 berlabel mock (B-22). TL dan TW: 403 `Indikator proyek hanya dapat diakses oleh PM`. `PATCH` indikator: 405. UI: form kosong menampilkan galat "Judul wajib diisi" dan "Jenis wajib dipilih" (B-24); TL tak mengedit isu milik PM (B-25); TL tak melihat indikator (B-26).  
**Hambatan dan tindak lanjut.** Indikator memakai data mock sesuai spesifikasi sampai E-3/E-4 live. Ponsel: Risiko & Isu 815 px (B-30); halaman Proyek tidak melebar (B-31).

### DEMO-05 (FM-05) Data pengendalian untuk D-3
**Peran dan data awal.** TW (anggota), TW lain (bukan anggota); data hasil DEMO-03/04 pada proyek ...0014.  
**Langkah.** `GET /projects/{id}/control-data` dengan periode 30 hari ke belakang; `periodEnd` < `periodStart`; proyek `...0999`; bukan anggota; tanpa token; periode 2020 kosong.  
**Hasil diharapkan.** FTR-K05-05: 200 `riskIssues[]`, `changeLog[]`; 400 `INVALID_PERIOD`; 404 `PROJECT_NOT_FOUND`.  
**Hasil aktual dan bukti.** Sesuai pada 6 langkah (B-08): 200 berisi 3 risiko/isu dan 1 entri log (CR APPROVED; CR PENDING_ANALYSIS dikecualikan); 400 `INVALID_PERIOD`; 404 `PROJECT_NOT_FOUND`; 403 bukan anggota; 401 tanpa token; periode kosong 200 dengan 3 risiko/isu terbuka dan log kosong. Bentuk respons sama dengan `RiskIssueRecord` dan `ChangeLogRecord` pada `openapi.yaml`; field pembuat/pemutus (`createdBy`, `decidedBy`) tidak ikut, tetapi `picAccountId` ada karena bagian kontrak.  
**Hambatan dan tindak lanjut.** Konsumen D-3 belum diuji pada uji ini; uji ulang dengan D-3 nyata (acuan minggu 10: B-D3-01).

## 3. Pemeriksaan hak akses (AC 3)

| Aturan | Hasil | Bukti |
|---|---|---|
| TL/TW membuat rapat | 403, daftar tak berubah | B-04 |
| PM/TL menulis MoM | 403, MoM tak berubah | B-04 |
| TW memfinalkan MoM | 403 | B-04 |
| Bukan PIC ubah action item | 403 (TL dan PM) | B-05 |
| PM/TW analisis CR | 403 | B-06 |
| TW memutuskan CR | 403 | B-06 |
| TL ubah risiko milik orang lain | 403 | B-07 |
| TL/TW buka indikator | 403 | B-07 |
| Bukan anggota baca control-data | 403 | B-08 |
| Tanpa token | 401 | B-08 |

## 4. Tampilan ponsel (AC 4) dan temuan

Diukur pada 390x844 (Chromium, mode ponsel) setelah login sebagai peran terkait:

| Halaman | Lebar dokumen | Hasil |
|---|---|---|
| Rapat (DEMO-01) | 711 px | Meluber ke samping |
| Detail action item (DEMO-02) | 583 px | Meluber |
| Detail CR (DEMO-03) | 564 px | Meluber |
| Risiko & Isu (DEMO-04) | 815 px | Meluber |
| Ringkasan proyek + indikator (DEMO-04) | 390 px | Normal |

**Temuan (usulan tiket):** wadah tata letak utama melebar melampaui layar sehingga header ikut keluar layar (diukur pada Rapat dan Risiko). Tindakan masih dapat diselesaikan dengan menggulir ke samping, tetapi tampilan belum layak. Pemilik: m11-fe-01. Uji ulang dengan `demo_ui.py` pada tag `minggu-11`.

## 5. Ringkasan dan keterbatasan

- 56 langkah API sesuai harapan; 0 penyimpangan data pada pemeriksaan sebelum/sesudah.
- Semua layanan pasangan mock; belum ada bukti live untuk F-1, D-1, E-3, E-4, D-3.
- Waktu uji 16 Des 2026 pukul 09:08-09:09 WIB pada `dev`, bukan tag `minggu-11`. Dijalankan ulang jika tag berbeda.
- Bukti di sini dibuat oleh satu orang pada satu mesin dan belum direview; reviewer (Arya Raihan Hanif) perlu menjalankan skrip dan menyatakan diterima/perlu revisi.
- Tidak diuji: REJECTED pada CR, TL memutuskan CR, REVISION pada MoM, status `TODO` sebagai input.
