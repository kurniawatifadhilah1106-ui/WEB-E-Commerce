$ErrorActionPreference = 'Stop'
Write-Host '=== Pemeriksaan keamanan statis Toko Online ===' -ForegroundColor Cyan
$issues = @()
if (-not (Select-String -Path '.gitignore' -Pattern '^\.env$' -Quiet)) { $issues += '.env belum dikecualikan dari Git.' }
if (Test-Path '.env') { Write-Host 'File .env ada; nilainya tidak akan ditampilkan.' -ForegroundColor Green }
$scan = Get-ChildItem -Path 'app','scripts','docs' -Recurse -File -Include *.php,*.ps1,*.md,*.json -ErrorAction SilentlyContinue |
    Where-Object { $_.FullName -notmatch 'laravel-reference' }
foreach ($file in $scan) {
    $hits = Select-String -Path $file.FullName -Pattern '(?i)(sk_live_[a-f0-9]{32,}|AIza[0-9A-Za-z_-]{30,}|-----BEGIN (RSA |EC )?PRIVATE KEY-----)' -AllMatches
    if ($hits) { $issues += "Pola rahasia perlu ditinjau: $($file.FullName)" }
}
if ($issues.Count) { $issues | ForEach-Object { Write-Error $_ }; exit 1 }
Write-Host 'Tidak ditemukan pola rahasia umum pada berkas yang dipindai. Ini bukan audit penetrasi.' -ForegroundColor Green
