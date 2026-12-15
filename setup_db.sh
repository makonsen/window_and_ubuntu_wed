#!/bin/bash
set -e

DB_PASS=${1:-Pass1234!}

echo "=== 1. ติดตั้ง MySQL 8.0 ==="
sudo apt update
sudo apt install -y mysql-server

echo "=== 2. เปิดให้เชื่อมต่อฐานข้อมูลจากเครื่อง Web Server ภายในเครือข่าย ==="
sudo sed -i "s/^bind-address.*/bind-address = 0.0.0.0/" /etc/mysql/mysql.conf.d/mysqld.cnf
sudo systemctl restart mysql

echo "=== 3. สร้างฐานข้อมูล ตาราง และบัญชีผู้ใช้ ==="
sudo mysql << EOF
CREATE DATABASE IF NOT EXISTS mydb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mydb;
CREATE TABLE IF NOT EXISTS tarot_cards (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE USER IF NOT EXISTS 'webuser'@'%' IDENTIFIED BY '${DB_PASS}';
GRANT SELECT, INSERT, UPDATE, DELETE ON mydb.* TO 'webuser'@'%';
FLUSH PRIVILEGES;
EOF

echo "=== ติดตั้ง Database Server เสร็จสมบูรณ์! ==="