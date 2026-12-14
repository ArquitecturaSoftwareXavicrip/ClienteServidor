# Ejecutar el sistema en DOS equipos (Cliente y Servidor)

Esta guía es para correr la arquitectura Cliente-Servidor de verdad: **dos computadoras distintas
en la misma red**.

| Persona | Equipo | Nodo | Qué corre |
|---------|--------|------|-----------|
| Compañero | Equipo B | **SERVIDOR** | Apache + PHP en **dos réplicas** (controladores, modelos, reglas) y PostgreSQL |
| Carlos | Equipo A | **CLIENTE** | Nginx: entrega CSS/JS y reenvía cada petición al SERVIDOR |

```
 Navegador de Carlos                 EQUIPO A (Carlos)                     EQUIPO B (compañero)
 http://localhost:8080  ───────►  NODO CLIENTE (Nginx :8080)  ──HTTP──►  NODO SERVIDOR (Apache+PHP :8000 y :8001)
                                  - /assets (CSS, JS)                     - controllers / models / views
                                  - reenvía todo lo demás                 - PostgreSQL (red interna,
                                                                            NO expuesto a la red)
```

El CLIENTE **no tiene PHP ni base de datos**. El SERVIDOR no guarda sesiones (token firmado), así que
corre en dos réplicas y el CLIENTE reparte entre ellas (CS-004). Cada petición lleva un `X-Request-ID`
que aparece en el log de ambos equipos (ADR-09). Las decisiones están en `docs/adr/`. Si apagan el SERVIDOR, el cliente solo muestra
"no pudo contactar al SERVIDOR": eso demuestra que la lógica y los datos viven en el otro equipo.

Archivos usados (todos dentro de `docker/dos-equipos/`):

```
docker/dos-equipos/
├── servidor/docker-compose.yml   ← lo usa el compañero
├── servidor/.env.ejemplo
├── cliente/docker-compose.yml    ← lo usa Carlos
├── cliente/.env.ejemplo
└── cliente/templates/default.conf.template   (config de Nginx con la IP del servidor)
```

---

## 0. Lo que ambos necesitan

1. **Docker Desktop** instalado y abierto (Windows/macOS) o Docker Engine (Linux).
   - Windows: https://www.docker.com/products/docker-desktop/ — al instalar deje marcado **WSL 2**.
     Reinicie y abra Docker Desktop hasta que diga *Engine running*.
   - Verifique en una terminal (PowerShell o Terminal): `docker --version` y `docker compose version`
2. **La carpeta completa del proyecto `ClienteServidor`** en cada equipo (misma versión).
3. **Estar en la misma red** (mismo Wi-Fi o cable).
   ⚠️ Muchas redes Wi-Fi de universidad **bloquean la comunicación entre equipos**. Si los pasos de
   verificación fallan aunque todo esté bien, conecten ambos equipos al **hotspot de un celular**.

---

## 1. EQUIPO B — SERVIDOR (compañero)

### 1.1 Averiguar su IP
- Windows (PowerShell): `ipconfig` → busque **Dirección IPv4** del adaptador Wi-Fi (ej. `192.168.1.20`)
- macOS: `ipconfig getifaddr en0`
- Linux: `hostname -I`

👉 **Pásele esa IP a Carlos.** Y pídale a Carlos la IP de su equipo (la necesita en el paso 1.4).

### 1.2 Configurar la contraseña de la base

Entre a la carpeta del servidor y copie el archivo de ejemplo:

```powershell
cd ClienteServidor\docker\dos-equipos\servidor
copy .env.ejemplo .env          # Windows
# cp .env.ejemplo .env          # macOS / Linux
```

Abra `.env` con el Bloc de notas y cambie `DB_PASS` por una clave suya. Deje `PUERTO_SERVIDOR=8000`.

### 1.3 Levantar el nodo SERVIDOR

```powershell
docker compose up -d --build
```

La primera vez tarda unos minutos (descarga imágenes, crea tablas y carga ~880 ejercicios).
Compruebe que está arriba:

```powershell
docker compose ps                          # db, servidor y servidor-replica (healthy)
curl.exe http://localhost:8000/health.php   # "ok ..." (réplica 1)
curl.exe http://localhost:8001/health.php   # "ok ..." (réplica 2)
```

Usuario inicial de la aplicación: **admin** / **Admin2026!** (pide cambiar la contraseña la primera vez).

### 1.4 Abrir el firewall SOLO para el equipo de Carlos

**Windows** — PowerShell **como Administrador** (cambie la IP por la de Carlos):

```powershell
New-NetFirewallRule -DisplayName "Gimnasio SERVIDOR 8000-8001" -Direction Inbound -Protocol TCP `
  -LocalPort 8000,8001 -RemoteAddress 192.168.1.10 -Action Allow
```

Además, en *Configuración → Red e Internet → Wi-Fi → (su red)* ponga el perfil en **Red privada**.

- macOS: *Ajustes → Red → Firewall*: permita conexiones entrantes a Docker.
- Linux (ufw): `sudo ufw allow from 192.168.1.10 to any port 8000:8001 proto tcp`

> Así el SERVIDOR solo acepta peticiones del nodo CLIENTE. PostgreSQL (5432) **no** se publica:
> está en una red interna de Docker y nadie de fuera puede conectarse a la base.

### 1.5 Dejar el log a la vista (para la demo)

```powershell
docker compose logs -f servidor servidor-replica
```

Cada clic que haga Carlos aparecerá aquí como una línea nueva, con `cliente=IP_DE_CARLOS` y
`req=<ID>`; las líneas se alternan entre `servidor` y `servidor-replica`:
esa es la prueba de que las peticiones viajan del CLIENTE al SERVIDOR por la red.
En Linux se ve la IP del equipo de Carlos; en Docker Desktop (Windows/macOS) puede aparecer una IP
interna de Docker en su lugar. Lo que importa es que la línea aparece justo cuando Carlos hace clic.

---

## 2. EQUIPO A — CLIENTE (Carlos)

### 2.1 Comprobar que llega al servidor (antes de nada)

Con la IP que le dio su compañero (ej. `192.168.1.20`):

```powershell
Test-NetConnection 192.168.1.20 -Port 8000     # Windows: debe decir TcpTestSucceeded : True
Test-NetConnection 192.168.1.20 -Port 8001
# nc -vz 192.168.1.20 8000 && nc -vz 192.168.1.20 8001   # macOS / Linux
curl.exe http://192.168.1.20:8000/health.php   # debe decir "ok" 
```

Si falla, vea la sección **4. Problemas comunes** antes de seguir.

### 2.2 Configurar la IP del servidor

```powershell
cd ClienteServidor\docker\dos-equipos\cliente
copy .env.ejemplo .env          # Windows
# cp .env.ejemplo .env          # macOS / Linux
```

Abra `.env` y ponga la IP real del compañero:

```
SERVIDOR_IP=192.168.1.20
PUERTO_SERVIDOR=8000
PUERTO_SERVIDOR_2=8001
PUERTO_CLIENTE=8080
```

### 2.3 Levantar el nodo CLIENTE

```powershell
docker compose up -d
docker compose ps
```

### 2.4 Verificar

1. `http://localhost:8080/cliente-ok` → debe decir
   `NODO CLIENTE activo. Reenviando a 192.168.1.20:8000 y :8001`
2. `http://localhost:8080` → pide iniciar sesión (`admin` / `Admin2026!` la primera vez).
3. Al pie de cada página aparecen el número de petición y la réplica que respondió.
4. Cree un miembro o una rutina: en la terminal del compañero (log del paso 1.5) aparece la petición, y el dato queda guardado en la base **del equipo del compañero**.

Si cambia la IP del servidor: edite `.env` y ejecute `docker compose up -d` otra vez.

---

## 3. Guion corto para demostrar los dos nodos

1. Mostrar `ipconfig` en ambos equipos (dos IP distintas).
2. Carlos: `docker compose ps` → solo existe el contenedor `cliente` (Nginx). No hay PHP ni base.
3. Compañero: `docker compose ps` → `servidor` y `db`.
4. Carlos navega en `http://localhost:8080`; el compañero muestra `docker compose logs -f servidor servidor-replica`
   con las peticiones llegando en el momento de cada clic de Carlos.
5. **Correlación (ADR-09):** Carlos copia el número de petición del pie de página y ejecuta
   `docker compose logs cliente | findstr <ID>` (macOS/Linux: `grep`); el compañero busca el mismo ID
   en su log. Es la misma petición vista en los dos equipos.
6. **Réplicas (CS-004):** el compañero apaga una réplica (`docker compose stop servidor-replica`):
   Carlos sigue trabajando sin volver a iniciar sesión, porque el token firmado vale en cualquier réplica.
7. El compañero apaga ambas (`docker compose stop servidor servidor-replica`): Carlos ve
   "no pudo contactar al SERVIDOR". Las vuelve a encender (`docker compose start servidor servidor-replica`)
   y todo funciona de nuevo, con los datos intactos.

---

## 4. Problemas comunes

| Síntoma | Causa probable | Solución |
|---------|----------------|----------|
| `Test-NetConnection` da `False` | Firewall del servidor, IP equivocada o Wi-Fi que aísla equipos | Revise 1.4, confirme la IP con `ipconfig`, pruebe con hotspot del celular |
| `localhost:8080` dice "no pudo contactar al SERVIDOR" | Igual que arriba, o el servidor está apagado | En el servidor: `docker compose ps`; en el cliente: repetir 2.1 |
| `Defina DB_PASS` / `ponga la IP del equipo SERVIDOR` al levantar | Falta el archivo `.env` | Copie `.env.ejemplo` a `.env` en esa carpeta |
| `port is already allocated` | Otro programa usa 8000, 8001 u 8080 (XAMPP, etc.) | Cierre ese programa o cambie `PUERTO_SERVIDOR` / `PUERTO_SERVIDOR_2` / `PUERTO_CLIENTE` en `.env` (en ambos equipos si es del servidor) |
| "El servidor de base de datos no está disponible" + código de seguimiento | Se cambió `DB_PASS` después de crear la base | En el servidor: `docker compose down -v` y `docker compose up -d --build` (borra los datos) |
| Las fotos de los ejercicios no cargan | Vienen de internet | Normal sin internet; el resto funciona |

## 5. Apagar

```powershell
docker compose down        # en cada equipo, dentro de su carpeta (los datos se conservan)
docker compose down -v     # SOLO en el servidor, si quiere borrar la base y empezar de cero
```
