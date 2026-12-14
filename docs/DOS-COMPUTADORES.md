# Ejecutar en dos computadores (nodo CLIENTE y nodo SERVIDOR)

Los dos computadores deben estar en **la misma red WiFi** (de preferencia la del celular de uno de los dos:
las redes de la universidad suelen bloquear el tráfico entre equipos).

```
PC CLIENTE (Windows + Docker Desktop)            PC SERVIDOR (Chromebook, Linux)
navegador → localhost:8080 → Nginx  ──HTTP──►  IP_SERVIDOR:8081 → Apache+PHP → PostgreSQL
```

## 1. Computador SERVIDOR (Chromebook)

1. En la terminal de Linux:
   ```bash
   cd ~/ClienteServidor
   git switch feature/nuevos-modulos
   cp -n .env.example .env        # si no existe; cambie DB_PASS
   docker compose down            # apaga la simulación de un solo PC (libera recursos)
   docker compose -f docker-compose.servidor.yml up -d --build
   ```
2. Pruebe: `curl -I "http://localhost:8081/index.php?controller=diagnostic&action=index"` debe dar `200`.
3. **Abra el puerto al otro computador.** ChromeOS → Configuración → Avanzada → Desarrolladores → Entorno de
   desarrollo de Linux → **Reenvío de puertos** → Agregar: puerto `8081`, protocolo `TCP` → actívelo.
4. **IP del servidor.** ChromeOS → Configuración → Red → WiFi → la red conectada → **Dirección IP**
   (p. ej. `192.168.1.50`). *No* use la IP `100.115.x.x` que muestra la terminal de Linux: esa es interna del Chromebook.
   Pase esa IP a su compañera.

## 2. Computador CLIENTE (Windows + Docker Desktop)

1. Obtenga el código de la rama (`git clone` del repositorio y `git switch feature/nuevos-modulos`).
2. Busque su propia IP: `ipconfig` → "Dirección IPv4" del adaptador WiFi (p. ej. `192.168.1.60`).
3. En PowerShell, dentro de la carpeta del repositorio:
   ```powershell
   $env:SERVIDOR_IP="192.168.1.50"      # IP del Chromebook (paso 1.4)
   $env:NODO_CLIENTE_IP="192.168.1.60"  # IP de este PC (paso 2.2)
   docker compose -f docker-compose.cliente.yml up -d --build
   ```
4. Abra en el navegador: `http://localhost:8080/index.php?controller=diagnostic&action=index`

Si no carga: desde PowerShell pruebe `curl.exe -I http://192.168.1.50:8081/index.php`.
Si falla, el problema es la red (reenvío de puertos apagado, IP equivocada o la WiFi bloquea a los equipos).

## 3. Qué mostrar al profesor

| Dónde | Qué se ve |
|---|---|
| Página de diagnóstico | IP del nodo servidor, IP con la que llegó la petición, **IP LAN del PC cliente** e ID de correlación |
| DevTools → Red → Cabeceras | `X-Nodo-Cliente` (Nginx), `X-Nodo: servidor` (Apache), `X-Request-ID` |
| Log del cliente: `docker logs gimnasio-cliente` | `request_id=...` |
| Log del servidor: `docker logs gimnasio-servidor-web` | el **mismo** `request_id=...` (ADR-09) |
| Apagar el servidor (`docker compose -f docker-compose.servidor.yml stop`) | el cliente responde `502 Bad Gateway`: el cliente no tiene lógica ni datos (ADR-01) |

> En el Chromebook, `REMOTE_ADDR` muestra una IP interna de ChromeOS (el reenvío de puertos hace NAT). Por eso el
> nodo cliente envía su IP LAN en la cabecera `X-Client-Node-Lan-Ip`, que el diagnóstico muestra aparte.

## 4. Auditoría (en el computador SERVIDOR)

```bash
./auditoria/auditar.sh http://IP_DEL_PC_CLIENTE:8080   # si el firewall de Windows bloquea el 8080, permita "Docker Desktop" en redes privadas
```
Genera `auditoria/reporte-AAAAMMDD-HHMMSS.md` con fecha, hora y CUMPLE / NO CUMPLE por ADR.

## 5. Si ChromeOS no permite el reenvío de puertos: túnel + nodo cliente

Algunas versiones de ChromeOS ya no tienen "Reenvío de puertos" ni Chrome Apps. En ese caso el servidor se
expone con un túnel de Cloudflare, **pero el navegador NO debe abrir la URL del túnel directamente**: eso se
salta el nodo cliente (ADR-01, ADR-09). El Nginx del PC cliente usa el túnel como camino hacia el servidor:

```
Navegador → localhost:8080 (Nginx, PC cliente) → HTTPS → Cloudflare → túnel → Chromebook :8081 → Apache+PHP → PostgreSQL
```

En el **PC servidor**: `./cloudflared tunnel --url http://localhost:8081` (copie el nombre `xxxx.trycloudflare.com`;
cambia cada vez que se reinicia el túnel).

En el **PC cliente** (PowerShell):
```powershell
$env:SERVIDOR_IP="xxxx.trycloudflare.com"
$env:SERVIDOR_HOST="xxxx.trycloudflare.com"
$env:SERVIDOR_ESQUEMA="https"
$env:SERVIDOR_PUERTO="443"
$env:NODO_CLIENTE_IP="IP_DE_ESTE_PC"
docker compose -f docker-compose.cliente.yml up -d --build --force-recreate
```
Y se navega por `http://localhost:8080/...`. La auditoría se ejecuta en el PC cliente (Git Bash):
`bash auditoria/auditar.sh http://localhost:8080`.

> Riesgo: el túnel publica el servidor en internet (sin login, con diagnóstico activo). Ciérrelo (Ctrl+C) al terminar.
