#!/bin/bash
set -e

if [ -z "$1" ]; then
    echo "วิธีใช้งาน: sudo ./setup_web.sh <IP_DATABASE>"
    echo "ตัวอย่าง: sudo ./setup_web.sh 192.168.1.65"
    exit 1
fi

DB_IP=$1
REPO_URL="https://github.com/makonsen/window_and_ubuntu_wed.git"

echo "=== 1. อัปเดตระบบและติดตั้ง Nginx + PHP 8.5 + NFS Client ==="
sudo rm -f /etc/apt/sources.list.d/cdrom.sources
sudo apt update
sudo apt install -y nginx php8.5-fpm php8.5-mysql php8.5-gd php8.5-mbstring git nfs-common ufw

echo "=== 2. ปรับขนาดอัปโหลดไฟล์เป็น 50MB ==="
sudo sed -i 's/upload_max_filesize = .*/upload_max_filesize = 50M/' /etc/php/8.5/fpm/php.ini
sudo sed -i 's/post_max_size = .*/post_max_size = 50M/' /etc/php/8.5/fpm/php.ini
sudo sed -i '/http {/a \    client_max_body_size 50M;' /etc/nginx/nginx.conf

echo "=== 3. ดึงโค้ดเว็บแอปพลิเคชันจากสาขา main ==="
sudo rm -rf /var/www/html/*
sudo git clone -b main "$REPO_URL" /var/www/html

echo "=== 4. ตั้งค่า config.php เชื่อมต่อ Database ($DB_IP) ==="
sudo tee /var/www/html/config.php > /dev/null << EOF
<?php
\$host    = '$DB_IP';
\$db_name = 'mydb';
\$db_user = 'webuser';
\$db_pass = 'Pass1234!';
EOF

sudo chown -R www-data:www-data /var/www/html
sudo chmod 640 /var/www/html/config.php

echo "=== 5. เชื่อมต่อ NFS Shared Storage (/var/www/html/uploads) ==="
sudo mkdir -p /var/www/html/uploads
if ! grep -q "/var/www/html/uploads" /etc/fstab; then
    echo "$DB_IP:/srv/tarot_uploads /var/www/html/uploads nfs defaults,_netdev 0 0" | sudo tee -a /etc/fstab
fi
sudo systemctl daemon-reload
sudo mount -a

echo "=== 6. ตั้งค่า Nginx Server Block สำหรับ PHP 8.5 ==="
sudo tee /etc/nginx/sites-available/default > /dev/null << 'EOF'
server {
    listen 80 default_server;
    listen [::]:80 default_server;

    root /var/www/html;
    index index.php index.html index.htm;
    server_name _;

    location / {
        try_files $uri $uri/ =404;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.5-fpm.sock;
    }

    location ~ /\.ht {
        deny all;
    }
}
EOF

sudo nginx -t
sudo systemctl enable --now php8.5-fpm nginx
sudo systemctl restart php8.5-fpm nginx

echo "=== 7. ตั้งค่า Firewall ==="
sudo ufw allow OpenSSH
sudo ufw allow 'Nginx Full'
sudo ufw --force enable

echo "=== ติดตั้ง Web Server เสร็จสมบูรณ์! ==="