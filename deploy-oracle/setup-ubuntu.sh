#!/usr/bin/env bash
# Automated WordPress + Nginx + PHP-FPM + MariaDB + HTTPS setup for Model Disabled Society Rasuwa on Oracle Cloud
set -euo pipefail

DOMAIN="${1:-}"
ADMIN_EMAIL="${2:-modeldisabilitysocietyrasuwa@gmail.com}"
WP_DIR="/var/www/model-disabled-society-rasuwa-wp"
DB_NAME="rasuwa_ngo_wp"
DB_USER="rasuwa_wp_user"
DB_PASS="$(openssl rand -hex 18)"

if [ -z "$DOMAIN" ]; then
  echo "Usage: sudo bash setup-ubuntu.sh <domain> [admin-email]"
  exit 1
fi

export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get install -y nginx mariadb-server php-fpm php-mysql php-curl php-gd php-mbstring php-xml php-zip php-intl unzip curl certbot python3-certbot-nginx

mysql -e "CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -e "CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';"
mysql -e "GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';"
mysql -e "FLUSH PRIVILEGES;"

mkdir -p "$WP_DIR"
if [ ! -f "$WP_DIR/wp-load.php" ]; then
  curl -fsSL https://wordpress.org/latest.tar.gz -o /tmp/wp.tar.gz
  tar -xzf /tmp/wp.tar.gz -C /tmp
  cp -rn /tmp/wordpress/* "$WP_DIR/"
  rm -rf /tmp/wordpress /tmp/wp.tar.gz
fi

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO_ROOT="$(dirname "$SCRIPT_DIR")"
if [ -d "$REPO_ROOT/wp-content" ]; then
  cp -r "$REPO_ROOT/wp-content/themes" "$WP_DIR/wp-content/"
  cp -r "$REPO_ROOT/wp-content/plugins" "$WP_DIR/wp-content/"
  cp -r "$REPO_ROOT/wp-content/mu-plugins" "$WP_DIR/wp-content/"
  rm -rf "$WP_DIR/wp-content/plugins/sqlite-database-integration" "$WP_DIR/wp-content/db.php"
fi

if [ ! -f "$WP_DIR/wp-config.php" ]; then
  cp "$WP_DIR/wp-config-sample.php" "$WP_DIR/wp-config.php"
  sed -i "s/database_name_here/${DB_NAME}/" "$WP_DIR/wp-config.php"
  sed -i "s/username_here/${DB_USER}/" "$WP_DIR/wp-config.php"
  sed -i "s/password_here/${DB_PASS}/" "$WP_DIR/wp-config.php"
fi

chown -R www-data:www-data "$WP_DIR"
PHP_SOCK="$(find /run/php -name 'php*-fpm.sock' | head -n 1)"

cat > /etc/nginx/sites-available/rasuwa-ngo-wp <<EOF
server {
    listen 80;
    server_name ${DOMAIN};
    root ${WP_DIR};
    index index.php index.html;

    client_max_body_size 32M;

    location / {
        try_files \$uri \$uri/ /index.php?\$args;
    }

    location ~ \.php\$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:${PHP_SOCK};
    }

    location ~ /\.ht {
        deny all;
    }
}
EOF

ln -sf /etc/nginx/sites-available/rasuwa-ngo-wp /etc/nginx/sites-enabled/rasuwa-ngo-wp
nginx -t && systemctl reload nginx

if [[ ! "$DOMAIN" =~ ^[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+$ ]]; then
  certbot --nginx -d "$DOMAIN" --non-interactive --agree-tos -m "$ADMIN_EMAIL" --redirect || true
fi

echo "Done! Model Disabled Society Rasuwa WordPress is ready at https://${DOMAIN}"
