# E-5 Pengawasan, Rapat, Risiko & Perubahan

Modul E-5 pada proyek ERP PT Anaheim Nimbus Universal: rapat mingguan, MoM,
action item, dan data risiko/perubahan untuk D-3. Kebutuhan ada di
[doc/PRD.md](doc/PRD.md), kontrak API di [openapi.yaml](openapi.yaml).

**Stack:** Laravel 13, PHP 8.3+, MySQL (test memakai SQLite in-memory), Blade.

## Prasyarat

- PHP 8.3 atau lebih baru dengan `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`
- Composer 2
- MySQL 8 (atau MariaDB)
- Node.js, hanya untuk lint `openapi.yaml`

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
```

### Konfigurasi versi aplikasi

Versi aplikasi E-5 diatur melalui variabel `APP_VERSION` pada file `.env`.
Untuk menggunakan versi 0.5.0, tambahkan atau sesuaikan baris berikut:

```env
APP_VERSION=0.5.0
```

Setelah mengubah konfigurasi, jalankan:

```bash
php artisan config:clear
```

Nilai `APP_VERSION` dibaca melalui `config('app.version')` dan digunakan
pada header respons `X-E5-Version` serta catatan audit `appVersion`.

Apabila `APP_VERSION` tidak diatur, aplikasi menggunakan nilai bawaan
`dev`. Versi kontrak OpenAPI ditentukan secara terpisah melalui
`info.version` dalam `openapi.yaml`.


Buat database kosong `e5_pengawasan` di MySQL, lalu isi `DB_USERNAME` dan
`DB_PASSWORD` di `.env`. Session dan cache disimpan di file, jadi tabel
`sessions`, `cache`, dan `jobs` tidak diperlukan.

```bash
php artisan migrate:fresh --seed   # tabel E-5 + data fiktif tetap (PRD §10)
php artisan serve                  # http://localhost:8000
```

Buka http://localhost:8000/dev-login dan pilih akun mock.

Akun F-1 dan proyek D-1 **tidak** disimpan di database. Keduanya dibaca dari
`database/mocks/*.json` selama `INTEGRATION_MODE=mock` (lihat `config/e5.php`).
Data baseline E-3 dan tugas E-4 juga dibaca dari sana.

Semua ID fixture adalah UUID v7 tetap. Grup kedua menandai pemiliknya: `f101` akun F-1,
`d101` proyek D-1, `e301` baseline E-3, `e401` tugas E-4, dan `1111` sampai `6666` data E-5.

| Proyek | Nama | Keterangan |
|---|---|---|
| `019a0000-d101-7000-8000-000000000014` | Proyek Contoh Sistem Informasi | Aktif, indikator ON_TRACK |
| `019a0000-d101-7000-8000-000000000015` | Proyek Contoh Nonaktif | Nonaktif |
| `019a0000-d101-7000-8000-000000000016` | Proyek Contoh Terlambat | Aktif, indikator DELAYED |

| Akun | Peran | Proyek (akhiran ID) |
|---|---|---|
| `019a0000-f101-7000-8000-000000000007` | PM | …014, …016, …015 (nonaktif) |
| `019a0000-f101-7000-8000-000000000042` | TL | …014, …016 |
| `019a0000-f101-7000-8000-000000000091` | TW | …014, …016 |
| `019a0000-f101-7000-8000-000000000092` | TW | …015 (nonaktif) |

## Memanggil API

Gunakan Postman, dengan `php artisan serve` berjalan:

1. **Import** → `openapi.yaml` → *Postman Collection*. Semua endpoint dibuat, dengan
   `baseUrl` = `http://localhost:8000/api/v1`.
2. Collection → **Authorization** → *Bearer Token* → `mock-019a0000-f101-7000-8000-000000000007`. Sampai F-1
   merilis skema tokennya, token berbentuk `mock-<accountId>`. Ganti untuk bertindak
   sebagai akun lain dari tabel di atas.
3. Kirim mis. *GET /me* atau *GET /projects/{projectId}/meetings* dengan `projectId` = `019a0000-d101-7000-8000-000000000014`.

Import ulang setelah `openapi.yaml` berubah. Endpoint user story yang belum dibuat
mengembalikan `404 NOT_FOUND` sampai diimplementasikan.

Respons dikembalikan tanpa pembungkus `data`. Setiap error berbentuk `{ "code", "message" }`.

## Integrasi live (profil f1 dan d1)

Bawaannya semua integrasi memakai mock. Cara menyalakan F-1/D-1/E-3 yang asli ada di
[doc/INTEGRASI_LIVE.md](doc/INTEGRASI_LIVE.md). Endpoint detail D-1 (`GET /projects/{projectId}`)
hanya menerima Bearer berupa **JWT F-1** atau **token demo D-1**. Pilih salah satu profil:

| Profil | `.env` | Token yang dikirim E-5 ke D-1 |
|---|---|---|
| f1 + d1 | `F1_MODE=live`, `D1_MODE=live`, `D1_TOKEN=` (kosong) | JWT F-1 milik pengguna yang memanggil E-5, diteruskan apa adanya |
| d1 saja (F-1 tetap mock) | `D1_MODE=live`, `D1_TOKEN=<token-demo-D-1>` | Token demo D-1 (minta nilainya ke tim D-1, jangan di-commit) |

```env
D1_MODE=live
D1_BASE_URL=http://localhost:3000/api/v1
D1_TOKEN=<token-demo-D-1>   # kosongkan pada profil f1 + d1
```

Token lain (mis. `mock-...` atau nilai karangan) ditolak D-1 dengan 401. E-5 menjawabnya
**503 `UPSTREAM_UNAVAILABLE` "Layanan D-1 menolak kredensial E-5"**, bukan 404 `PROJECT_NOT_FOUND`.
Hal yang sama berlaku untuk 401/403 dari F-1 dan E-3. E-5 juga meneruskan `X-Request-Id` miliknya
ke setiap pemasok, sehingga log pemasok (mis. `correlationId` D-1) bisa dicocokkan dengan log dan audit E-5.

## Untuk D-3: API-K05-09

`GET /api/v1/projects/{projectId}/control-data?periodStart=YYYY-MM-DD&periodEnd=YYYY-MM-DD`

API-K05-09 sudah terimplementasi dan mengambil data risiko, isu, serta
change request langsung dari database E-5 melalui `ControlDataService`.
Endpoint ini bukan lagi stub dan tidak menggunakan data contoh tetap sebagai
sumber respons.

Data difilter berdasarkan `projectId` serta `periodStart` dan `periodEnd`
dengan batas periode inklusif dalam zona waktu WIB (UTC+7).
Risiko dan isu yang belum CLOSED tetap disertakan, sedangkan yang sudah
CLOSED disertakan apabila diperbarui dalam periode yang diminta.
Change request mengikuti aturan pemilihan berdasarkan status dan waktu
pencatatan atau keputusan sebagaimana dijelaskan dalam `openapi.yaml`.

Respons mengembalikan `riskIssues` dan `changeLog` tanpa pembungkus `data`.
Apabila tidak ada data yang sesuai, endpoint tetap mengembalikan HTTP 200
dengan kedua array kosong.

Token sementara: `Bearer mock-019a0000-f101-7000-8000-000000000007` (token layanan D-3 dari F-1 belum ada).

| Kasus | Request | Hasil |
|---|---|---|
| Berhasil | `019a0000-d101-7000-8000-000000000014`, `periodStart=2026-09-01&periodEnd=2026-09-30` | 200 |
| Periode terbalik | `periodStart=2026-09-30&periodEnd=2026-09-01` | 400 `INVALID_PERIOD` |
| Tanpa token | tanpa header `Authorization` | 401 |
| Bukan anggota | token `mock-019a0000-f101-7000-8000-000000000092` ke `019a0000-d101-7000-8000-000000000014` | 403 |
| Proyek tidak ada | `019a0000-d101-7000-8000-000000000999` | 404 `PROJECT_NOT_FOUND` |

Tanpa menjalankan Laravel: `npx @stoplight/prism-cli mock openapi.yaml -p 4010`, lalu
panggil `http://localhost:4010/api/v1/...`.

## Membaca jejak audit

Jejak audit E-5 disimpan dalam tabel `audit_events`. Setiap catatan
menyimpan informasi pelaku, waktu kejadian, aksi, objek yang berubah,
nilai sebelum dan sesudah perubahan, hasil, alasan, request ID,
serta versi aplikasi.

Catatan audit bersifat append-only. Setelah dibuat, catatan tidak
boleh diubah atau dihapus.

### API pembacaan audit

Kontrak OpenAPI v0.5.0 mendefinisikan endpoint:

`GET /api/v1/projects/{projectId}/audit-events`

Endpoint ini digunakan untuk membaca riwayat audit suatu proyek.
Implementasi API pembacaannya dikerjakan dalam Issue #43 (m9-be-05).

Filter opsional:
- `entityType`: jenis objek, misalnya `MOM` atau `CHANGE_REQUEST`.
- `entityId`: ID objek yang diaudit.
- `periodStart`: tanggal awal periode, format `YYYY-MM-DD`.
- `periodEnd`: tanggal akhir periode, format `YYYY-MM-DD`.

Contoh request setelah endpoint diimplementasikan:

```http
GET /api/v1/projects/019a0000-d101-7000-8000-000000000014/audit-events?entityType=MOM&periodStart=2026-11-01&periodEnd=2026-11-30
Authorization: Bearer mock-019a0000-f101-7000-8000-000000000007
```

Aturan pembacaan:
- Hanya PM dan TL anggota proyek yang boleh membaca audit.
- TW dan pengguna bukan anggota proyek mendapat HTTP 403.
- Proyek tidak ditemukan mendapat HTTP 404.
- Periode tidak valid atau terbalik mendapat HTTP 400.
- Hasil diurutkan dari waktu terlama ke terbaru.
- Periode menggunakan WIB (UTC+7) dengan batas inklusif.
- Timestamp respons menggunakan ISO 8601 UTC (`Z`).
- Respons berupa array JSON tanpa pembungkus `data`.
- Tidak ada rute untuk mengubah atau menghapus audit.

Contoh struktur respons tersedia di `examples/audit-events.json`.

## Test dan lint

### Menjalankan pengujian

Jalankan seluruh pengujian Laravel:

```bash
php artisan test
```

Pengujian menggunakan SQLite in-memory sehingga tidak memerlukan
database MySQL untuk menjalankan test suite.

### Pemeriksaan kontrak OpenAPI v0.5.0

Validasi kontrak API dan pemeriksaan whitespace:

```bash
npx --yes @redocly/cli@1 lint openapi.yaml
git diff --check
```

Kontrak mencakup dokumentasi HTTP 500 `INTERNAL_ERROR`,
HTTP 503 `UPSTREAM_UNAVAILABLE`, serta header respons
`X-Request-Id` dan `X-E5-Version`.

### Verifikasi minggu ke-9

Pengujian minggu ke-9 mencakup:
- Korelasi request ID dan versi aplikasi pada respons API.
- Pencatatan audit saat finalisasi MoM dan keputusan Change Request.
- Penolakan perubahan atau penghapusan catatan audit.
- Validasi kontrak OpenAPI v0.5.0.

Untuk memeriksa migrasi dan seeder pada database pengembangan
yang boleh direset, jalankan:

```bash
php artisan migrate:fresh --seed
```

**Perhatian:** Perintah `migrate:fresh` menghapus seluruh tabel
dan membuatnya kembali. Jangan jalankan pada database produksi
atau database yang berisi data penting.

CI (`.github/workflows/ci.yml`) menjalankan pengujian Laravel
dan lint OpenAPI pada setiap push dan pull request.

## Menambah endpoint

Ikuti [doc/DESIGN.md](doc/DESIGN.md) (aturan kode dan UI; agen AI membacanya lewat
`AGENTS.md` / `CLAUDE.md`).
Salin endpoint acuan `GET /projects/{projectId}/meetings`:
[MeetingController](app/Http/Controllers/Api/MeetingController.php),
[ListMeetingsRequest](app/Http/Requests/ListMeetingsRequest.php),
[MeetingPolicy](app/Policies/MeetingPolicy.php),
[MeetingResource](app/Http/Resources/MeetingResource.php),
[MeetingListTest](tests/Feature/MeetingListTest.php).
Perbarui `openapi.yaml` dalam pull request yang sama.
