$ErrorActionPreference = 'Stop'

Write-Host '=== Toko Online CI4 - pemeriksaan lokal ===' -ForegroundColor Cyan
if (-not (Test-Path '.env')) {
    throw 'File .env belum ada. Salin file env menjadi .env dan isi database, baseURL, serta encryption key terlebih dahulu.'
}
if (-not (Get-Command composer -ErrorAction SilentlyContinue)) { throw 'Composer tidak ditemukan. Instal Composer dan pastikan masuk PATH.' }
if (-not (Get-Command php -ErrorAction SilentlyContinue)) { throw 'PHP tidak ditemukan di PATH. Tambahkan PHP XAMPP ke PATH.' }
$modules = (& php -m) -join "`n"
foreach ($module in @('mysqli','intl','mbstring','curl','fileinfo','openssl')) {
    if ($modules -notmatch "(?im)^$module$") { throw "Ekstensi PHP '$module' belum aktif di php.ini." }
}
Write-Host '[1/7] Memasang dependency Composer...' -ForegroundColor Yellow
composer install
Write-Host '[2/7] Membuat database uji terpisah...' -ForegroundColor Yellow
php scripts/create-test-database.php
$oldCi = $env:CI_ENVIRONMENT
$oldDb2 = [Environment]::GetEnvironmentVariable('database.default.database','Process')
try {
    [Environment]::SetEnvironmentVariable('database.default.database','toko_test','Process')
    $env:CI_ENVIRONMENT = 'testing'
    Write-Host '[3/7] Menjalankan migration pada toko_test...' -ForegroundColor Yellow
    php spark migrate
    if ($LASTEXITCODE -ne 0) { throw 'Migration database uji gagal.' }
    Write-Host '[4/7] Menjalankan PHPUnit termasuk tes MySQL...' -ForegroundColor Yellow
    $env:TOKO_RUN_DB_TESTS = '1'
    composer test
    if ($LASTEXITCODE -ne 0) { throw 'PHPUnit gagal. Jangan tandai fitur sebagai lulus.' }
    Write-Host '[5/7] Menjalankan uji konkurensi reservasi stok...' -ForegroundColor Yellow
    php tests/concurrency/reservation-race.php
    if ($LASTEXITCODE -ne 0) { throw 'Uji konkurensi gagal.' }
    Write-Host '[6/7] Menjalankan pemeriksaan statis dan helper...' -ForegroundColor Yellow
    php scripts/verify-static.php
    if ($LASTEXITCODE -ne 0) { throw 'Pemeriksaan statis gagal.' }
    Write-Host '[7/7] Selesai. Database uji terpisah: toko_test.' -ForegroundColor Green
    Write-Host 'Database aplikasi toko_ci4 tidak diubah oleh skrip ini.' -ForegroundColor Green
}
finally {
    Remove-Item Env:TOKO_RUN_DB_TESTS -ErrorAction SilentlyContinue
    [Environment]::SetEnvironmentVariable('database.default.database',$oldDb2,'Process')
    if ($null -eq $oldCi) { Remove-Item Env:CI_ENVIRONMENT -ErrorAction SilentlyContinue } else { $env:CI_ENVIRONMENT = $oldCi }
}
