param(
    [Parameter(Mandatory=$true)][string]$BackupGzip,
    [Parameter(Mandatory=$true)][string[]]$BinaryLogs,
    [Parameter(Mandatory=$true)][string]$StopDateTime,
    [Parameter(Mandatory=$true)][string]$RecoveryDatabase,
    [Parameter(Mandatory=$true)][string]$ExpectedSha256,
    [string]$Mysql = 'mysql.exe',
    [string]$MysqlBinlog = 'mysqlbinlog.exe'
)
$ErrorActionPreference = 'Stop'
if ($RecoveryDatabase -notmatch '(_recovery|_test)$') { throw 'PITR hanya boleh menargetkan database yang berakhiran _recovery atau _test.' }
if (-not (Test-Path $BackupGzip)) { throw 'Berkas backup tidak ditemukan.' }
$actual=(Get-FileHash -Path $BackupGzip -Algorithm SHA256).Hash.ToLowerInvariant()
if ($actual -ne $ExpectedSha256.ToLowerInvariant()) { throw 'Checksum backup tidak cocok.' }
foreach ($log in $BinaryLogs) { if (-not (Test-Path $log)) { throw "Binary log tidak ditemukan: $log" } }
$temp=Join-Path $env:TEMP ('toko-pitr-'+[Guid]::NewGuid().ToString('N')+'.sql')
try {
    $input=[IO.File]::OpenRead((Resolve-Path $BackupGzip).Path)
    $gzip=[IO.Compression.GzipStream]::new($input,[IO.Compression.CompressionMode]::Decompress)
    $output=[IO.File]::Create($temp)
    $gzip.CopyTo($output);$output.Dispose();$gzip.Dispose();$input.Dispose()
    Write-Host "Memulihkan backup ke $RecoveryDatabase..." -ForegroundColor Yellow
    Get-Content -Path $temp -Raw | & $Mysql --database=$RecoveryDatabase
    if ($LASTEXITCODE -ne 0) { throw 'Pemulihan backup penuh gagal.' }
    foreach ($log in $BinaryLogs) {
        Write-Host "Replay $log sampai $StopDateTime..." -ForegroundColor Yellow
        & $MysqlBinlog --stop-datetime=$StopDateTime $log | & $Mysql --database=$RecoveryDatabase
        if ($LASTEXITCODE -ne 0) { throw "Replay binary log gagal: $log" }
    }
    Write-Host 'PITR selesai pada database pemulihan. Jalankan verifikasi tabel, hash audit, dan smoke test sebelum cutover.' -ForegroundColor Green
}
finally { if (Test-Path $temp) { Remove-Item $temp -Force } }
