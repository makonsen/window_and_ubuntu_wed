$WEB1_IP = "172.31.37.33"
$WEB2_IP = "172.31.xx.xx"

$ErrorActionPreference = "Stop"

Write-Host "=== 1. Download and install Nginx ===" -ForegroundColor Cyan
$nginxVersion = "1.26.2"
$zipUrl  = "https://nginx.org/download/nginx-$nginxVersion.zip"
$zipPath = "$env:TEMP\nginx.zip"

if (Test-Path "C:\nginx") {
    Write-Host "Stopping existing Nginx..." -ForegroundColor Yellow
    Stop-Process -Name "nginx" -Force -ErrorAction SilentlyContinue
} else {
    Invoke-WebRequest -Uri $zipUrl -OutFile $zipPath
    Expand-Archive -Path $zipPath -DestinationPath "C:\" -Force
    Rename-Item -Path "C:\nginx-$nginxVersion" -NewName "nginx"
    Remove-Item $zipPath -Force
}

Write-Host "=== 2. Write nginx.conf ===" -ForegroundColor Cyan
$nginxConf = @"
worker_processes  1;

events {
    worker_connections  1024;
}

http {
    include       mime.types;
    default_type  application/octet-stream;
    sendfile      on;
    keepalive_timeout  65;
    client_max_body_size 50M;

    upstream tarot_backend {
        server ${WEB1_IP}:80;
        server ${WEB2_IP}:80;
    }

    server {
        listen       80;
        server_name  _;

        location / {
            proxy_pass http://tarot_backend;
            proxy_set_header Host `$host;
            proxy_set_header X-Real-IP `$remote_addr;
            proxy_set_header X-Forwarded-For `$proxy_add_x_forwarded_for;
            proxy_set_header X-Forwarded-Proto `$scheme;
        }
    }
}
"@
Set-Content -Path "C:\nginx\conf\nginx.conf" -Value $nginxConf -Encoding ASCII

Write-Host "=== 3. Open Firewall Port 80 ===" -ForegroundColor Cyan
if (-not (Get-NetFirewallRule -DisplayName "Allow Nginx HTTP 80" -ErrorAction SilentlyContinue)) {
    New-NetFirewallRule -DisplayName "Allow Nginx HTTP 80" -Direction Inbound -Protocol TCP -LocalPort 80 -Action Allow | Out-Null
}

Write-Host "=== 4. Test and Start Nginx ===" -ForegroundColor Cyan
Set-Location "C:\nginx"
.\nginx.exe -t
Start-Process -FilePath "C:\nginx\nginx.exe" -WorkingDirectory "C:\nginx" -WindowStyle Hidden

Write-Host "=== Done! Load balancing to $WEB1_IP and $WEB2_IP ===" -ForegroundColor Green