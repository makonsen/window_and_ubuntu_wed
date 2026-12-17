#!/bin/bash
set -e

if [ -z "$1" ]; then
    echo "วิธีใช้งาน: sudo ./setup_web.sh <PRIVATE_IP_DATABASE>"
    echo "ตัวอย่าง: sudo ./setup_web.sh 172.31.44.100"
    exit 1
fi

DB_IP=$1
REPO_URL="https://github.com/makonsen/window_and_ubuntu_wed.git"
BRANCH="main"

echo "=== 1. อัปเดตระบบและติดตั้ง Nginx + PHP 8.5 + NFS Client ==="
sudo rm -f /etc/apt/sources.list.d/cdrom.sources
sudo apt update
sudo apt install -y nginx php8.5-fpm php8.5-mysql php8.5-gd php8.5-mbstring git nfs-common ufw

echo "=== 2. ปรับขนาดอัปโหลดไฟล์เป็น 50MB (ป้องกันเขียนบรรทัดซ้ำ) ==="
sudo sed -i 's/upload_max_filesize = .*/upload_max_filesize = 50M/' /etc/php/8.5/fpm/php.ini
sudo sed -i 's/post_max_size = .*/post_max_size = 50M/' /etc/php/8.5/fpm/php.ini

if ! grep -q "client_max_body_size" /etc/nginx/nginx.conf; then
    sudo sed -i '/http {/a \    client_max_body_size 50M;' /etc/nginx/nginx.conf
fi

echo "=== 3. ล้างโฟลเดอร์เก่าและดึงโค้ดหน้าเว็บจาก branch: $BRANCH ==="
sudo rm -rf /var/www/html/* /var/www/html/.* 2>/dev/null || true
sudo git clone -b "$BRANCH" --single-branch "$REPO_URL" /var/www/html

echo "=== 4. สร้างไฟล์ config.php เชื่อมต่อ Database ($DB_IP) ==="
sudo tee /var/www/html/config.php > /dev/null << EOF
<?php
\$host    = '$DB_IP';
\$db_name = 'mydb';
\$db_user = 'webuser';
\$db_pass = 'Pass1234!';
EOF

echo "=== 5. ตั้งค่าสิทธิ์โฟลเดอร์ให้ Nginx (www-data) ==="
sudo chown -R www-data:www-data /var/www/html
sudo chmod -R 755 /var/www/html
sudo chmod 640 /var/www/html/config.php

echo "=== 6. เชื่อมต่อ NFS Shared Storage (/var/www/html/uploads) ==="
sudo mkdir -p /var/www/html/uploads
sudo chown www-data:www-data /var/www/html/uploads
sudo chmod 775 /var/www/html/uploads

if ! grep -q "/var/www/html/uploads" /etc/fstab; then
    echo "$DB_IP:/srv/tarot_uploads /var/www/html/uploads nfs defaults,_netdev 0 0" | sudo tee -a /etc/fstab
fi
sudo systemctl daemon-reload
sudo mount -a || echo "[คำเตือน] เมานต์ NFS ไม่สำเร็จ กรุณาเช็ก Security Group พอร์ต 2049"

echo "=== 7. ตั้งค่า Nginx Server Block ให้รองรับ index.php และ PHP 8.5 ==="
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

echo "=== 8. ตั้งค่า Firewall ==="
sudo ufw allow OpenSSH
sudo ufw allow 'Nginx Full'
sudo ufw --force enable

echo "=== ติดตั้ง Web Server เสร็จสมบูรณ์! ==="
echo "ตรวจสอบการเมานต์ NFS:"
df -h | grep uploads || echo "ยังไม่ได้เมานต์ NFS"
echo "ตรวจสอบการเชื่อมต่อ Database:"
sudo php -r 'require "/var/www/html/config.php"; new PDO("mysql:host=$host;dbname=$db_name", $db_user, $db_pass); echo "DB Connected OK!\n";' || echo "เชื่อมต่อ DB ไม่สำเร็จ"
echo "รายการไฟล์ใน /var/www/html:"
ls -la /var/www/html