#!/usr/bin/env bash
# Installer host gambar khusus (img.uteparts.id). Ubuntu 24.04.
set -Eeuo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
[[ $EUID -eq 0 ]] || { echo "Jalankan sebagai root" >&2; exit 1; }

read -r -p "Domain gambar [img.uteparts.id]: " DOMAIN
DOMAIN="${DOMAIN:-img.uteparts.id}"
read -r -p "Email Let's Encrypt: " EMAIL
read -r -p "Username admin panel [admin]: " ADMIN_USER
ADMIN_USER="${ADMIN_USER:-admin}"
read -r -s -p "Password admin panel: " ADMIN_PASS
echo

read -r -p "Pakai Cloudflare Tunnel + DNS-01 untuk sertifikat? (y/N): " USE_CF_DNS
if [[ "${USE_CF_DNS,,}" == "y" ]]; then
    USE_CF_DNS=1
    read -r -s -p "Cloudflare API Token (Zone:DNS:Edit, Zone:Zone:Read): " CF_API_TOKEN
    echo
    [[ -n "$CF_API_TOKEN" ]] || { echo "API token wajib untuk DNS-01" >&2; exit 1; }
else
    USE_CF_DNS=0
fi

APP_DIR=/srv/img/app
FILE_DIR=/srv/img/produk

export DEBIAN_FRONTEND=noninteractive
apt-get update -qq
apt-get install -y -qq nginx php-fpm php-sqlite3 php-gd certbot python3-certbot-nginx curl >/dev/null
if [[ "$USE_CF_DNS" -eq 1 ]]; then
    apt-get install -y -qq python3-certbot-dns-cloudflare >/dev/null
fi

# Socket baru tersedia SETELAH php-fpm terpasang & jalan.
PHP_VERSION="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
PHP_FPM_SOCK="/run/php/php${PHP_VERSION}-fpm.sock"
systemctl enable --now "php${PHP_VERSION}-fpm" >/dev/null 2>&1 || true
if [[ ! -S "$PHP_FPM_SOCK" ]]; then
    PHP_FPM_SOCK="$(find /run/php -name 'php*-fpm.sock' 2>/dev/null | head -1 || true)"
fi
[[ -n "$PHP_FPM_SOCK" ]] || { echo "PHP-FPM socket tidak ditemukan setelah instalasi" >&2; exit 1; }

install -d -m 0755 -o www-data -g www-data "$FILE_DIR"
install -d -m 0755 -o www-data -g www-data "$APP_DIR"
install -d -m 0755 -o www-data -g www-data /srv/img/logs
install -m 0644 -o www-data -g www-data "$SCRIPT_DIR/public/index.php" "$APP_DIR/index.php"
# Front-controller: /index.php harus ada di root Nginx.
ln -sfn "$APP_DIR/index.php" /srv/img/index.php

# Token mesin untuk cloud (dibuat sekali, ditampilkan di akhir).
MACHINE_TOKEN="$(openssl rand -hex 24)"

# Database awal + admin + token.
sudo -u www-data env ADMIN_USER="$ADMIN_USER" ADMIN_PASS="$ADMIN_PASS" MACHINE_TOKEN="$MACHINE_TOKEN" php -r '
$db=new PDO("sqlite:/srv/img/app/db.sqlite");
$db->exec("CREATE TABLE IF NOT EXISTS users (id INTEGER PRIMARY KEY AUTOINCREMENT, username TEXT UNIQUE, password TEXT, role TEXT, created_at TEXT)");
$db->exec("CREATE TABLE IF NOT EXISTS tokens (id INTEGER PRIMARY KEY AUTOINCREMENT, label TEXT, hash TEXT UNIQUE, created_at TEXT)");
$db->exec("CREATE TABLE IF NOT EXISTS logs (id INTEGER PRIMARY KEY AUTOINCREMENT, actor TEXT, action TEXT, sku TEXT, filename TEXT, ip TEXT, created_at TEXT)");
$db->exec("CREATE TABLE IF NOT EXISTS settings (key TEXT PRIMARY KEY, value TEXT)");
$u=$db->prepare("INSERT OR IGNORE INTO users(username,password,role,created_at) VALUES(?,?,?,?)");
$u->execute([getenv("ADMIN_USER"), password_hash(getenv("ADMIN_PASS"), PASSWORD_DEFAULT), "admin", date("Y-m-d H:i:s")]);
$t=$db->prepare("INSERT OR REPLACE INTO tokens(label,hash,created_at) VALUES(?,?,?)");
$t->execute(["cloud-vps", hash("sha256", getenv("MACHINE_TOKEN")), date("Y-m-d H:i:s")]);
$s=$db->prepare("INSERT OR REPLACE INTO settings(key,value) VALUES(?,?)");
$s->execute(["allowed_domains", "uteparts.id,www.uteparts.id,localhost,127.0.0.1"]);
'

cat > /etc/nginx/conf.d/ute-hotlink-map.conf <<'MAP'
map $http_referer $ute_hotlink_ok {
    default 0;
    "" 1;
    ~^https?://(?:www\.)?uteparts\.id(?::[0-9]+)?(/|$) 1;
    ~^https?://(?:www\.)?img\.uteparts\.id(?::[0-9]+)?(/|$) 1;
    ~^https?://localhost(?::[0-9]+)?(/|$) 1;
    ~^https?://127\.0\.0\.1(?::[0-9]+)?(/|$) 1;
}
MAP

cat > /etc/nginx/sites-available/img-uteparts <<NGINX
server {
    listen 80;
    server_name ${DOMAIN};
    root /srv/img;

    location /.well-known/acme-challenge/ { root /var/www/certbot; }

    location /produk/ {
        if (\$ute_hotlink_ok = 0) { return 403; }
        try_files \$uri =404;
        add_header Cache-Control "public, max-age=31536000, immutable";
    }

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ \.php\$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:${PHP_FPM_SOCK};
    }

    location ~ ^/produk/.*\.php\$ { deny all; }
}
NGINX

install -d -m 0755 /var/www/certbot/.well-known/acme-challenge
ln -sf /etc/nginx/sites-available/img-uteparts /etc/nginx/sites-enabled/img-uteparts
rm -f /etc/nginx/sites-enabled/default
nginx -t

if [[ "$USE_CF_DNS" -eq 1 ]]; then
    install -d -m 0700 /etc/letsencrypt
    cat > /etc/letsencrypt/cloudflare.ini <<INI
dns_cloudflare_api_token = ${CF_API_TOKEN}
INI
    chmod 0600 /etc/letsencrypt/cloudflare.ini
    certbot certonly --non-interactive --agree-tos --keep-until-expiring \
        --dns-cloudflare --dns-cloudflare-credentials /etc/letsencrypt/cloudflare.ini \
        -m "$EMAIL" -d "$DOMAIN" || true
else
    certbot certonly --webroot -w /var/www/certbot --non-interactive --agree-tos --keep-until-expiring \
        -m "$EMAIL" -d "$DOMAIN" || true
fi

# Mode Tunnel: TLS di-terminate Cloudflare edge. Origin tetap HTTP saja,
# jangan redirect HTTP→HTTPS (bisa loop lewat tunnel).
if [[ "$USE_CF_DNS" -eq 0 && -f "/etc/letsencrypt/live/${DOMAIN}/fullchain.pem" ]]; then
cat > /etc/nginx/sites-available/img-uteparts <<NGINX
server {
    listen 80;
    server_name ${DOMAIN};
    location /.well-known/acme-challenge/ { root /var/www/certbot; }
    location / { return 301 https://\$host\$request_uri; }
}
server {
    listen 443 ssl http2;
    server_name ${DOMAIN};
    root /srv/img;
    ssl_certificate /etc/letsencrypt/live/${DOMAIN}/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/${DOMAIN}/privkey.pem;

    location /produk/ {
        if (\$ute_hotlink_ok = 0) { return 403; }
        try_files \$uri =404;
        add_header Cache-Control "public, max-age=31536000, immutable";
    }
    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }
    location ~ \.php\$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:${PHP_FPM_SOCK};
    }
    location ~ ^/produk/.*\.php\$ { deny all; }
}
NGINX
fi

echo 'www-data ALL=(root) NOPASSWD: /usr/sbin/nginx -t, /usr/sbin/nginx -s reload' > /etc/sudoers.d/ute-img-nginx
chmod 0440 /etc/sudoers.d/ute-img-nginx
nginx -t
systemctl reload nginx

echo "SELESAI"
if [[ -f "/etc/letsencrypt/live/${DOMAIN}/fullchain.pem" ]]; then
    echo "Panel   : https://${DOMAIN}/panel"
else
    echo "[PERINGATAN] Sertifikat belum terbit. Cek DNS ${DOMAIN}: harus DNS-only (abu-abu di Cloudflare), bukan Proxied."
    echo "Panel sementara: http://${DOMAIN}/panel"
    echo "Setelah DNS diperbaiki, jalankan ulang: cd installers/image-host && sudo bash install.sh"
fi
echo "Admin   : ${ADMIN_USER}"
echo "Token mesin untuk cloud (simpan di Pengaturan → Integrasi):"
echo "${MACHINE_TOKEN}"
