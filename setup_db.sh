#!/bin/bash
set -e

echo "=== 1. อัปเดตระบบและติดตั้ง MySQL + NFS Server ==="
sudo rm -f /etc/apt/sources.list.d/cdrom.sources
sudo apt update
sudo apt install -y mysql-server nfs-kernel-server ufw

echo "=== 2. ตั้งค่า MySQL ให้รับการเชื่อมต่อภายนอก ==="
sudo sed -i 's/^bind-address.*/bind-address = 0.0.0.0/' /etc/mysql/mysql.conf.d/mysqld.cnf
sudo systemctl enable --now mysql
sudo systemctl restart mysql

echo "=== 3. สร้างฐานข้อมูล mydb, ผู้ใช้ webuser และตาราง tarot_cards ==="
sudo mysql << 'EOF'
CREATE DATABASE IF NOT EXISTS `mydb`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS 'webuser'@'%' IDENTIFIED BY 'Pass1234!';
GRANT ALL PRIVILEGES ON `mydb`.* TO 'webuser'@'%';
FLUSH PRIVILEGES;

USE `mydb`;
CREATE TABLE IF NOT EXISTS `tarot_cards` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `card_name` VARCHAR(255) NOT NULL,
  `image_path` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
EOF

echo "=== 4. ตั้งค่า NFS Server สำหรับเก็บรูปภาพกลาง ==="
sudo mkdir -p /srv/tarot_uploads
sudo chown -R www-data:www-data /srv/tarot_uploads
sudo chmod -R 775 /srv/tarot_uploads

if ! grep -q "/srv/tarot_uploads" /etc/exports; then
    echo "/srv/tarot_uploads 192.168.1.0/24(rw,sync,no_subtree_check,no_root_squash)" | sudo tee -a /etc/exports
fi
sudo exportfs -ra
sudo systemctl enable --now nfs-kernel-server

echo "=== 5. ตั้งค่า Firewall ==="
sudo ufw allow OpenSSH
sudo ufw allow 3306/tcp
sudo ufw allow from 192.168.1.0/24 to any port nfs
sudo ufw --force enable

echo "=== ติดตั้ง Database + NFS เสร็จสมบูรณ์! ==="
ip -4 addr show | grep "inet " | grep -v "127.0.0.1"