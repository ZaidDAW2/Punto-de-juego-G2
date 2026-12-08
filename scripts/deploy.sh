#!/usr/bin/env bash
# Despliega el portal de Punto de Juego.
#   portal/ (sin src/) -> /var/www/html/   (lo que sirve Apache)
#   portal/src/        -> /var/www/src/    (código interno, fuera del DocumentRoot)
# Uso: ./scripts/deploy.sh   (desde cualquier carpeta)

set -euo pipefail

REPO_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
ORIGEN="$REPO_DIR/portal/"
DESTINO="/var/www/html/"
ORIGEN_SRC="$REPO_DIR/portal/src/"
DESTINO_SRC="/var/www/src/"

if [ ! -f "$ORIGEN/index.php" ] || [ ! -f "$ORIGEN_SRC/funciones.php" ]; then
    echo "Error: falta $ORIGEN/index.php o $ORIGEN_SRC/funciones.php" >&2
    exit 1
fi

echo "Copiando páginas: $ORIGEN -> $DESTINO"
sudo rsync -av --delete --exclude 'src/' --chmod=D755,F644 "$ORIGEN" "$DESTINO"

echo "Copiando código interno: $ORIGEN_SRC -> $DESTINO_SRC"
sudo rsync -av --delete --chmod=D755,F644 "$ORIGEN_SRC" "$DESTINO_SRC"

# Fedora (SELinux): etiqueta correcta para que Apache y FPM puedan leer.
if command -v restorecon >/dev/null 2>&1; then
    sudo restorecon -R "$DESTINO" "$DESTINO_SRC"
fi

echo "Comprobando respuesta HTTP..."
codigo=$(curl -s -o /dev/null -w "%{http_code}" http://localhost/ || true)
echo "http://localhost/ -> ${codigo:-sin respuesta (¿Apache parado?)}"