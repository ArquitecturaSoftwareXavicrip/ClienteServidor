# Dos nodos: CLIENTE y SERVIDOR

| Nodo | Contenedor | IP | Qué hace |
|------|------------|----|----------|
| SERVIDOR | `servidor` (Apache + PHP) | 172.30.0.10 | Lógica y respuestas HTML |
| CLIENTE | `cliente` (curl) | 172.30.0.20 | Envía peticiones HTTP |
| Datos | `db` (PostgreSQL) | red interna | Solo accesible desde el SERVIDOR |

## Levantar

```bash
export DB_PASS=$(openssl rand -hex 12)
docker compose -p gimnasio -f docker/docker-compose.yml up -d --build
```

## Demostración

```bash
docker exec gimnasio-cliente-1 hostname -i
docker exec gimnasio-cliente-1 curl -s "http://172.30.0.10/index.php?controller=routine&action=index"
docker logs -f gimnasio-servidor-1   # cada petición muestra la IP del cliente
```

Para usarla desde un navegador en otro equipo de la misma red: `http://IP_DEL_SERVIDOR:8080`
(en macOS: `ipconfig getifaddr en0`).

## Apagar y borrar los datos

```bash
DB_PASS=x docker compose -p gimnasio -f docker/docker-compose.yml down -v
```
