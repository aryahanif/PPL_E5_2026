# Kartu skenario integrasi E-5 (Minggu 10)

Dokumen untuk isu m10-qa-01 (#76). Format mengikuti Template Minggu 10. Isian `[ ... ]` diisi saat sesi uji bersama atau setelah konfirmasi pasangan. Kolom **Hasil aktual** sengaja berisi "Belum diuji": hasil resmi baru diisi setelah sesi pertemuan 10 pada tag `minggu-10`.

---

## 0. Versi layanan dan mode (rujuk dari m10-pm-02)

| Layanan | Peran                                      | Repo dan SHA/tag                                                                    | Alamat uji (satu laptop) | Kontrak                                       | Mode pada uji                                                  |
| ------- | ------------------------------------------ | ----------------------------------------------------------------------------------- | ------------------------ | --------------------------------------------- | -------------------------------------------------------------- |
| E-5     | Konsumen D-1, E-3, E-4; produsen untuk D-3 | `aryahanif/PPL_E5_2026`, tag `minggu-10` → SHA `[git rev-parse minggu-10^{commit}]` | `:8000`                  | `openapi.yaml` v`[versi kontrak E5 pada tag]` | Aplikasi                                                       |
| D-1     | Produsen proyek                            | `iamhaekal23/d1-project-intake`, SHA `3d77f57`                                      | `:3000/api/v1`           | OpenAPI D-1 `0.3.0`                           | **Nyata**                                                      |
| F-1     | Identitas dan peran                        | `Izra29/PPL_F1`, SHA `66451a0`                                                      | `:4100` (demo)           | OpenAPI v0.7.0                                | **Nyata**                                                      |
| E-3     | Produsen baseline                          | SHA `1df6e72` (dev)                                                                 | `:8001/api/v1`           | v0.4.1                                        | `[Nyata bila adapter E5 #71 selesai; kalau belum: mock di E5]` |
| E-4     | Produsen progres dan tugas                 | SHA `eab1a9f`                                                                       | `:8002/api/v1`           | `3.0.3`                                       | `[Nyata bila adapter E5 #72 selesai; kalau belum: mock di E5]` |
| D-3     | Konsumen `control-data` E-5                | `[repo, SHA]`                                                                       | `[alamat]`               | memakai `openapi.yaml` E-5                    | `[Nyata/mock]`                                                 |

Reset dan seed E-5: `php artisan migrate:fresh --seed --seeder=FreshStartSeeder`; konfigurasi `.env`: `F1_MODE=live`, `D1_MODE=live`, `F1_BASE_URL`, `D1_BASE_URL`, `F1_JWT_SECRET`, `E5_PROJECT_MEMBERS_FILE`, **`D1_TOKEN` dikosongkan** (D-1 kini memeriksa JWT F-1; adapter meneruskan JWT pengguna). `APP_VERSION` diisi tag dan SHA.

**Akun uji (F-1):** PM `[akun PM aktif, lihat 1]`, TL `amaliyah.tl@…`, TW `maelani.tw@…`, EMPLOYEE `dwi.saputra@…`. **Proyek D-1:** `01924b1e-7f32-7a81-9b12-45e8a1234567` (REGISTERED), `01924b1e-7f32-7a81-9b12-45e8a1234004` (DRAFT), `01924b1e-0000-7000-8000-000000000999` (tidak ada).

---

## 1. Prasyarat implementasi dan penghambat (kondisi `dev` 1829324)

Hasil pemeriksaan sebelum sesi. Semua poin memengaruhi kartu di bawah.

| # | Temuan | Dampak | Pemilik | Kartu |
|---|---|---|---|---|
| P-1 | Seed F-1 66451a0 hanya punya satu akun PM (`icha.aprilia@…`) berstatus **inactive** | Tidak ada PM yang dapat login untuk alur E-5 | F-1 | INT-01, 03, 04, 07 |
| P-2 | E-5 **tidak meneruskan** `X-Request-Id` ke pemasok (tidak ada di `app/Integrations`) | Korelasi E-5 → D-1/E-3/E-4 tidak dapat dibuktikan di sisi pemasok | E-5 BE (usul: tambahkan ke #73) | INT-01, 02, 03 |
| P-3 | Adapter **E-3 dan E-4 live belum ada** (`E3_MODE=live` dan `E4_MODE=live` masih ditolak) | Data baseline dan progres masih mock di E-5 | E-5 BE (#71, #72) | INT-02, 03, 05c, 06b, 07b, 08 |
| P-4 | D-1 belum mengirim `memberAccountIds`; anggota proyek dari berkas `project_members.json` | PM, TL, TW dan proyek DRAFT harus terdaftar di berkas itu | D-1 / E-5 | INT-01, 05, 06 |
| P-5 | `D1_TOKEN` lama (`uji-e5`) ditolak D-1 yang memeriksa JWT | Harus kosong supaya JWT pengguna diteruskan | E-5 (bug-int-01) | semua yang memanggil D-1 |
| P-6 | D-1 **tidak mengaudit pembacaan proyek**; `X-Correlation-Id` hanya dikembalikan pada respons, dan log hanya mencatat galat | Korelasi di D-1 dibuktikan lewat header respons dan log E-5, bukan audit D-1 | D-1 | INT-01 |
| P-7 | `control-data` memuat `riskIssues[]` dan `changeLog[]`, **tanpa daftar MoM** | "Jumlah MoM" di laporan D-3 tidak dapat dicocokkan langsung | D-3 / E-5 | INT-04 |

**Cara korelasi yang diusulkan** (untuk disepakati dengan pasangan): E-5 mengirim `X-Request-Id` ke pemasok; D-1 mengembalikannya sebagai `X-Correlation-Id`; E-5 mencatat baris log per panggilan pemasok berisi `requestId`, layanan, status, dan durasi.

---

## 2. Kartu skenario

### INT-01 — D-1 ke E-5: proyek aktif dipakai untuk menjadwalkan rapat

**ID dan tujuan skenario:** INT-01; alur Pengelolaan proyek; membuktikan `projectId`, status `REGISTERED`, dan penanda `active` dari D-1 menentukan apakah E-5 menerima rapat; proyek DRAFT ditolak.

**Pelaksana dan kelompok pasangan:** Harits Fadhil Kurnia (233040077), kelompok E-5; pasangan D-1 `[nama]`; waktu `[tanggal, jam WIB]`.

**Prasyarat dan versi:** bagian 0. PM dan TL/TW terdaftar sebagai anggota proyek …1234567 dan PM terdaftar pada proyek …1234004. P-1, P-4, P-5 terpenuhi.

**Harapan sebelum uji:** D-1 menjawab 200 `status=REGISTERED`, `active=true`. E-5 `/me` memuat ID proyek D-1. `POST /projects/{id}/meetings` → 201 `SCHEDULED`. Proyek DRAFT → 409 `PROJECT_INACTIVE`. `X-Request-Id` respons E-5 sama dengan yang dikirim.

| Langkah dan aktor | Permintaan dan respons | Hasil pada konsumen |
|---|---|---|
| 1. PM memanggil D-1 langsung | `GET {d1}/projects/01924b1e-…1234567`, `X-Request-Id`; status `[ ]`; `X-Correlation-Id` `[sama/beda]`; bukti `[ ]` | — |
| 2. PM membuka E-5 | `GET {e5}/me`; status `[ ]`; bukti `[ ]` | `projectIds` memuat ID D-1 `[ya/tidak]` |
| 3. PM menjadwalkan rapat | `POST {e5}/projects/…1234567/meetings`; status `[ ]`; `X-Request-Id`/`X-E5-Version` `[ ]` | Rapat muncul pada `GET …/meetings` `[ ]` |
| 4. PM mencoba proyek DRAFT | `POST {e5}/projects/…1234004/meetings`; status `[ ]` | Tidak ada rapat baru `[ ]`; audit tidak berlaku (hanya finalisasi MoM dan keputusan CR yang diaudit) |

**Hasil aktual dan selisih:** Belum diuji.
**Titik terakhir yang terbukti:** `[layanan, ID rapat, hasil]`.
**Bug atau penghambat:** P-1 (F-1), P-2 (E-5), P-4, P-5. `[ID tiket]`.
**Uji ulang:** belum dilakukan.

---

### INT-02 — E-3 ke E-5: baseline dipakai pada analisis change request

**ID dan tujuan skenario:** INT-02; alur Pengelolaan proyek; membuktikan `baselineItemId` dari E-3 dipakai TL saat menganalisis CR, dan E-5 menyimpan rujukan yang sama beserta versi baseline.

**Pelaksana dan kelompok pasangan:** Harits Fadhil Kurnia (233040077), E-5; pasangan E-3 `[nama]`; `[waktu]`.

**Prasyarat dan versi:** bagian 0; adapter E-3 live E-5 (P-3, #71) terpasang; TL memiliki `plan.read` di E-3; CR berstatus PENDING_ANALYSIS `crId = [ID]` pada proyek …1234567 (dibuat dari MoM FINAL melalui `POST /change-requests`).

**Harapan sebelum uji:** E-3 menjawab 200 dengan `baselineId`, `baselineVersion`, dan `baselineItems[]`. `PATCH /change-requests/{crId}/analysis` dengan `baselineItemId` itu → 200 `ANALYZED`. `change-log` memuat `baselineItemId` yang sama. ID tidak dikenal E-3 → 400 (INT-06).

| Langkah dan aktor | Permintaan dan respons | Hasil pada konsumen |
|---|---|---|
| 1. TL membaca baseline E-3 | `GET {e3}/projects/…/planning-references`; status `[ ]`; `baselineVersion` `[ ]` | — |
| 2. TL menganalisis CR di E-5 | `PATCH {e5}/change-requests/{crId}/analysis` (`baselineItemId` dari langkah 1); status `[ ]`; requestId `[ ]` | CR berstatus ANALYZED `[ ]` |
| 3. Perubahan sumber: E-3 menaikkan versi baseline `[konfirmasi E-3]` | Versi sebelum `[ ]` / sesudah `[ ]` | Analisis berikutnya mencatat versi baru `[ ]` |
| 4. PM membaca change-log | `GET {e5}/projects/…/change-log`; status `[ ]` | `baselineItemId` (dan versi bila #71) cocok dengan E-3 `[ ]`; audit tidak berlaku untuk analisis |

**Hasil aktual dan selisih:** Belum diuji.
**Titik terakhir yang terbukti:** `[ ]`.
**Bug atau penghambat:** P-3 (#71), P-2. `[ID tiket]`.
**Uji ulang:** belum dilakukan.

---

### INT-03 — E-4 ke E-5: progres tugas memengaruhi indikator

**ID dan tujuan skenario:** INT-03; alur Pengelolaan proyek; membuktikan perubahan progres di E-4 terlihat pada `indicator` proyek di E-5 setelah tugas diselesaikan.

**Pelaksana dan kelompok pasangan:** Harits Fadhil Kurnia (233040077), E-5; pasangan E-4 `[nama]`; `[waktu]`.

**Prasyarat dan versi:** bagian 0; adapter E-4 live (P-3, #72); proyek …1234567 memiliki tugas di E-4; adapter E-3 live atau mock (target dari E-3).

**Harapan sebelum uji:** E-5 `GET …/indicator` menampilkan `actualProgress` sama dengan `progressPercentage` E-4 (pembulatan 1 desimal). Setelah satu tugas diselesaikan, `actualProgress` naik dan nilainya sama dengan E-4. Proyek tanpa tugas → `indicator: null`.

| Langkah dan aktor | Permintaan dan respons | Hasil pada konsumen |
|---|---|---|
| 1. PM membaca indikator awal | `GET {e5}/projects/…/indicator`; status `[ ]`; `actualProgress` `[ ]` | Dicatat sebagai nilai sebelum |
| 2. Baca progres E-4 | `GET {e4}/projects/…/deliverable-progress`; `progressPercentage` `[ ]` | Cocok dengan langkah 1 `[ ]` |
| 3. **Perubahan sumber:** satu tugas diselesaikan di E-4 | `[endpoint E-4 untuk menyelesaikan tugas; konfirmasi E-4]`; tugas `[ID]`; status `[ ]` | — |
| 4. PM membaca indikator ulang | `GET {e5}/projects/…/indicator`; `actualProgress` `[ ]` | Naik dan sama dengan E-4 `[ ]`; `indicator` `[ON_TRACK/DELAYED]` |

**Hasil aktual dan selisih:** Belum diuji.
**Titik terakhir yang terbukti:** `[ ]`.
**Bug atau penghambat:** P-3 (#72), P-1. Endpoint E-4 untuk menyelesaikan tugas belum diketahui. `[ID tiket]`.
**Uji ulang:** belum dilakukan.

---

### INT-04 — E-5 ke D-3: data pengendalian dibaca laporan

**ID dan tujuan skenario:** INT-04; alur Pengelolaan proyek; membuktikan `GET /projects/{id}/control-data` untuk periode WIB yang sama menghasilkan jumlah risiko dan change log yang cocok dengan yang tampil di D-3.

**Pelaksana dan kelompok pasangan:** Harits Fadhil Kurnia (233040077), E-5 (produsen); pasangan D-3 `[nama]`; `[waktu]`.

**Prasyarat dan versi:** bagian 0; D-3 `[SHA]`; token anggota proyek untuk D-3; periode `[periodStart, periodEnd]` (WIB, batas inklusif); minimal satu risiko/isu dan satu CR berstatus APPROVED/REJECTED/RECORDED pada periode itu.

**Harapan sebelum uji:** E-5 → 200 dengan `riskIssues[]` dan `changeLog[]` (CR PENDING_ANALYSIS dan ANALYZED tidak dikirim). Jumlah di D-3 sama dengan E-5. Periode terbalik → 400.

| Langkah dan aktor | Permintaan dan respons | Hasil pada konsumen |
|---|---|---|
| 1. TW/PM membaca data di E-5 | `GET {e5}/projects/…/control-data?periodStart=…&periodEnd=…`; status `[ ]`; jumlah risiko `[ ]`, jumlah change log `[ ]` | — |
| 2. D-3 memanggil E-5 | Permintaan dan respons D-3 `[diisi D-3]`; requestId `[ ]` | D-3 menyimpan data `[ ]` |
| 3. **Perubahan sumber:** E-5 mencatat satu risiko baru atau memutuskan satu CR | Aksi `[ ]`; status `[ ]`; audit `[eventId]` bila keputusan CR | Jumlah di E-5 bertambah satu `[ ]` |
| 4. D-3 memuat ulang laporan | Respons D-3 `[ ]` | Laporan menampilkan sumber, periode, waktu pembaruan, dan jumlah baru `[ ]` |

**Hasil aktual dan selisih:** Belum diuji.
**Titik terakhir yang terbukti:** `[ ]`.
**Bug atau penghambat:** P-1, P-7 (daftar MoM tidak ada di `control-data`; tanyakan ke D-3 bagaimana "jumlah MoM" diturunkan). `[ID tiket]`.
**Uji ulang:** belum dilakukan.

---

### INT-05 — Token atau peran tidak sesuai

**ID dan tujuan skenario:** INT-05; semua alur; membuktikan peran yang tidak berhak ditolak sesuai kontrak dan tidak ada perubahan data.

**Pelaksana dan kelompok pasangan:** Harits Fadhil Kurnia (233040077), E-5; pasangan F-1 `[nama]` dan E-3 `[nama]`; `[waktu]`.

**Prasyarat dan versi:** bagian 0; akun EMPLOYEE dan TW aktif di F-1; TW tidak memiliki `plan.read` di E-3.

**Harapan sebelum uji:** EMPLOYEE (peran yang tidak dipakai E-5) → 401 `UNAUTHORIZED`. TW pada `audit-events` → 403 `FORBIDDEN`. TW pada E-3 `planning-references` → 403 (provider); E-5 menandai data baseline **tidak tersedia**, bukan kosong. Data dan jumlah audit tidak berubah.

| Langkah dan aktor | Permintaan dan respons | Hasil pada konsumen |
|---|---|---|
| 1. EMPLOYEE | `GET {e5}/me`; status `[ ]` | Ditolak; tidak ada sesi `[ ]` |
| 2. TW | `GET {e5}/projects/…/audit-events`; status `[ ]` | Ditolak `[ ]` |
| 3. TW memicu pembacaan E-3 | `GET {e3}/projects/…/planning-references`; status `[ ]`; aksi E-5 yang memicu `[konfirmasi #75]` | E-5 menampilkan "data tidak tersedia" `[ ]` |
| 4. Periksa state | Jumlah rapat/CR/audit sebelum `[ ]` sesudah `[ ]` | Sama; tidak ada perubahan bisnis `[ ]` |

**Hasil aktual dan selisih:** Belum diuji.
**Titik terakhir yang terbukti:** `[ ]`.
**Bug atau penghambat:** langkah 3 menunggu P-3 (#71) dan #75. `[ID tiket]`.
**Uji ulang:** belum dilakukan.

---

### INT-06 — ID tidak dikenal

**ID dan tujuan skenario:** INT-06; alur Pengelolaan proyek; membuktikan E-5 tidak membentuk rujukan palsu untuk ID yang tidak dikenal pemasok.

**Pelaksana dan kelompok pasangan:** Harits Fadhil Kurnia (233040077), E-5; pasangan D-1 `[nama]`, E-3 `[nama]`, E-4 `[nama]`; `[waktu]`.

**Prasyarat dan versi:** bagian 0; CR berstatus PENDING_ANALYSIS `crId`; ID uji `01924b1e-0000-7000-8000-000000000999` (proyek) dan `019a0000-e301-7000-8000-00000000dead` (baselineItemId).

**Harapan sebelum uji:** proyek tidak ada di D-1 → 404 `PROJECT_NOT_FOUND`. `baselineItemId` tidak dikenal E-3 → 400, CR tetap PENDING_ANALYSIS. Proyek tidak dikenal E-4 dijawab 200 dengan 0% (temuan E-4); E-5 menampilkan `indicator: null`, bukan "terlambat".

| Langkah dan aktor | Permintaan dan respons | Hasil pada konsumen |
|---|---|---|
| 1. PM membuka proyek tidak dikenal | `GET {e5}/projects/…0999/meetings`; status `[ ]`; respons D-1 `[ ]` | Pesan jelas; tidak ada rapat tersimpan `[ ]` |
| 2. TL menganalisis CR dengan ID baseline tidak dikenal | `PATCH {e5}/change-requests/{crId}/analysis`; status `[ ]`; respons E-3 `[ ]` | Ditolak; CR tetap PENDING_ANALYSIS `[ ]` |
| 3. Proyek tanpa data di E-4 | `GET {e5}/projects/…/indicator`; respons E-4 `[ ]` | `indicator: null`, `actualProgress: null` `[ ]` |
| 4. Periksa state | Jumlah CR/rapat sebelum `[ ]` sesudah `[ ]` | Tidak ada referensi palsu `[ ]`; audit tidak bertambah |

**Hasil aktual dan selisih:** Belum diuji.
**Titik terakhir yang terbukti:** `[ ]`.
**Bug atau penghambat:** langkah 2 dan 3 pada layanan nyata menunggu #71 dan #72. `[ID tiket]`.
**Uji ulang:** belum dilakukan.

---

### INT-07 — Layanan mati atau timeout

**ID dan tujuan skenario:** INT-07; semua alur; membuktikan E-5 membatasi waktu tunggu 3 detik dan menandai data tidak tersedia, bukan "tidak ditemukan".

**Pelaksana dan kelompok pasangan:** Harits Fadhil Kurnia (233040077), E-5; pasangan D-1 `[nama]`, E-3 `[nama]`, E-4 `[nama]`; `[waktu]`.

**Prasyarat dan versi:** bagian 0; `UPSTREAM_TIMEOUT=3` (bawaan); layanan dapat dimatikan oleh pemiliknya.

**Harapan sebelum uji:** D-1 mati atau menggantung → 503 `UPSTREAM_UNAVAILABLE`, pesan menyebut D-1, dalam sekitar 3 detik (koneksi ditolak seketika). Setelah D-1 menyala, permintaan yang sama berhasil. E-3/E-4 mati → 503 yang menyebut layanan itu. Tidak ada data E-5 yang berubah.

| Langkah dan aktor | Permintaan dan respons | Hasil pada konsumen |
|---|---|---|
| 1. D-1 dimatikan, PM membuka E-5 | `GET {e5}/me`; status `[ ]`; durasi `[ ]` ms; log `[ ]` | Pesan "Layanan D-1 tidak dapat dihubungi" `[ ]` |
| 2. D-1 menggantung (menerima koneksi tanpa menjawab) | `GET {e5}/me`; status `[ ]`; durasi `[ ]` s | Dijawab dalam sekitar 3 s `[ ]` |
| 3. D-1 dinyalakan, ulangi langkah 1 | status `[ ]` | Berhasil tanpa memulai ulang E-5 `[ ]` |
| 4. E-3 atau E-4 dimatikan (D-1 hidup) | `GET {e5}/projects/…/indicator`; status `[ ]` | Pesan menyebut E-3/E-4 `[ ]`; data tidak berubah |

**Hasil aktual dan selisih:** Belum diuji.
**Titik terakhir yang terbukti:** `[ ]`.
**Bug atau penghambat:** langkah 4 menunggu P-3 (#71, #72). `[ID tiket]`.
**Uji ulang:** belum dilakukan.

---

### INT-08 (opsional) — Keputusan CR diteruskan ke E-3 dan E-4

**ID dan tujuan skenario:** INT-08; alur Pengelolaan proyek; membuktikan keputusan CR yang disetujui memicu versi baseline baru di E-3 atau dampak tugas di E-4.

**Pelaksana dan kelompok pasangan:** Harits Fadhil Kurnia (233040077), E-5; pasangan E-3 `[nama]`, E-4 `[nama]`; `[waktu]`.

**Prasyarat dan versi:** bagian 0; CR ANALYZED; **API penerapan revisi baseline E-3 dan perubahan aktif E-4 belum diketahui kontraknya**.

**Harapan sebelum uji:** PM memutuskan APPROVED → 200 dan event audit `CHANGE_REQUEST_DECIDED`. `[E-3: versi baseline naik; E-4: dampak pada tugas; konfirmasi kontrak]`.

| Langkah dan aktor | Permintaan dan respons | Hasil pada konsumen |
|---|---|---|
| 1. PM memutuskan CR | `PATCH {e5}/change-requests/{crId}/decision`; status `[ ]`; requestId `[ ]` | CR APPROVED `[ ]` |
| 2. Penerapan di pemasok | `[endpoint E-3/E-4]`; status `[ ]` | `[ ]` |
| 3. Versi sebelum dan sesudah | `baselineVersion` sebelum `[ ]` / sesudah `[ ]` | `[ ]` |
| 4. Audit | `GET {e5}/projects/…/audit-events`; event `[ ]` | `requestId` pada audit sama dengan permintaan `[ ]` |

**Hasil aktual dan selisih:** Belum diuji; **Terhambat** (kontrak pemasok belum ada).
**Titik terakhir yang terbukti:** langkah 1 dan 4 (sisi E-5) dapat dibuktikan.
**Bug atau penghambat:** kontrak E-3 dan E-4 untuk penerapan perubahan. `[ID tiket]`.
**Uji ulang:** belum dilakukan.

---

## 3. Rekap pengujian dan bukti (status awal sebelum sesi)

| ID dan kondisi | Layanan dan mode | Status serta hasil aktual | Bukti atau tiket |
|---|---|---|---|
| INT-01 Alur berhasil | D-1 → E-5; F-1 nyata, D-1 nyata | Belum diuji. Siap dijalankan setelah akun PM aktif tersedia (P-1) | `[ID bukti]`; P-1, P-2 |
| INT-02 Alur berhasil | E-3 → E-5; E-3 nyata, adapter E-5 menunggu | Belum diuji. **Terhambat** #71 | `[ ]`; #71 |
| INT-03 Perubahan sumber | E-4 → E-5; E-4 nyata, adapter E-5 menunggu | Belum diuji. **Terhambat** #72 dan endpoint E-4 | `[ ]`; #72 |
| INT-04 Alur berhasil | E-5 → D-3 | Belum diuji. Sisi E-5 siap; sisi D-3 `[ ]` | `[ ]`; P-7 |
| INT-05 Gagal atau ditolak | F-1 nyata, E-5, E-3 | Belum diuji. Langkah 1 dan 2 siap; langkah 3 menunggu #71 | `[ ]` |
| INT-06 Gagal atau ditolak | D-1, E-3, E-4 | Belum diuji. Langkah 1 siap; langkah 2 dan 3 menunggu #71 dan #72 | `[ ]` |
| INT-07 Gagal atau timeout | D-1 (dan E-3/E-4) | Belum diuji. Langkah 1 sampai 3 (D-1) siap; langkah 4 menunggu #71, #72 | `[ ]` |
| INT-08 (opsional) | E-5 → E-3/E-4 | Belum diuji. **Terhambat** kontrak pemasok | `[ ]` |

---

## 4. Cara menjalankan dan mengulang

Koleksi dan environment ada di `bukti/minggu-10/skrip/`. Isi kata sandi akun uji di Postman (jangan di-commit) dan `crId` setelah CR PENDING_ANALYSIS dibuat.

```powershell
npm install -g newman
newman run bukti\minggu-10\skrip\E5-minggu10.postman_collection.json -e bukti\minggu-10\skrip\E5-minggu10-live.postman_environment.json --folder "00 Login F-1" --folder "INT-01 D-1 ke E5" --reporters cli,json --reporter-json-export bukti\minggu-10\newman-INT-01.json
```

Folder: `INT-01 D-1 ke E5`, `INT-02 E-3 ke E5`, `INT-03 E-4 ke E5`, `INT-04 E5 ke D-3`, `INT-05 token dan peran`, `INT-06 ID tidak dikenal`, `INT-07 layanan mati (manual)`, `INT-08 (opsional) keputusan CR ke E-3/E-4`. Variabel `requestId` (UUID baru per permintaan, dikirim sebagai `X-Request-Id`) dan `version` (dari header `X-E5-Version`) terisi otomatis.

---

## 5. Pertanyaan untuk disepakati dengan pasangan

| Kepada | Pertanyaan |
|---|---|
| F-1 | Akun PM aktif untuk uji, atau cara lain agar PM dapat login |
| D-1 | Cara korelasi: cukup `X-Request-Id` dan `X-Correlation-Id` pada respons? Apakah D-1 akan mengirim `memberAccountIds`? |
| E-3 | Endpoint penerapan revisi baseline (INT-08); konfirmasi TW ditolak 403 pada `planning-references` |
| E-4 | Endpoint untuk menyelesaikan tugas (INT-03); perilaku proyek tidak dikenal (200 dengan 0%) |
| D-3 | Cara menurunkan "jumlah MoM" karena `control-data` tidak memuatnya; cara menyajikan sumber dan waktu pembaruan |
| E-5 BE | Meneruskan `X-Request-Id` ke pemasok (P-2); adapter #71 dan #72 |

---

## 6. Persetujuan (AC 2)

- [ ] PM — @aryahanif
- [ ] Pasangan D-1 — `[nama]`
- [ ] Pasangan E-3 — `[nama]`
- [ ] Pasangan E-4 — `[nama]`
- [ ] Pasangan D-3 — `[nama]`
- [ ] Pasangan F-1 — `[nama]`
