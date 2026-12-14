# CS-007 – Riesgos aceptados en el laboratorio

**Estado:** Aceptado

| Riesgo | Decisión |
|---|---|
| HTTP sin TLS entre el navegador y el CLIENTE, y entre CLIENTE y SERVIDOR (T3) | Aceptado solo en la red local del laboratorio. En producción: certificado en el Nginx del CLIENTE y TLS hacia el SERVIDOR. La cookie `auth` se marca `Secure` automáticamente cuando hay HTTPS. |
| Puerto del SERVIDOR visible en la red (T5) | El firewall del SERVIDOR permite los puertos 8000-8001 solo desde la IP del CLIENTE (`GUIA_DOS_EQUIPOS.md`, 1.4). |
| Base de datos (T2) | PostgreSQL nunca se publica: red interna de Docker o `listen_addresses = 'localhost'`. |
| Credenciales (T4) | Sin usuario fijo en el código; `DB_PASS` es obligatoria en Docker. El administrador inicial debe cambiar su contraseña al primer ingreso. |
