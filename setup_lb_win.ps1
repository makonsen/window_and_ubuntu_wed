# ===== แก้ไข Private IP ของ web1 และ web2 ตรงนี้ =====
$WEB1_IP = "172.31.37.33"
$WEB2_IP = "172.31.36.35"   # <--- เปลี่ยนเป็น Private IP จริงของ web2
# ====================================================

$ErrorActionPreference = "Stop"

Write-Host "=== 1. ดาวน์โหลดและติดตั้ง Nginx for Windows ===" -ForegroundColor Cyan
$nginxVersion = "1.26.2"
$zipUrl  = "https://nginx.org/download/nginx-$nginxVersion.zip"
$zipPath = "$env:TEMP\nginx.zip"
$extractPath = "C:\"

if (Test-Path "C:\nginx") {
    Write-Host "พบโฟลเดอร์ C:\nginx อยู่แล้ว กำลังหยุด Nginx เก่า (ถ้ามี)..." -ForegroundColor Yellow
    Stop-Process -Name "nginx" -Force -ErrorAction SilentlyContinue
} else {
    Invoke-WebRequest -Uri $zipUrl -OutFile $zipPath
    Expand-Archive -Path $zipPath -DestinationPath $extractPath -Force
    Rename-Item -Path "C:\nginx-$nginxVersion" -NewName "nginx"
    Remove-Item $zipPath -Force
}

Write-Host "=== 2. สร้างไฟล์ตั้งค่า C:\nginx\conf\nginx.conf ===" -ForegroundColor Cyan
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

Write-Host "=== 3. เปิดพอร์ต 80 ใน Windows Defender Firewall ===" -ForegroundColor Cyan
if (-not (Get-NetFirewallRule -DisplayName "Allow Nginx HTTP 80" -ErrorAction SilentlyContinue)) {
    New-NetFirewallRule -DisplayName "Allow Nginx HTTP 80" -Direction Inbound -Protocol TCP -LocalPort 80 -Action Allow | Out-Null
}

Write-Host "=== 4. ตรวจสอบไฟล์ตั้งค่าและเริ่มทำงาน Nginx ===" -ForegroundColor Cyan
Set-Location "C:\nginx"
.\nginx.exe -t
Start-Process -FilePath "C:\nginx\nginx.exe" -WorkingDirectory "C:\nginx" -WindowStyle Hidden

Write-Host "=== ติดตั้ง Windows Load Balancer เสร็จสมบูรณ์! ===" -ForegroundColor Green
Write-Host "กำลังกระจายโหลดไปที่: $WEB1_IP และ $WEB2_IP" -ForegroundColor Green