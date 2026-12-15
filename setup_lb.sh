#!/bin/bash
set -e

if [ "$#" -lt 1 ]; then
    echo "วิธีใช้งาน: ./setup_lb.sh <IP_WEB1> <IP_WEB2> ..."
    exit 1
fi

echo "=== 1. ติดตั้ง Nginx 1.24.0 ==="
sudo apt update
sudo apt install -y nginx

echo "=== 2. สร้างรายการเครื่อง Backend Pool ==="
UPSTREAM_SERVERS=""
for IP in "$@"; do
    UPSTREAM_SERVERS="${UPSTREAM_SERVERS}    server ${IP}:80;\n"
done

echo "=== 3. ตั้งค่า Nginx Load Balancer (Reverse Proxy) ==="
sudo tee /etc/nginx/sites-available/default > /dev/null << EOF
upstream web_backend {
$(echo -e "$UPSTREAM_SERVERS")}

server {
    listen 80 default_server;
    server_name _;
    client_max_body_size 55M;

    location / {
        proxy_pass http://web_backend;
        proxy_set_header Host \$host;
        proxy_set_header X-Real-IP \$remote_addr;
        proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto \$scheme;
    }
}
EOF

echo "=== 4. ตรวจสอบและรีสตาร์ท Nginx ==="
sudo nginx -t
sudo systemctl reload nginx

echo "=== ติดตั้ง Load Balancer เสร็จสมบูรณ์! ==="