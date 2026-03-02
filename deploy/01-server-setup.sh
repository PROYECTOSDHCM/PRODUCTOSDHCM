#!/usr/bin/env bash
# =============================================================================
# 01-server-setup.sh
# Configura un servidor Ubuntu 24.04 limpio para alojar d-traders (Laravel).
# Instala: nginx, php8.4-fpm, mysql8, composer, git, certbot.
#
# Uso:
#   chmod +x 01-server-setup.sh
#   sudo bash 01-server-setup.sh
# =============================================================================
set -euo pipefail

# ── Variables — editar antes de ejecutar ──────────────────────────────────────
DB_NAME="d_traders"
DB_USER="d_traders"
DB_PASS="CAMBIA_ESTA_CLAVE_SEGURA"   # ← obligatorio cambiar
APP_DIR="/var/www/d-traders"
# ─────────────────────────────────────────────────────────────────────────────

echo "================================================================="
echo " d-traders — Setup servidor EC2 Ubuntu 24.04"
echo "================================================================="

# ── 1. Actualizar sistema ─────────────────────────────────────────────────────
echo ""
echo "[1/8] Actualizando paquetes del sistema..."
apt update -y && apt upgrade -y
apt install -y curl unzip software-properties-common

# ── 2. Nginx ──────────────────────────────────────────────────────────────────
echo ""
echo "[2/8] Instalando Nginx..."
apt install -y nginx
systemctl enable nginx
systemctl start nginx

# ── 3. PHP 8.4 ───────────────────────────────────────────────────────────────
echo ""
echo "[3/8] Instalando PHP 8.4 y extensiones Laravel..."
add-apt-repository ppa:ondrej/php -y
apt update -y
apt install -y \
    php8.4-fpm \
    php8.4-cli \
    php8.4-mysql \
    php8.4-mbstring \
    php8.4-xml \
    php8.4-bcmath \
    php8.4-curl \
    php8.4-zip \
    php8.4-intl \
    php8.4-tokenizer \
    php8.4-pdo

systemctl enable php8.4-fpm
systemctl start php8.4-fpm

# ── 4. MySQL 8 ────────────────────────────────────────────────────────────────
echo ""
echo "[4/8] Instalando MySQL 8..."
apt install -y mysql-server
systemctl enable mysql
systemctl start mysql

echo "  Ejecutando mysql_secure_installation..."
mysql_secure_installation

echo "  Creando base de datos y usuario..."
mysql -u root <<SQL
CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\`
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost'
    IDENTIFIED BY '${DB_PASS}';

GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';

FLUSH PRIVILEGES;
SQL

echo "  ✓ Base de datos '${DB_NAME}' creada con usuario '${DB_USER}'"

# ── 5. Composer ───────────────────────────────────────────────────────────────
echo ""
echo "[5/8] Instalando Composer..."
curl -sS https://getcomposer.org/installer -o /tmp/composer-setup.php
EXPECTED_HASH="$(curl -sS https://composer.github.io/installer.sig)"
ACTUAL_HASH="$(php -r "echo hash_file('sha384', '/tmp/composer-setup.php');")"

if [ "$EXPECTED_HASH" != "$ACTUAL_HASH" ]; then
    echo "ERROR: Hash de Composer no coincide. Abortando."
    rm /tmp/composer-setup.php
    exit 1
fi

php /tmp/composer-setup.php --install-dir=/usr/local/bin --filename=composer --quiet
rm /tmp/composer-setup.php
echo "  ✓ Composer $(composer --version --no-ansi | head -1)"

# ── 6. Git ────────────────────────────────────────────────────────────────────
echo ""
echo "[6/8] Instalando Git..."
apt install -y git
echo "  ✓ $(git --version)"

# ── 7. Certbot ────────────────────────────────────────────────────────────────
echo ""
echo "[7/8] Instalando Certbot (Let's Encrypt)..."
apt install -y certbot python3-certbot-nginx
echo "  ✓ Certbot instalado"

# ── 8. Directorio de la aplicación ───────────────────────────────────────────
echo ""
echo "[8/8] Preparando directorio de la aplicación..."
mkdir -p "${APP_DIR}"
chown -R www-data:www-data "${APP_DIR}"
chmod 755 "${APP_DIR}"

# ── Resumen ───────────────────────────────────────────────────────────────────
echo ""
echo "================================================================="
echo " ✓ Setup completado"
echo "================================================================="
echo ""
echo "  PHP:      $(php -r 'echo PHP_VERSION;')"
echo "  Nginx:    $(nginx -v 2>&1)"
echo "  MySQL:    $(mysql --version)"
echo "  Composer: $(composer --version --no-ansi | head -1)"
echo "  App dir:  ${APP_DIR}"
echo ""
echo "  Próximos pasos:"
echo "  1. Generar clave SSH:  ssh-keygen -t ed25519 -C 'ec2-d-traders'"
echo "  2. Añadir clave pública como Deploy Key en GitHub"
echo "  3. Copiar deploy/02-nginx.conf a /etc/nginx/sites-available/d-traders"
echo "  4. Ejecutar deploy/03-app-deploy.sh"
echo ""
