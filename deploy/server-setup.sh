#!/usr/bin/env bash
# SVC Repair — ติดตั้งแพ็กเกจบน Ubuntu (รันด้วย sudo หรือ root)
set -euo pipefail

export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get install -y nginx postgresql postgresql-contrib \
  php8.2-fpm php8.2-cli php8.2-pgsql php8.2-mbstring php8.2-xml php8.2-curl

systemctl enable nginx php8.2-fpm postgresql
systemctl restart php8.2-fpm postgresql nginx

echo "OK: nginx, postgresql, php8.2-fpm installed."
php -v
php -m | grep -i pgsql || true
