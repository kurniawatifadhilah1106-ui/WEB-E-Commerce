param(
    [string]$Url = 'http://localhost:8080/',
    [int]$Requests = 100,
    [int]$Concurrency = 10
)
$ErrorActionPreference = 'Stop'
if ($Requests -lt 1 -or $Concurrency -lt 1) { throw 'Requests dan Concurrency harus lebih dari nol.' }
$results = [System.Collections.Concurrent.ConcurrentBag[object]]::new()
$jobs = @()
$started = [DateTime]::UtcNow
for ($i = 0; $i -lt $Requests; $i++) {
    while (@($jobs | Where-Object { $_.State -eq 'Running' }).Count -ge $Concurrency) {
        Start-Sleep -Milliseconds 100
        $done = @($jobs | Where-Object { $_.State -ne 'Running' })
        foreach ($job in $done) {
            try { $results.Add((Receive-Job -Job $job -ErrorAction Stop)) } catch { $results.Add([pscustomobject]@{ Status = 0; Ms = 0; Error = $_.Exception.Message }) }
            Remove-Job $job -Force
            $jobs = @($jobs | Where-Object { $_.Id -ne $job.Id })
        }
    }
    $jobs += Start-Job -ArgumentList $Url -ScriptBlock {
        param($Target)
        $watch=[Diagnostics.Stopwatch]::StartNew()
        try { $response=Invoke-WebRequest -Uri $Target -UseBasicParsing -TimeoutSec 20; $status=[int]$response.StatusCode; $errorText=$null }
        catch { $status=0; $errorText=$_.Exception.Message }
        $watch.Stop()
        [pscustomobject]@{ Status=$status; Ms=$watch.Elapsed.TotalMilliseconds; Error=$errorText }
    }
}
foreach ($job in $jobs) {
    try { $results.Add((Receive-Job -Job $job -Wait -ErrorAction Stop)) } catch { $results.Add([pscustomobject]@{ Status = 0; Ms = 0; Error = $_.Exception.Message }) }
    Remove-Job $job -Force
}
$elapsed=([DateTime]::UtcNow-$started).TotalSeconds
$data=@($results)
$ok=@($data | Where-Object { $_.Status -ge 200 -and $_.Status -lt 400 })
$times=@($data | Where-Object { $_.Ms -gt 0 } | ForEach-Object { $_.Ms } | Sort-Object)
$p95=if($times.Count){$times[[Math]::Min($times.Count-1,[Math]::Ceiling($times.Count*.95)-1)]}else{0}
[pscustomobject]@{ Url=$Url; Requests=$Requests; Success=$ok.Count; Failed=($Requests-$ok.Count); DurationSeconds=[Math]::Round($elapsed,2); RequestsPerSecond=[Math]::Round($Requests/[Math]::Max(.01,$elapsed),2); P95Milliseconds=[Math]::Round($p95,2) } | Format-List
