# Adapter live F-1 dan D-1

Status: adapter selesai dan teruji terhadap kontrak **F-1 v0.5.0** (commit 3ae9111) dan **D-1 v0.3.0**.
**Daftar anggota proyek masih belum disediakan siapa pun** (bagian 3). E-3 dan E-4 tetap mock.

## 1. Cara menyalakan

Tiap integrasi punya mode sendiri. `INTEGRATION_MODE` menjadi nilai bawaan, `F1_MODE`, `D1_MODE`,
`E3_MODE`, `E4_MODE` menimpanya satu per satu.

```env
INTEGRATION_MODE=mock
F1_MODE=live
D1_MODE=live

F1_BASE_URL=http://127.0.0.1:4100        # demo server F-1 tanpa /api/v1; kontrak F-1 memakai /api/v1
F1_JWT_SECRET=...                        # harus SAMA PERSIS dengan JWT_SECRET F-1; jangan di-commit
D1_BASE_URL=http://localhost:3000/api/v1
E5_PROJECT_MEMBERS_FILE=storage/app/project_members.json   # format: database/mocks/project_members.example.json
```

Token untuk D-1 (endpoint detail hanya menerima JWT F-1 atau token demo D-1):
- **Profil f1 + d1**: `F1_MODE=live`, `D1_TOKEN` dikosongkan. JWT F-1 pengguna diteruskan ke D-1.
- **Profil d1 tanpa F-1 live**: `D1_TOKEN=<token-demo-D-1>` (minta ke tim D-1; jangan di-commit). Token
  karangan seperti `uji-e5` ditolak D-1 (401) dan E-5 menjawab 503 `UPSTREAM_UNAVAILABLE`.

`F1_ROLE_MAP` tidak perlu diisi: F-1 v0.5.0 sudah punya peran PM, TL, dan TW, sehingga peta bawaan
(`PM:PM,TL:TL,TW:TW`) cukup. Pilihan lain (`F1_SERVICE_TOKEN`, `D1_TOKEN`, `D1_ACTIVE_STATUSES`,
`UPSTREAM_TIMEOUT`) ada di `.env.example`. Nilai wajib yang kosong membuat aplikasi gagal saat pemakaian
pertama dengan nama variabelnya.

## 2. Perilaku

**F-1** (`HttpIdentityProvider`, `BearerTokenAuthenticator`, `Hs256Verifier`)
- API menerima `Authorization: Bearer <JWT F-1>`. Tanda tangan HS256 dan `exp` diperiksa lokal, lalu E-5
  bertanya ke `GET /identity/accounts/{accountId}` dengan token pengguna itu. **Peran (`roleCode`) dan nama
  (`name`) diambil dari jawaban F-1**, bukan dari token, sehingga akun yang dinonaktifkan atau diubah
  perannya langsung berlaku.
- Hanya akun `status: active` dengan peran terpetakan yang dikenali. Akun `inactive`/`locked` dan peran
  yang tidak dipakai E-5 (CEO, COO, CTO, CFO, ADMIN, AM, EMPLOYEE, SPECIALIST) dianggap tidak ada.
- Token `mock-<id>` ditolak (401) dan `/dev-login` menjadi 404 saat F-1 live. Halaman web memakai login F-1
  di `/login` (lihat **Login halaman web** di bawah).
- F-1 mati atau 5xx: 503 `UPSTREAM_UNAVAILABLE`, bukan "akun tidak ditemukan".
- F-1 menolak kredensial (401/403) dibedakan menurut tujuannya:
  - **Autentikasi**: F-1 menolak JWT milik pengguna itu sendiri (mis. sudah dicabut). Pengguna dianggap
    belum login: 401 `UNAUTHORIZED`.
  - **Membaca data akun** (peserta, PIC, daftar anggota) dengan token pengguna atau `F1_SERVICE_TOKEN`:
    503 `UPSTREAM_UNAVAILABLE` "Layanan F-1 menolak kredensial E-5", bukan "akun tidak ditemukan".

**Login halaman web** (`Web\F1LoginController`, `/login`)
- Hanya aktif saat `F1_MODE=live`. Saat mock, `/login` dialihkan ke `/dev-login`; pengunjung yang belum
  login dialihkan ke `/login` (live) atau `/dev-login` (mock).
- Form email/username + password dikirim ke F-1 `POST {F1_BASE_URL}/auth/login` (meneruskan `X-Request-Id`).
  `accessToken` diverifikasi dengan `F1_JWT_SECRET`, lalu akun dibaca dari `GET /identity/accounts/{id}`
  dengan token itu: hanya akun `active` berperan PM, TL, atau TW (`F1_ROLE_MAP`) yang boleh masuk.
- Berhasil: session dibuat ulang, `accountId` dan `f1Token` disimpan, diarahkan ke `/projects`.
- Pesan galat: 401 F-1 "Email/username atau password salah" (tidak menyebut mana yang salah); 403 F-1
  pesan dari F-1 (akun terkunci/nonaktif); peran lain "Akun ini tidak memiliki akses ke E-5"; F-1 mati,
  timeout, 5xx, atau token tidak dapat diverifikasi (biasanya `F1_JWT_SECRET` berbeda) "Layanan F-1 tidak
  tersedia, coba lagi nanti". Password tidak pernah dicatat ke log, token juga tidak.
- Maksimal 5 percobaan per menit per IP + username; selebihnya "Terlalu banyak percobaan masuk".
- Setiap request halaman memverifikasi ulang `f1Token` seperti token API (tanda tangan, `exp`, status dan
  peran terbaru dari F-1). Token kedaluwarsa, dicabut, atau akun dinonaktifkan: kembali ke `/login`.
- Token di session diteruskan ke F-1, D-1, E-3, dan E-4 seperti Bearer token pada API.
- `POST /logout` mengakhiri session, membuat ulang token CSRF, dan kembali ke halaman login sesuai mode.

**D-1** (`HttpProjectDirectory`)
- `GET /projects/{projectId}` **wajib Bearer token** (D-1 memeriksa keberadaannya). E-5 mengirim `D1_TOKEN`
  bila diisi; bila kosong, token F-1 milik pengguna yang sedang dilayani diteruskan. D-1 menolak
  kredensial (401/403): 503 `UPSTREAM_UNAVAILABLE` "Layanan D-1 menolak kredensial E-5", bukan
  404 `PROJECT_NOT_FOUND`. Hanya 400 dan 404 dari D-1 yang berarti "proyek tidak ada".
- **Aktif** = field `active` dari D-1 (REGISTERED = true). Bila jawaban tidak memuat `active`, status dibandingkan
  dengan `D1_ACTIVE_STATUSES` (bawaan REGISTERED). Bila keduanya berbeda, `active` dari D-1 yang dipakai.
- **Anggota** = `memberAccountIds` dari D-1 bila jawaban memuatnya (permintaan T-D1-02; belum ada di D-1).
  Bila tidak ada atau bentuknya salah, dipakai file anggota sementara (bagian 3).
- `GET /projects` (daftar) hanya dipakai untuk menemukan ID kandidat per status, semua halaman (limit 100).
  Tiap kandidat lalu dibaca lewat endpoint detail, karena daftar D-1 berisi baris mentah tanpa `active`.
  Isi baris mentah (termasuk `indicativeValue` dan `auditLogs`) tidak disimpan.
- Hanya UUID yang dikenali. ID lain (kode kanonis `202601`) dijawab 400 oleh D-1 dan menjadi "tidak ditemukan".
- D-1 mati atau 5xx: 503 `UPSTREAM_UNAVAILABLE`. Jawaban tak terduga: 503 `UPSTREAM_INVALID_RESPONSE`.

**Semua pemasok** (`UpstreamCall`)
- Tidak dapat dihubungi, 5xx, atau 401/403: 503 `UPSTREAM_UNAVAILABLE` dengan pesan yang menyebut
  layanannya (F-1, D-1, E-3). Pengecualian satu-satunya adalah autentikasi F-1 di atas.
- Header `X-Request-Id` permintaan E-5 ikut dikirim ke pemasok (tidak dikirim dari console/job).
  Nilai yang sama ada di header respons E-5, di log E-5 (`requestId`), dan di audit, sehingga log pemasok
  (mis. `correlationId` D-1) bisa dicocokkan.

## 3. Anggota proyek (belum ada sumber resmi)

| | Yang dimiliki | Kekurangan |
|---|---|---|
| D-1 v0.3.0 | `amEmployeeId`, `pmEmployeeId` (satu AM dan satu PM) | Tidak ada daftar anggota, tidak ada TL/TW. `pmEmployeeId` seed D-1 (`...7a01` sampai `...7a05`) tidak ada di F-1 (`employeeId` akun F-1 `...7a90` sampai `...7a97`), jadi PM tidak bisa diturunkan |
| F-1 v0.5.0 | Akun, `employeeId`, peran | Tidak tahu proyek; tidak ada pencarian akun berdasarkan `employeeId` |

Sementara itu `FileProjectMemberSource` membaca JSON `{"<projectId D-1>": ["<accountId F-1>"]}`. Gagal-tertutup:
file hilang atau proyek tak terdaftar berarti tidak ada anggota. Begitu D-1 menyediakan `memberAccountIds`
(T-D1-02), adapter langsung memakainya dan file tidak diperlukan lagi.

## 4. Catatan untuk F-1 dan D-1

F-1: seed F-1 tidak punya akun PM yang aktif (satu-satunya PM, Icha Aprilia, berstatus `inactive`), sehingga
login sebagai PM untuk E-5 tidak mungkin tanpa mengaktifkannya. Demo server tetap tanpa prefiks `/api/v1`.
Belum ada token layanan.

D-1: daftar `GET /projects` tidak memakai autentikasi dan mengembalikan baris mentah termasuk `indicativeValue`
dan `auditLogs`, padahal detail sudah dibersihkan serializer. Tidak ada status "ditutup", sehingga proyek yang
sudah ditutup D-3 tetap `active: true`. `limit` bawaan 3 tanpa batas atas.

## 5. Pengujian

`php artisan test` (468 test; test live memakai HTTP palsu berbentuk F-1 v0.5.0 dan D-1 v0.3.0,
`tests/Support/LiveIntegration.php`). Uji manual: F-1 demo asli (login dan JWT nyata untuk akun TL dan TW)
dengan stand-in D-1 v0.3.0, karena Prisma D-1 tidak dapat dipasang di lingkungan uji. D-1 asli belum pernah
dipanggil oleh adapter ini; jalankan sekali sebelum mengandalkannya.
