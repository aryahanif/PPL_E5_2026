#!/usr/bin/env bash
# Uji lokal E5 (bukan demo bersama): token D-3 dan pemasok yang tidak bisa dihubungi.
# Dipakai di salinan repo E-5 terpisah (DEV di bawah). Untuk mengulang: ubah DEV ke folder repo E-5 dan OUT ke lokasi log,
# lalu jalankan dari Linux/WSL/Git Bash dengan php, curl, python3, dan openssl tersedia.
set -u
DEV=/home/claude/w13/run/dev; OUT=/home/claude/w13/ev/uji-lokal-token-dan-pemasok-gagal-3fbc865.txt
hari() { python3 -c "import datetime,zoneinfo;d=datetime.datetime.now(zoneinfo.ZoneInfo('Asia/Jakarta'));H=['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'];B=['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];print(f'{H[d.weekday()]}, {d.day} {B[d.month-1]} {d.year} {d:%H:%M:%S} WIB')"; }
req() { # port token path
  local H="X-Tanpa-Token: 1"; [ -n "$2" ] && H="Authorization: Bearer $2"
  curl -s --noproxy 127.0.0.1 -D - -H "Accept: application/json" -H "$H" "http://127.0.0.1:$1$3" | grep -iE '^HTTP|^x-e5-version|^x-request-id|^\{' | cut -c1-300 | sed 's/^/    /'
}
start() { (cd $DEV/public && env "$@" php -S 127.0.0.1:${PORT} index.php >/dev/null 2>&1 &); sleep 2; }
stop() { pkill -f "php -S 127.0.0.1:${PORT}"; sleep 1; }
{
echo "Uji lokal E5 — token D-3 dan pemasok yang tidak bisa dihubungi (bukti minggu 13, sebelum demo)"
echo "Waktu      : $(hari)"
echo "Versi E5   : minggu-12 ($(git -C $DEV rev-parse HEAD)), branch dev; instans lokal 127.0.0.1 (php -S), SQLite berisi data seed mock E5"
echo "Skrip      : uji_lokal.sh (dilampirkan). Hanya pemasok yang diuji gagal yang diset live ke alamat mati 127.0.0.1:9;"
echo "             F1_JWT_SECRET pada kasus 2 adalah nilai uji lokal acak, BUKAN secret F-1."
echo "Catatan    : ini BUKAN demo dengan API nyata pasangan."
echo "------------------------------------------------------------"
P=019a0000-d101-7000-8000-000000000014; Q='periodStart=2026-12-01&periodEnd=2026-12-31'
D3TOK=mock-acc-pm-0007            # nilai E5_TOKEN di .env.example D-3 (main a4f581c)
E5MOCK=mock-019a0000-f101-7000-8000-000000000007   # token mock PM menurut seed E5 v0.6.0
echo; echo "Kasus 1 — E5 mode mock (INTEGRATION_MODE=mock): GET /api/v1/projects/$P/control-data?$Q"
PORT=8011; start INTEGRATION_MODE=mock APP_VERSION=minggu-12
echo "  1a. token D-3 '$D3TOK':"; req 8011 "$D3TOK" "/api/v1/projects/$P/control-data?$Q"
echo "  1b. token mock E5 '$E5MOCK':"; req 8011 "$E5MOCK" "/api/v1/projects/$P/control-data?$Q" 
stop
echo; echo "Kasus 2 — E5 dengan F-1 live (F1_MODE=live), endpoint yang sama"
PORT=8012; start INTEGRATION_MODE=mock F1_MODE=live F1_BASE_URL=http://127.0.0.1:9 F1_JWT_SECRET=nilai-uji-lokal-$(openssl rand -hex 16) APP_VERSION=minggu-12
echo "  2a. token D-3 '$D3TOK':"; req 8012 "$D3TOK" "/api/v1/projects/$P/control-data?$Q"
echo "  2b. token mock E5 '$E5MOCK':"; req 8012 "$E5MOCK" "/api/v1/projects/$P/control-data?$Q"
echo "  2c. tanpa token:"; req 8012 "" "/api/v1/projects/$P/control-data?$Q"
stop
: > $DEV/storage/logs/laravel.log
echo; echo "Kasus 3 — E-3 tidak bisa dihubungi (E3_MODE=live, E3_BASE_URL=http://127.0.0.1:9/api/v1), token mock PM"
PORT=8013; start INTEGRATION_MODE=mock E3_MODE=live E3_BASE_URL=http://127.0.0.1:9/api/v1 APP_VERSION=minggu-12
echo "  3a. GET /api/v1/projects/$P/indicator (butuh target E-3):"; req 8013 "$E5MOCK" "/api/v1/projects/$P/indicator"
echo "  3b. GET /api/v1/projects/$P/meetings (tidak butuh E-3):"; req 8013 "$E5MOCK" "/api/v1/projects/$P/meetings"
stop
P2=01924b1e-7f32-7a81-9b12-45e8a1234567
echo; echo "Kasus 4 — D-1 tidak bisa dihubungi (D1_MODE=live, D1_BASE_URL=http://127.0.0.1:9/api/v1), token mock PM"
PORT=8014; start INTEGRATION_MODE=mock D1_MODE=live D1_BASE_URL=http://127.0.0.1:9/api/v1 APP_VERSION=minggu-12
echo "  4a. GET /api/v1/projects/$P2/meetings:"; req 8014 "$E5MOCK" "/api/v1/projects/$P2/meetings"
stop
echo; echo "Log E5 untuk kasus 3 dan 4 (storage/logs/laravel.log, baris WARNING; requestId sama dengan header X-Request-Id):"
grep -E 'WARNING' $DEV/storage/logs/laravel.log | sed -E 's/("error":"cURL error 7)[^"]*"/\1: koneksi ditolak"/' | cut -c1-260 | sed 's/^/    /'
} > $OUT 2>&1
echo "selesai: $OUT"
