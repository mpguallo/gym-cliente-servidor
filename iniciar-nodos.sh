#!/bin/bash
# Simula la arquitectura Cliente-Servidor con DOS NODOS en una sola máquina.
#   NODO 2 (SERVIDOR): PHP + PostgreSQL        -> http://localhost:8000
#   NODO 1 (CLIENTE):  HTML/CSS/JS estáticos   -> http://localhost:8081
# Uso: ./iniciar-nodos.sh [puerto_servidor] [puerto_cliente]

SERVER_PORT="${1:-8000}"
CLIENT_PORT="${2:-8081}"
ROOT="$(cd "$(dirname "$0")" && pwd)"

cat > "$ROOT/cliente/config.js" <<CFG
// NODO 1 (CLIENTE): dirección del NODO 2 (SERVIDOR).
// Cambia "serverUrl" por la IP/puerto real del servidor (ej. http://192.168.1.20).
window.APP_CONFIG = {
    serverUrl: 'http://localhost:$SERVER_PORT'
};
CFG

trap 'kill $SERVER_PID $CLIENT_PID 2>/dev/null; echo; echo "Nodos detenidos."' EXIT INT TERM

echo "=== NODO 2 - SERVIDOR en http://localhost:$SERVER_PORT ==="
CLIENT_ORIGIN="http://localhost:$CLIENT_PORT,http://127.0.0.1:$CLIENT_PORT" \
    php -S "localhost:$SERVER_PORT" -t "$ROOT/public" 2>&1 | sed 's/^/[NODO 2 SERVIDOR] /' &
SERVER_PID=$!

echo "=== NODO 1 - CLIENTE  en http://localhost:$CLIENT_PORT ==="
php -S "localhost:$CLIENT_PORT" -t "$ROOT/cliente" 2>&1 | sed 's/^/[NODO 1 CLIENTE ] /' &
CLIENT_PID=$!

echo
echo "Abre en el navegador: http://localhost:$CLIENT_PORT/   (Ctrl+C para detener ambos)"
wait
