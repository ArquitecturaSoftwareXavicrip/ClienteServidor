<?php
/**
 * Vista: Diagnóstico de Nodos
 *
 * CLIENTE: Muestra las IPs de ambos nodos que el SERVIDOR detectó al
 * procesar esta petición.
 */

require_once __DIR__ . '/../layouts/header.php';
?>

<h2>Diagnóstico de Nodos Cliente-Servidor</h2>

<div class="diet-summary diag-grid">
    <div>
        <h3>🖥️ Nodo SERVIDOR (procesó la petición)</h3>
        <p><strong>IP (SERVER_ADDR):</strong> <span class="badge badge-ok ip-badge"><?php echo htmlspecialchars($serverNode['server_addr']); ?></span></p>
        <p><strong>Hostname:</strong> <?php echo htmlspecialchars($serverNode['hostname']); ?></p>
        <p><strong>Software:</strong> <?php echo htmlspecialchars($serverNode['software'] . ' / PHP ' . $serverNode['php_version']); ?></p>
    </div>
    <div>
        <h3>🌐 Nodo CLIENTE (envió la petición)</h3>
        <p><strong>IP que conectó al servidor (REMOTE_ADDR):</strong> <span class="badge badge-under ip-badge"><?php echo htmlspecialchars($clientNode['remote_addr']); ?></span></p>
        <p><strong>IP del nodo cliente (X-Client-Node-Addr):</strong> <?php echo htmlspecialchars($clientNode['client_node_addr']); ?></p>
        <p><strong>IP del navegador (X-Real-IP):</strong> <?php echo htmlspecialchars($clientNode['browser_addr']); ?></p>
        <p><strong>IP LAN del computador cliente (X-Client-Node-Lan-Ip):</strong> <span class="badge badge-under ip-badge"><?php echo htmlspecialchars($clientNode['client_lan_ip']); ?></span></p>
        <p><strong>ID de correlación (X-Request-ID, ADR-09):</strong> <code><?php echo htmlspecialchars($clientNode['request_id']); ?></code></p>
        <p><strong>Host solicitado:</strong> <?php echo htmlspecialchars($clientNode['host_header']); ?></p>
    </div>
    <div class="diet-notes">
        <h3>🗄️ Base de datos (consultada desde el SERVIDOR)</h3>
        <p><strong>DB_HOST configurado:</strong> <?php echo htmlspecialchars($database['host']); ?>
           &nbsp; <strong>Base:</strong> <?php echo htmlspecialchars($database['name']); ?>
           &nbsp; <strong>IP vista por PostgreSQL:</strong> <?php echo htmlspecialchars($database['server_ip']); ?></p>
        <p><small><?php echo htmlspecialchars($database['version']); ?></small></p>
    </div>
</div>

<p class="help-text">
    Si REMOTE_ADDR es distinta de SERVER_ADDR, la petición viajó por la red desde otro nodo:
    el navegador habló con el nodo CLIENTE y este la reenvió por HTTP al nodo SERVIDOR.
</p>

<?php require_once __DIR__ . '/../layouts/footer.php'; ?>
