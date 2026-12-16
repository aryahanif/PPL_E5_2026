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

Versi aplikasi E-5 dibaca melalui `config('app.version')` dan digunakan
pada header respons `X-E5-Version`, catatan audit `appVersion`, serta
footer halaman web.

Jika `APP_VERSION` tidak diisi, versi aplikasi diperoleh secara otomatis
melalui perintah Git:

```bash
git describe --tags --always
```

Untuk menggunakan versi otomatis, biarkan nilai berikut kosong pada `.env`:

```env
APP_VERSION=
```

Versi juga dapat ditentukan secara manual apabila diperlukan:

```env
APP_VERSION=0.6.0
```

Nilai manual diprioritaskan. Jika hasil `git describe` melebihi
50 byte, aplikasi menggunakan identitas commit dari perintah
`git rev-parse --short=12 HEAD` sebagai alternatif.

Jika Git tidak tersedia atau versi Git tidak dapat diperoleh,
aplikasi menggunakan nilai bawaan `dev`.

Nilai `APP_VERSION` manual sebaiknya tidak melebihi 50 karakter
agar sesuai dengan kapasitas kolom `app_version` pada tabel
`audit_events`.

Setelah mengubah konfigurasi, jalankan:

```bash
php artisan config:clear
```

Pada lingkungan deployment yang menggunakan configuration cache,
jalankan kembali `php artisan config:cache` setelah pembaruan versi.

Versi aplikasi dan versi kontrak OpenAPI merupakan dua hal berbeda.
Versi kontrak API ditentukan melalui `info.version` dalam `openapi.yaml`.

Buat database kosong `e5_pengawasan` di MySQL, lalu isi `DB_USERNAME` dan
`DB_PASSWORD` di `.env`. Session dan cache disimpan di file, jadi tabel
`sessions`, `cache`, dan `jobs` tidak diperlukan.

```bash
php artisan migrate:fresh --seed   # tabel E-5 + data fiktif tetap (PRD §10)
php artisan serve                  # http://localhost:8000
```

Buka http://localhost:8000/dev-login dan pilih akun mock.

Akun F-1 dan proyek D-1 **tidak** disimpan di database E-5.
Pada mode `mock`, data akun F-1, proyek D-1, baseline E-3,
dan tugas E-4 dibaca dari `database/mocks/*.json`.
Mode setiap layanan dapat diatur secara terpisah melalui
konfigurasi integrasi (lihat `config/e5.php`).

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

## Profil integrasi

E-5 mendukung mode `mock` dan `live` untuk layanan F-1, D-1,
E-3, dan E-4. `INTEGRATION_MODE` menentukan mode bawaan,
sedangkan `F1_MODE`, `D1_MODE`, `E3_MODE`, dan `E4_MODE`
dapat digunakan untuk mengatur setiap layanan secara terpisah.

### Alokasi port lokal

Jika seluruh layanan dijalankan pada satu laptop, gunakan
alokasi port berikut untuk menghindari konflik.

| Layanan | Fungsi | Port |
|---|---|---|
| E-5 | Pengawasan, rapat, risiko, dan perubahan | 8000 |
| E-3 | Baseline dan target progres | 8001 |
| E-4 | Tugas dan progres aktual | 8002 |
| D-1 | Data proyek | 3000 |
| F-1 | Identitas dan autentikasi | 4100 |

### Profil mock

Profil bawaan untuk pengembangan dan pengujian lokal tanpa
menjalankan layanan pemasok.

```env
INTEGRATION_MODE=mock
F1_MODE=mock
D1_MODE=mock
E3_MODE=mock
E4_MODE=mock
```

Data dibaca dari fixture pada `database/mocks/`.

### Profil live lokal

Gunakan konfigurasi berikut pada `.env` apabila seluruh layanan
pemasok tersedia secara lokal.

```env
INTEGRATION_MODE=live
F1_MODE=live
D1_MODE=live
E3_MODE=live
E4_MODE=live

F1_BASE_URL=http://127.0.0.1:4100
F1_JWT_SECRET=
D1_BASE_URL=http://localhost:3000/api/v1
E3_BASE_URL=http://localhost:8001/api/v1
E4_BASE_URL=http://localhost:8002/api/v1

E5_PROJECT_MEMBERS_FILE=storage/app/project_members.json
UPSTREAM_TIMEOUT=3
```

Demo server F-1 menggunakan URL tanpa prefiks `/api/v1`.
Sesuaikan URL dan prefiks setiap layanan dengan kontrak
serta konfigurasi server pemasok yang digunakan.

### Profil live dengan F-1 hosting

Jika F-1 dijalankan pada hosting, gunakan konfigurasi profil
live lokal dan sesuaikan variabel berikut:

```env
F1_BASE_URL=
F1_JWT_SECRET=
```

Isi `F1_BASE_URL` dengan URL resmi hosting F-1 dan
`F1_JWT_SECRET` dengan nilai yang disepakati bersama F-1.
Layanan D-1, E-3, dan E-4 tetap dapat dijalankan secara lokal.

### Variabel konfigurasi integrasi

| Variabel | Kebutuhan | Keterangan |
|---|---|---|
| `F1_BASE_URL` | Wajib saat F-1 live | URL layanan identitas |
| `F1_JWT_SECRET` | Wajib saat F-1 live | Harus sesuai dengan JWT_SECRET milik F-1 |
| `F1_SERVICE_TOKEN` | Opsional | Token layanan F-1 jika tersedia |
| `F1_ROLE_MAP` | Opsional | Pemetaan peran, bawaan PM:PM,TL:TL,TW:TW |
| `D1_BASE_URL` | Wajib saat D-1 live | URL layanan proyek |
| `D1_TOKEN` | Kondisional | Token D-1 jika token pengguna tidak dapat digunakan |
| `D1_ACTIVE_STATUSES` | Opsional | Status aktif bawaan REGISTERED |
| `E3_BASE_URL` | Wajib saat E-3 live | URL layanan baseline |
| `E3_TOKEN` | Opsional | Token pengganti token pengguna untuk E-3 |
| `E4_BASE_URL` | Wajib saat E-4 live | URL layanan tugas dan progres |
| `E5_PROJECT_MEMBERS_FILE` | Kondisional | Sumber sementara anggota proyek jika D-1 belum menyediakannya |
| `UPSTREAM_TIMEOUT` | Opsional | Batas waktu permintaan, bawaan 3 detik |

Jika `D1_TOKEN` atau `E3_TOKEN` tidak diisi, E-5 meneruskan
token pengguna kepada layanan terkait. E-4 menggunakan token
pengguna yang sedang dilayani.

#### Autentikasi pada mode campuran

Pemilihan mode setiap layanan dapat dilakukan secara terpisah,
tetapi kredensial yang digunakan harus tetap sesuai dengan
persyaratan layanan pemasok.

| Kombinasi | Ketentuan autentikasi |
|---|---|
| F-1 mock, D-1 live | Isi `D1_TOKEN` dengan token yang diterima D-1, seperti JWT F-1 atau token demo D-1 yang sah. |
| F-1 mock, E-3 live | Isi `E3_TOKEN` dengan token yang sah dan memiliki izin membaca baseline E-3. |
| F-1 mock, E-4 live | Token mock tidak memenuhi persyaratan JWT F-1 pada E-4. |
| F-1 live, D-1 live | Gunakan JWT pengguna dari F-1 atau `D1_TOKEN` yang sesuai. |
| F-1 live, E-3 live | Gunakan JWT pengguna yang memiliki izin atau `E3_TOKEN` yang sesuai. |
| F-1 live, E-4 live | JWT pengguna dari F-1 diteruskan kepada E-4. |

E-4 tidak memiliki konfigurasi token pengganti `E4_TOKEN`.
Untuk integrasi dengan E-4 nyata, gunakan F-1 live agar
token pengguna sesuai dengan kontrak autentikasi E-4.

Kombinasi mode yang dapat dikonfigurasi belum tentu dapat
digunakan tanpa kredensial dan data yang sesuai.

Jika D-1 belum menyediakan daftar anggota proyek, gunakan
`database/mocks/project_members.example.json` sebagai acuan
untuk membuat `storage/app/project_members.json`.
Pastikan ID proyek D-1 dan ID akun F-1 sesuai dengan data
layanan yang digunakan.

File anggota proyek yang tidak tersedia atau tidak memuat
proyek terkait menyebabkan pengguna tidak dikenali sebagai
anggota proyek.

Simpan seluruh kredensial pada `.env`. Jangan memasukkan
token atau JWT secret asli ke repository.

Setelah mengubah mode integrasi, jalankan:

```bash
php artisan config:clear
```

Saat F-1 menggunakan mode live, gunakan Bearer token yang sah
dari F-1 untuk mengakses API.

Halaman web masuk melalui `/login` memakai email/username dan
password akun F-1. E-5 meneruskannya ke `POST /auth/login` milik
F-1, memverifikasi JWT dengan `F1_JWT_SECRET`, dan hanya menerima
akun aktif berperan PM, TL, atau TW. Langkah mencoba secara lokal:

1. Jalankan demo server F-1 (`node demo/local-server.js` di repo
   PPL_F1) pada `http://127.0.0.1:4100`.
2. Isi `F1_JWT_SECRET` di `.env` E-5 dengan nilai `JWT_SECRET`
   F-1 yang sama persis, lalu `php artisan config:clear`.
3. Jalankan `php artisan serve` dan buka `http://127.0.0.1:8000/login`.
4. Masuk dengan akun demo F-1 berperan PM, TL, atau TW.

Halaman `/dev-login` hanya tersedia ketika F-1 menggunakan
mode mock; saat itu `/login` dialihkan ke `/dev-login`.

Konfigurasi profil live di atas merupakan panduan konfigurasi,
bukan bukti keberhasilan pengujian seluruh layanan secara live.

### Metadata sumber indikator

Sejak kontrak OpenAPI v0.6.0, API-K05-08 menyertakan metadata
`sources.target` dan `sources.actual` pada respons indikator.

Metadata mencakup:

- `service`: layanan pemasok E-3 atau E-4.
- `mode`: mode integrasi mock atau live.
- `fetchedAt`: waktu pembacaan nilai oleh E-5 dalam ISO 8601 UTC.

`fetchedAt` bukan waktu terakhir data diperbarui oleh pemasok.
Jika nilai target atau aktual tidak tersedia, nilai indikator
tetap null dan metadata sumber tetap disertakan.

Kegagalan layanan pemasok tidak boleh menghasilkan indikator
parsial yang dianggap sebagai data lengkap. Gangguan pemasok
dikembalikan sebagai HTTP 503 sesuai kontrak API.

Contoh respons tersedia pada `examples/project-indicator.json`.

## Memanggil API

Gunakan Postman, dengan `php artisan serve` berjalan:

1. **Import** → `openapi.yaml` → *Postman Collection*. Semua endpoint dibuat, dengan
   `baseUrl` = `http://localhost:8000/api/v1`.
2. Collection → **Authorization** → *Bearer Token*.
   - Mode F-1 mock: gunakan `mock-019a0000-f101-7000-8000-000000000007`
     atau akun mock lain dari tabel di atas.
   - Mode F-1 live: gunakan JWT yang sah dari F-1.
3. Kirim mis. *GET /me* atau *GET /projects/{projectId}/meetings* dengan `projectId` = `019a0000-d101-7000-8000-000000000014`.

Import ulang setelah `openapi.yaml` berubah. Endpoint user story yang belum dibuat
mengembalikan `404 NOT_FOUND` sampai diimplementasikan.

Respons dikembalikan tanpa pembungkus `data`. Setiap error berbentuk `{ "code", "message" }`.

## Penanganan kegagalan layanan pemasok

Konfigurasi layanan live dan autentikasi dijelaskan pada bagian
Profil integrasi. Panduan tambahan tersedia pada
[doc/INTEGRASI_LIVE.md](doc/INTEGRASI_LIVE.md).

Endpoint detail D-1 menerima Bearer token berupa JWT F-1 atau
token demo D-1 yang sah. Token mock atau token yang tidak valid
akan ditolak oleh layanan D-1.

Penolakan kredensial pemasok (HTTP 401/403) dikembalikan oleh
E-5 sebagai HTTP 503 `UPSTREAM_UNAVAILABLE`, misalnya
"Layanan D-1 menolak kredensial E-5", bukan 404 `PROJECT_NOT_FOUND`.

Ketentuan tersebut berlaku untuk layanan F-1, D-1, E-3, dan E-4
ketika E-5 membaca data pemasok. Penolakan token pengguna saat
proses autentikasi pengguna sendiri tetap menghasilkan HTTP 401.

E-5 juga meneruskan `X-Request-Id` ke layanan pemasok agar log
pemasok (misalnya `correlationId` pada D-1) dapat dicocokkan
dengan log dan catatan audit E-5.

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

### Pemeriksaan kontrak OpenAPI v0.6.0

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
