# Dos nodos: CLIENTE y SERVIDOR

| Nodo | Contenedor | IP | Qué hace |
|------|------------|----|----------|
| SERVIDOR | `servidor` (Apache + PHP) | 172.30.0.10 | Lógica, reglas y respuestas HTML |
| CLIENTE | `cliente` (Nginx) | 172.30.0.20 | Interfaz: estáticos y envío de peticiones al SERVIDOR |
| Datos | `db` (PostgreSQL) | red interna | Solo accesible desde el SERVIDOR |

## Levantar

```bash
export DB_PASS=$(openssl rand -hex 12)
docker compose -p gimnasio -f docker/docker-compose.yml up -d --build
```

La primera vez se crean las tablas y se cargan 880 ejercicios y una rutina de ejemplo. Si ya
existía una base anterior, bórrela antes con `down -v` (ver abajo).

Abrir `http://localhost:8080`, o `http://IP_DE_ESTE_EQUIPO:8080` desde otro equipo de la misma red
(en macOS: `ipconfig getifaddr en0`). Las fotos de los ejercicios necesitan internet. Los nombres están en español
(`database/data/names_es.json`); las instrucciones, en inglés.

## Pruebas

```bash
docker run --rm -v "$PWD":/app -w /app composer:2 composer install --ignore-platform-req=ext-pdo_pgsql
docker compose -p gimnasio -f docker/docker-compose.yml exec db createdb -U gimnasio gimnasio_test
docker compose -p gimnasio -f docker/docker-compose.yml run --rm pruebas
```

Las pruebas borran el esquema de la base que usan: solo corren si su nombre termina en `_test`.

## Guion del video (5 minutos)

1. **Nodos (1 min)**: la tabla de arriba y las IP reales.
   ```bash
   docker inspect -f '{{.Name}} {{range .NetworkSettings.Networks}}{{.IPAddress}} {{end}}' $(docker ps -q)
   docker logs -f gimnasio-servidor-1
   ```
   Dejar el log visible: cada clic en el navegador llega desde 172.30.0.20.
2. **Módulo (2 min)**: buscar un ejercicio y abrir su ficha; agregarlo a un día de la rutina;
   asignar la rutina a un miembro; repetir la asignación para mostrar el rechazo por fechas;
   para el registro, asignar con inicio en un lunes pasado y anotar ese lunes y el jueves siguiente
   con pesos distintos: así se ven historial, récord y un cumplimiento distinto de 0 % (un día que
   no está en el plan no suma).
3. **Pipeline (2 min)**: ejecución en GitHub Actions y sus resultados reales, con los falsos
   positivos explicados.

## Apagar y borrar los datos

```bash
DB_PASS=x docker compose -p gimnasio -f docker/docker-compose.yml down -v
```
