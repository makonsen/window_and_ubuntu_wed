#!/bin/bash
set -e

if [ "$#" -lt 1 ]; then
    echo "วิธีใช้งาน: sudo ./setup_lb.sh <IP_WEB1> <IP_WEB2> ..."
    echo "ตัวอย่าง: sudo ./setup_lb.sh 192.168.1.58 192.168.1.59"
    exit 1
fi

echo "=== 1. อัปเดตระบบและติดตั้ง Nginx ==="
sudo rm -f /etc/apt/sources.list.d/cdrom.sources
sudo apt update
sudo apt install -y nginx ufw

echo "=== 2. สร้างรายการ Upstream Servers ==="
UPSTREAM_SERVERS=""
for IP in "$@"; do
    UPSTREAM_SERVERS+="    server $IP max_fails=2 fail_timeout=5s;\n"
done

sudo tee /etc/nginx/sites-available/default > /dev/null << EOF
upstream tarot_backend {
$(echo -e "$UPSTREAM_SERVERS")
}

server {
    listen 80 default_server;
    listen [::]:80 default_server;
    server_name _;

    client_max_body_size 50M;

    location / {
        proxy_pass http://tarot_backend;
        proxy_set_header Host \$host;
        proxy_set_header X-Real-IP \$remote_addr;
        proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto \$scheme;

        proxy_connect_timeout 3s;
        proxy_next_upstream error timeout http_500 http_502 http_503 http_504;
    }
}
EOF

echo "=== 3. ตรวจสอบและสั่งเปิดบริการ Nginx ==="
sudo nginx -t
sudo systemctl enable --now nginx
sudo systemctl restart nginx

echo "=== 4. ตั้งค่า Firewall ==="
sudo ufw allow OpenSSH
sudo ufw allow 'Nginx Full'
sudo ufw --force enable

echo "=== ติดตั้ง Load Balancer เสร็จสมบูรณ์! ==="
ip -4 addr show | grep "inet " | grep -v "127.0.0.1"