# NODO 1 - CLIENTE: servidor web con archivos estáticos (HTML/CSS/JS). No hay PHP aquí.
FROM nginx:1.26-alpine

COPY cliente/ /usr/share/nginx/html/

# Al iniciar, escribe config.js con la dirección del servidor (variable SERVER_URL)
COPY docker/cliente/40-config.sh /docker-entrypoint.d/40-config.sh
RUN sed -i 's/\r$//' /docker-entrypoint.d/40-config.sh && chmod +x /docker-entrypoint.d/40-config.sh
