# NODO 1 - CLIENTE: Nginx sirve los archivos estáticos (CSS/JS) y reenvía
# las peticiones dinámicas por HTTP al NODO 2 (SERVIDOR)
FROM nginx:1.27-alpine

# La plantilla se procesa con envsubst al arrancar (usa ${SERVIDOR_IP} y ${SERVIDOR_PUERTO})
COPY docker/cliente/nginx.conf /etc/nginx/templates/default.conf.template

# Archivos estáticos del CLIENTE
COPY public/assets /usr/share/nginx/html/assets
