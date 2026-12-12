### Hasil Dry-Run Uji Integrasi Minggu 10 (`INT-01` s.d. `INT-08`)

Berkas hasil eksekusi Newman tersimpan di `bukti/minggu-10/dry-run/`.

#### Ringkasan per Skenario
| Skenario | Status | Catatan Hasil & Penghambat |
| :--- | :---: | :--- |
| **INT-01** (D-1 → E-5) | **LULUS** | `/me` (`200`), penjadwalan rapat (`201 SCHEDULED`), baca ulang rapat (`200`), dan proyek `DRAFT` ditolak (`409 PROJECT_INACTIVE`). Prasyarat: akun PM F-1 aktif & `storage/app/project_members.json` terisi. |
| **INT-02** (E-3 → E-5) | **TERBLOKIR (#71)** | `INT-02a` ke E-3 live lulus (`200`), namun `INT-02b` (`400`) & `INT-02c` gagal karena `E3_MODE=live` belum diimplementasikan di E-5 sehingga `baselineItemId` live E-3 tidak dikenali oleh mock E-5. |
| **INT-03** (E-4 → E-5) | **LULUS** | `GET /indicator` (`200`) berhasil mencocokkan progres aktual menggunakan `E4_MODE=mock` (menunggu adapter `E4_MODE=live` di isu #72). |
| **INT-04** (E-5 → D-3) | **LULUS** | `GET /control-data` (`200`) mengembalikan array `riskIssues` dan `changeLog` sesuai rentang periode. |
| **INT-05** (Token & Peran) | **LULUS** | Akun `EMPLOYEE` ditolak `401 UNAUTHORIZED`, `TW` membaca audit ditolak `403 FORBIDDEN`, dan `TW` memanggil `plan.read` E-3 ditolak `403`. |
| **INT-06** (ID Tidak Dikenal) | **LULUS** | Proyek tidak dikenal ditolak `404 PROJECT_NOT_FOUND` dan `baselineItemId` palsu ditolak `400 VALIDATION_ERROR`. |
| **INT-07** (Layanan Mati) | **LULUS (INT-07a)** | Saat D-1 dimatikan, E-5 menjawab *fail-closed* `503 UPSTREAM_UNAVAILABLE` menyebut D-1 dalam **2,4 detik** (< 3 detik). `INT-07b` menunggu adapter live E-3/E-4 (#71, #72). |
| **INT-08** (Keputusan CR) | **TERBLOKIR (#71)** | `INT-08a` mengembalikan `409 INVALID_STATUS_TRANSITION` karena analisis CR (`INT-02b`) belum dapat transisi ke `ANALYZED`. |

#### Bukti Header (`X-Request-Id` & `X-E5-Version`)
| Request | HTTP | Waktu | X-Request-Id | X-E5-Version | Hasil |
| :--- | :---: | :---: | :--- | :--- | :---: |
| INT-01a D-1 langsung: proyek aktif | 200 | 3ms | `-` | `-` | LULUS |
| INT-01b E5: /me memuat proyek D-1 | 200 | 53ms | `58304681-e461-4365-a2ea-f594083a5f4a` | `minggu-9-58d7605` | LULUS |
| INT-01c E5: PM menjadwalkan rapat | 201 | 1260ms | `60a6c436-fe0d-4808-86a3-344a2e72be1e` | `minggu-9-58d7605` | LULUS |
| INT-01d E5: rapat terbaca ulang | 200 | 79ms | `92b60b15-655f-4f35-806f-bf2fadd7f793` | `minggu-9-58d7605` | LULUS |
| INT-01e E5: proyek DRAFT di D-1 ditolak | 409 | 50ms | `68fabae7-1d20-4b4a-bb82-1f59c7639448` | `minggu-9-58d7605` | LULUS |
| INT-03a E5: indikator sebelum | 200 | 115ms | `d1b6ddc5-2bfd-471f-933a-2526e27e6c54` | `minggu-9-58d7605` | LULUS |
| INT-03b E-4 langsung: progres sebelum | 200 | 40ms | `-` | `-` | LULUS |
| INT-03c E-4 langsung: daftar tugas (pilih satu untuk diselesaikan) | 200 | 18ms | `-` | `-` | LULUS |
| INT-03d E5: indikator sesudah | 200 | 21ms | `a1f1bd7d-f0ab-4b9d-b19b-12cd03eb50ec` | `minggu-9-58d7605` | LULUS |
| INT-03e E-4 langsung: progres sesudah (cocokkan dengan E5) | 200 | 13ms | `-` | `-` | LULUS |
| INT-04a E5: control-data periode | 200 | 60ms | `d32c2dfc-2f89-4ac6-8640-36bb44cf17d4` | `minggu-9-58d7605` | LULUS |
| INT-05a E5: akun EMPLOYEE ditolak | 401 | 16ms | `784b9d56-93f2-4aca-a148-13e1536131a0` | `minggu-9-58d7605` | LULUS |
| INT-05b E5: TW membaca audit ditolak | 403 | 51ms | `1a8844d0-374f-41d3-8352-98956918244a` | `minggu-9-58d7605` | LULUS |
| INT-05c E-3 langsung: TW ditolak plan.read | 403 | 35ms | `2b9e694f-f566-42ad-ac74-3bfb2a93eb8d` | `-` | LULUS |
| INT-06a E5: proyek tidak ada di D-1 | 404 | 64ms | `eb21b5be-c097-47ab-8423-fad415715fad` | `minggu-9-58d7605` | LULUS |
| INT-06b E5: baselineItemId tidak dikenal E-3 | 400 | 91ms | `3b35533d-40cd-44fb-b0ac-ec52286d5720` | `minggu-9-58d7605` | LULUS |
| INT-02a E-3 langsung: planning-references (TL) | 200 | 37ms | `8f20191b-c376-425d-a826-9464a3b81fcb` | `-` | LULUS |
| INT-02b E5: TL menganalisis CR memakai baselineItemId E-3 | 400 | 73ms | `c38a0c6c-8017-4ef4-8a3f-20c8d305d197` | `minggu-9-58d7605` | GAGAL |
| INT-02c E5: change-log memuat rujukan baseline | 200 | 69ms | `b9cd5740-0fa0-4937-a26d-825af62589cb` | `minggu-9-58d7605` | GAGAL |
| INT-08a E5: PM memutuskan CR | 409 | 23ms | `511af01c-a564-4528-9b00-204c08287ca1` | `minggu-9-58d7605` | GAGAL |
| INT-07a E5 saat D-1 dimatikan | 503 | 2453ms | `9c825998-77a2-4d62-928c-cf59f9d6975b` | `minggu-9-58d7605` | LULUS |
| INT-07b E5 saat E-3/E-4 dimatikan | 503 | 2059ms | `248f1cb2-f219-4df8-a798-ce1fd1b56848` | `minggu-9-58d7605` | GAGAL |