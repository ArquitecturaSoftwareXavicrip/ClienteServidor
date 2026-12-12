# Dos nodos: CLIENTE y SERVIDOR

| Nodo | Contenedor | IP | Qué hace |
|------|------------|----|----------|
| SERVIDOR | `servidor` (Apache + PHP) | 172.30.0.10 | Lógica y respuestas HTML |
| CLIENTE | `cliente` (Nginx) | 172.30.0.20 | Interfaz: estáticos y envío de peticiones al SERVIDOR |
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

En el navegador: `http://localhost:8080`, o `http://IP_DE_ESTE_EQUIPO:8080` desde otro equipo de la
misma red (en macOS: `ipconfig getifaddr en0`). Cada clic pasa por el nodo CLIENTE.

## Apagar y borrar los datos

```bash
DB_PASS=x docker compose -p gimnasio -f docker/docker-compose.yml down -v
```
