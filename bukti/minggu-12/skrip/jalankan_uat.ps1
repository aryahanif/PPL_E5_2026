# UAT minggu 12: jalankan dari akar repo, di jendela PowerShell biasa (skrip meminta input).
#   powershell -ExecutionPolicy Bypass -File bukti\minggu-12\skrip\jalankan_uat.ps1
# Semua layanan (F-1, D-1, E-3, E-4, E-5) harus sudah menyala. Database TIDAK di-reset.
$dir = $PSScriptRoot
$env:PYTHONUTF8 = '1'

python -c "import requests, playwright"
if ($LASTEXITCODE -ne 0) {
    Write-Host 'Paket belum terpasang. Jalankan dulu:'
    Write-Host '  python -m pip install requests playwright'
    Write-Host '  python -m playwright install chromium'
    exit 1
}

# Password hanya di memori proses ini, tidak ditulis ke file.
$rahasia = Read-Host 'Password akun uji F-1' -AsSecureString
$env:UAT_PASSWORD = (New-Object System.Net.NetworkCredential('', $rahasia)).Password

try {
    python "$dir\uat_api.py" --cek
    if ($LASTEXITCODE -ne 0) { Write-Host 'UAT tidak dijalankan. Perbaiki masalah di atas dulu.'; exit 1 }

    python "$dir\uat_ui.py" --uat 07 05
    python "$dir\uat_api.py"
    python "$dir\uat_ui.py" --uat 03
    python "$dir\uat_api.py" --laporan
}
finally {
    Remove-Item Env:UAT_PASSWORD -ErrorAction SilentlyContinue
}
