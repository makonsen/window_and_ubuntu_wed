$serversFile = Join-Path $PSScriptRoot "servers.txt"
$keyPath     = "C:\deploy\deploy_key"

if (-not (Test-Path $serversFile)) {
    Write-Host "[ERROR] servers.txt not found at $serversFile" -ForegroundColor Red
    exit 1
}

if (-not (Test-Path $keyPath)) {
    Write-Host "[ERROR] SSH key not found at $keyPath" -ForegroundColor Red
    exit 1
}

$servers = Get-Content $serversFile | Where-Object { $_.Trim() -ne "" }

foreach ($ip in $servers) {
    $ip = $ip.Trim()
    Write-Host ">>> Deploying to $ip ..." -ForegroundColor Cyan

    ssh -i $keyPath -o StrictHostKeyChecking=no -o ConnectTimeout=10 ubuntu@$ip "cd /var/www/html && git fetch origin main && git reset --hard origin/main && sudo chown -R www-data:www-data /var/www/html/uploads && sudo systemctl reload php8.5-fpm nginx"

    if ($LASTEXITCODE -eq 0) {
        Write-Host "[OK] Deployed $ip" -ForegroundColor Green
    } else {
        Write-Host "[FAIL] Failed to deploy $ip" -ForegroundColor Red
        exit 1
    }
}

Write-Host "=== All web nodes updated successfully! ===" -ForegroundColor Green