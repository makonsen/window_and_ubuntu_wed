#!/bin/bash
set -e

DB_HOST=${1:-127.0.0.1}
DB_PASS=${2:-Pass1234!}
REPO_URL="https://github.com/makonsen/window_and_ubuntu_wed.git"
CURRENT_USER=${SUDO_USER:-$USER}

echo "=== 1. ติดตั้ง Nginx, PHP 8.5 และ Git ==="
sudo apt update
sudo apt install -y nginx php8.5-fpm php8.5-mysql git

echo "=== 2. ตั้งค่าขนาดไฟล์อัปโหลดสูงสุด 50MB (Nginx & PHP) ==="
sudo sed -i '/http {/a\    client_max_body_size 55M;' /etc/nginx/nginx.conf
for dir in /etc/php/*/fpm/conf.d/; do
    echo "upload_max_filesize = 50M" | sudo tee "${dir}99-upload.ini" > /dev/null
    echo "post_max_size = 55M" | sudo tee -a "${dir}99-upload.ini" > /dev/null
done

echo "=== 3. ตั้งค่า Nginx เชื่อมต่อ PHP 8.5 และป้องกันการรันสคริปต์ใน uploads/ ==="
sudo tee /etc/nginx/sites-available/default > /dev/null << 'EOF'
server {
    listen 80 default_server;
    root /var/www/html;
    index index.php index.html;
    server_name _;

    location ^~ /uploads/ {
        location ~ \.php$ { deny all; }
    }

    location / {
        try_files $uri $uri/ =404;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.5-fpm.sock;
    }
}
EOF

echo "=== 4. ดึงโค้ดหน้าเว็บจาก Branch main มาติดตั้ง ==="
rm -rf /tmp/web_app
git clone -b main "$REPO_URL" /tmp/web_app
sudo rm -f /var/www/html/index.nginx-debian.html
sudo cp -f /tmp/web_app/index.php /tmp/web_app/admin.php /var/www/html/
sudo mkdir -p /var/www/html/uploads
rm -rf /tmp/web_app

echo "=== 5. สร้างไฟล์ config.php เชื่อมต่อ Database Server ==="
sudo tee /var/www/html/config.php > /dev/null << EOF
<?php
\$host    = '${DB_HOST}';
\$db_name = 'mydb';
\$db_user = 'webuser';
\$db_pass = '${DB_PASS}';
EOF

echo "=== 6. กำหนดสิทธิ์ไฟล์และโฟลเดอร์ (chmod 640 / 775) ==="
sudo chown -R "${CURRENT_USER}":www-data /var/www/html
sudo find /var/www/html -type d -exec chmod 755 {} \;
sudo find /var/www/html -type f -exec chmod 644 {} \;
sudo chown "${CURRENT_USER}":www-data /var/www/html/config.php
sudo chmod 640 /var/www/html/config.php
sudo chown -R www-data:www-data /var/www/html/uploads
sudo chmod 775 /var/www/html/uploads

echo "=== 7. รีสตาร์ทบริการทั้งหมด ==="
sudo nginx -t
sudo systemctl restart php8.5-fpm
sudo systemctl enable --now nginx && sudo systemctl restart nginx

echo "=== ติดตั้ง Web/Backend Server เสร็จสมบูรณ์! ==="