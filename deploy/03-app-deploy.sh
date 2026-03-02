#!/usr/bin/env bash
# =============================================================================
# 03-app-deploy.sh
# Clona / actualiza d-traders en el servidor y deja la app lista.
# Válido tanto para el primer deploy como para actualizaciones posteriores.
#
# Uso (primer deploy):
#   sudo bash deploy/03-app-deploy.sh
#
# Uso (actualizar):
#   sudo bash /var/www/d-traders/deploy/03-app-deploy.sh
# =============================================================================
set -euo pipefail

# ── Variables — editar antes del primer deploy ────────────────────────────────
APP_DIR="/var/www/d-traders"
REPO_URL="git@github.com:TU_USUARIO/d-traders.git"   # ← cambiar
BRANCH="main"
PHP_USER="www-data"
# ─────────────────────────────────────────────────────────────────────────────

echo "================================================================="
echo " d-traders — Deploy"
echo "================================================================="

# ── 1. Clonar o actualizar el repositorio ────────────────────────────────────
if [ ! -d "${APP_DIR}/.git" ]; then
    echo ""
    echo "[1] Clonando repositorio..."
    git clone --branch "${BRANCH}" "${REPO_URL}" "${APP_DIR}"
else
    echo ""
    echo "[1] Actualizando repositorio..."
    git -C "${APP_DIR}" fetch origin
    git -C "${APP_DIR}" checkout "${BRANCH}"
    git -C "${APP_DIR}" pull origin "${BRANCH}"
fi

cd "${APP_DIR}"

# ── 2. Dependencias PHP (sin paquetes dev) ────────────────────────────────────
echo ""
echo "[2] Instalando dependencias PHP (producción)..."
composer install \
    --no-dev \
    --optimize-autoloader \
    --no-interaction \
    --quiet

# ── 3. Configuración .env ─────────────────────────────────────────────────────
if [ ! -f .env ]; then
    echo ""
    echo "[3] Creando .env desde plantilla..."
    cp .env.production.example .env
    php artisan key:generate --force --quiet
    echo ""
    echo "  ⚠  ACCIÓN REQUERIDA: edita /var/www/d-traders/.env"
    echo "     Rellena DB_PASSWORD y APP_URL antes de continuar."
    echo ""
    echo "     nano /var/www/d-traders/.env"
    echo ""
    echo "  Después vuelve a ejecutar este script."
    exit 0
fi

# ── 4. Permisos ───────────────────────────────────────────────────────────────
echo ""
echo "[4] Ajustando permisos..."
chown -R "${PHP_USER}:${PHP_USER}" "${APP_DIR}"
find "${APP_DIR}" -type f -exec chmod 644 {} \;
find "${APP_DIR}" -type d -exec chmod 755 {} \;
# storage y bootstrap/cache necesitan escritura por php-fpm
chmod -R 775 storage bootstrap/cache

# ── 5. Migraciones ────────────────────────────────────────────────────────────
echo ""
echo "[5] Ejecutando migraciones..."
php artisan migrate --force

# ── 6. Enlace simbólico storage ───────────────────────────────────────────────
echo ""
echo "[6] Enlace public/storage → storage/app/public..."
php artisan storage:link --quiet 2>/dev/null || true

# ── 7. Caché de producción ────────────────────────────────────────────────────
echo ""
echo "[7] Generando cachés de producción..."
php artisan config:cache  --quiet
php artisan route:cache   --quiet
php artisan view:cache    --quiet
php artisan event:cache   --quiet

# ── 8. Recargar PHP-FPM (activa el nuevo código sin downtime) ─────────────────
echo ""
echo "[8] Recargando PHP-FPM..."
systemctl reload php8.4-fpm

# ── Resumen ───────────────────────────────────────────────────────────────────
echo ""
echo "================================================================="
echo " ✓ Deploy completado"
echo "================================================================="
COMMIT=$(git -C "${APP_DIR}" log -1 --format="%h %s (%ar)")
echo "  Commit: ${COMMIT}"
echo "  App:    ${APP_DIR}"
echo ""
echo "  Verificar: curl -I http://tudominio.com/up"
echo ""
