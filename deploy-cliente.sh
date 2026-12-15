#!/bin/bash

# Script para desplegar el CLIENTE en NODO 1
# Copia la carpeta cliente/ (HTML + CSS + JS estáticos, sin PHP) a un servidor web
# y le indica la dirección del SERVIDOR (NODO 2).
#
# Uso: ./deploy-cliente.sh [URL_o_IP_del_servidor]
#      ./deploy-cliente.sh 192.168.1.20          -> http://192.168.1.20
#      ./deploy-cliente.sh http://servidor:8000  -> tal cual

set -e

GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
BLUE='\033[0;34m'
NC='\033[0m'

echo -e "${BLUE}========================================${NC}"
echo -e "${BLUE}  Despliegue CLIENTE - NODO 1${NC}"
echo -e "${BLUE}========================================${NC}"
echo ""

# Variables configurables
CLIENTE_DIR="/var/www/gimnasio/cliente"
SERVER_ARG="${1:-192.168.1.20}"   # IP o URL del servidor por defecto

# Acepta "192.168.1.20" o una URL completa
case "$SERVER_ARG" in
    http://*|https://*) SERVER_URL="$SERVER_ARG" ;;
    *)                  SERVER_URL="http://$SERVER_ARG" ;;
esac
SERVER_URL="${SERVER_URL%/}"

SCRIPT_DIR="$(cd "$(dirname "$0")" && pwd)"
ORIGEN="$SCRIPT_DIR/cliente"

if [ ! -f "$ORIGEN/index.html" ]; then
    echo -e "${RED}❌ No se encontró $ORIGEN/index.html (carpeta cliente/ del proyecto)${NC}"
    exit 1
fi

echo -e "${YELLOW}Configurando CLIENTE para comunicarse con SERVIDOR en: $SERVER_URL${NC}"
echo ""

# Detectar usuario del servidor web según el sistema operativo
if [[ "$OSTYPE" == "darwin"* ]]; then
    WEB_USER="_www"; WEB_GROUP="_www"; USE_SUDO="sudo"
elif [ -f /etc/debian_version ]; then
    WEB_USER="www-data"; WEB_GROUP="www-data"; USE_SUDO="sudo"
elif [ -f /etc/redhat-release ]; then
    WEB_USER="apache"; WEB_GROUP="apache"; USE_SUDO="sudo"
else
    WEB_USER=$(whoami); WEB_GROUP=$(whoami); USE_SUDO=""
fi

# 1. Directorios
echo -e "${YELLOW}[1/4] Creando estructura de directorios...${NC}"
$USE_SUDO mkdir -p "$CLIENTE_DIR/public"
echo -e "${GREEN}✅ Directorios creados${NC}"

# 2. Archivos estáticos del cliente (index.html, config.js, assets/)
echo -e "${YELLOW}[2/4] Copiando archivos del cliente...${NC}"
$USE_SUDO cp -r "$ORIGEN/." "$CLIENTE_DIR/public/"
echo -e "${GREEN}✅ Cliente copiado a $CLIENTE_DIR/public${NC}"

# 3. Dirección del servidor (NODO 2)
echo -e "${YELLOW}[3/4] Escribiendo config.js con la dirección del servidor...${NC}"
cat > /tmp/gimnasio-config.js <<EOF
// NODO 1 (CLIENTE): dirección del NODO 2 (SERVIDOR).
window.APP_CONFIG = {
    serverUrl: '$SERVER_URL'
};
EOF
$USE_SUDO cp /tmp/gimnasio-config.js "$CLIENTE_DIR/public/config.js"
rm -f /tmp/gimnasio-config.js
echo -e "${GREEN}✅ config.js creado${NC}"

# 4. Permisos
echo -e "${YELLOW}[4/4] Configurando permisos...${NC}"
if id "$WEB_USER" &>/dev/null 2>&1; then
    $USE_SUDO chown -R "$WEB_USER:$WEB_GROUP" "$CLIENTE_DIR" 2>/dev/null || true
    echo -e "${GREEN}✅ Permisos configurados (usuario: $WEB_USER)${NC}"
else
    echo -e "${YELLOW}⚠️  Usuario $WEB_USER no encontrado, se deja el usuario actual${NC}"
fi
$USE_SUDO chmod -R 755 "$CLIENTE_DIR"

echo ""
echo -e "${GREEN}========================================${NC}"
echo -e "${GREEN}  Cliente desplegado exitosamente${NC}"
echo -e "${GREEN}========================================${NC}"
echo ""
echo -e "${BLUE}Próximos pasos:${NC}"
echo -e "1. Configura Nginx/Apache para servir archivos estáticos desde: $CLIENTE_DIR/public"
echo -e "2. En el SERVIDOR (NODO 2) agrega en su .env el origen de este cliente (CORS):"
echo -e "      CLIENT_ORIGIN=http://<IP-o-dominio-de-este-nodo>"
echo -e "   (el servidor PHP ya responde las cabeceras CORS; no las dupliques en Nginx/Apache)"
echo -e "3. Abre http://<IP-de-este-nodo>/ en el navegador"
echo ""
