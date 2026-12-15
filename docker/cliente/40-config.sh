#!/bin/sh
# Genera config.js para que el navegador sepa a qué dirección pedirle los datos (Nodo 2).
SERVER_URL="${SERVER_URL:-http://localhost:8082}"
cat > /usr/share/nginx/html/config.js <<CFG
// NODO 1 (CLIENTE): dirección del NODO 2 (SERVIDOR). Generado al iniciar el contenedor.
window.APP_CONFIG = {
    serverUrl: '${SERVER_URL}'
};
CFG
echo "config.js generado: serverUrl=${SERVER_URL}"
