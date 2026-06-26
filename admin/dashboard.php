<?php
require_once __DIR__ . '/../includes/functions.php';
iniciarSesion();
requiereAdmin();

$pdo = $pdo ?? db();
$cfg = configSitio();

/* ---- Métricas principales ---- */
$totReservas  = (int) $pdo->query("SELECT COUNT(*) FROM reservas")->fetchColumn();
$totClientes  = (int) $pdo->query("SELECT COUNT(*) FROM clientes")->fetchColumn();
$totPaquetes  = (int) $pdo->query("SELECT COUNT(*) FROM paquetes WHERE estado <> 'inactivo'")->fetchColumn();
$resumen = $pdo->query("SELECT * FROM vista_dashboard_resumen")->fetch() ?: [];
$ingresos     = (float)($resumen['ingresos_totales'] ?? 0);
$pendientes   = (int)($resumen['total_pendientes'] ?? 0);
$confirmadas  = (int)($resumen['total_confirmadas'] ?? 0);
$pagadas      = (int)($resumen['total_pagadas'] ?? 0);
$canceladas   = (int)($resumen['total_canceladas'] ?? 0);

/* Reservas de los últimos 7 días para el gráfico */
$serie = $pdo->query(
    "SELECT DATE(fecha_reserva) AS dia, COUNT(*) AS n
     FROM reservas
     WHERE fecha_reserva >= CURDATE() - INTERVAL 6 DAY
     GROUP BY DATE(fecha_reserva)"
)->fetchAll(PDO::FETCH_KEY_PAIR);

$labels = []; $valores = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i day"));
    $labels[] = date('D d', strtotime($d));
    $valores[] = (int)($serie[$d] ?? 0);
}

/* Distribución por estado (para dona) */
$distribucion = [
    'Pendiente'  => $pendientes,
    'Confirmado' => $confirmadas,
    'Pagado'     => $pagadas,
    'Cancelado'  => $canceladas,
];

/* Últimas reservas con datos de cliente y paquete */
$ultimas = $pdo->query(
    "SELECT r.*, c.nombre_completo, c.numero_celular, p.nombre AS paquete
     FROM reservas r
     JOIN clientes c ON c.id = r.cliente_id
     JOIN paquetes p ON p.id = r.paquete_id
     ORDER BY r.fecha_reserva DESC
     LIMIT 8"
)->fetchAll();

/* Paquetes más reservados */
$topPaquetes = $pdo->query(
    "SELECT p.nombre, COUNT(r.id) AS n, p.precio_adulto, p.moneda
     FROM paquetes p
     LEFT JOIN reservas r ON r.paquete_id = p.id
     GROUP BY p.id
     ORDER BY n DESC
     LIMIT 5"
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard · <?= e($cfg['nombre_empresa'] ?? 'Bolivia Tours') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/admin.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
</head>
<body>
<div class="admin-layout">

  <!-- SIDEBAR -->
  <aside class="sidebar" id="sidebar">
    <a href="../index.php" class="sidebar-logo"><img src="../logo.png" alt="logo" class="logo-img"> <span class="logo-txt"><?= e($cfg['nombre_empresa'] ?? 'Bolivia Tours') ?></span></a>
    <nav class="sidebar-nav">
      <span class="nav-label">Principal</span>
      <a href="dashboard.php" class="activo"><span>📊</span> <span class="logo-txt">Dashboard</span></a>
      <a href="reservas.php"><span>📋</span> <span class="logo-txt">Reservas</span></a>
      <a href="paquetes.php"><span>🧭</span> <span class="logo-txt">Paquetes</span></a>
      <a href="#"><span>📍</span> <span class="logo-txt">Destinos</span></a>
      <span class="nav-label">Gestión</span>
      <a href="#"><span>👥</span> <span class="logo-txt">Clientes</span></a>
      <a href="#"><span>💰</span> <span class="logo-txt">Pagos</span></a>
      <a href="#"><span>⚙️</span> <span class="logo-txt">Configuración</span></a>
    </nav>
    <a href="logout.php" class="sidebar-salir"><span>🚪</span> <span class="logo-txt">Cerrar sesión</span></a>
  </aside>

  <!-- CONTENIDO -->
  <main class="contenido">

    <!-- Topbar -->
    <header class="topbar">
      <div class="topbar-izq">
        <button class="menu-btn" id="menuBtn">☰</button>
        <div>
          <h1>Hola, <?= e(explode(' ', $_SESSION['admin_nombre'] ?? 'Admin')[0]) ?> 👋</h1>
          <p>Este es el resumen de tu negocio hoy, <?= date('d/m/Y') ?></p>
        </div>
      </div>
      <div class="topbar-der">
        <a href="../index.php" target="_blank" class="btn-ghost">🌐 Ver sitio</a>
        <div class="avatar"><?= e(mb_strtoupper(mb_substr($_SESSION['admin_nombre'] ?? 'A', 0, 1))) ?></div>
      </div>
    </header>

    <!-- Tarjetas de métricas -->
    <section class="stats-grid">
      <div class="stat-card morado">
        <div class="stat-ico">📋</div>
        <div class="stat-info"><span>Reservas totales</span><strong><?= $totReservas ?></strong></div>
        <div class="stat-trend">+<?= $pendientes ?> pendientes</div>
      </div>
      <div class="stat-card verde">
        <div class="stat-ico">💰</div>
        <div class="stat-info"><span>Ingresos cobrados</span><strong>Bs <?= number_format($ingresos, 0, ',', '.') ?></strong></div>
        <div class="stat-trend"><?= $pagadas ?> pagadas</div>
      </div>
      <div class="stat-card azul">
        <div class="stat-ico">👥</div>
        <div class="stat-info"><span>Clientes</span><strong><?= $totClientes ?></strong></div>
        <div class="stat-trend">registrados</div>
      </div>
      <div class="stat-card naranja">
        <div class="stat-ico">🧭</div>
        <div class="stat-info"><span>Paquetes activos</span><strong><?= $totPaquetes ?></strong></div>
        <div class="stat-trend">en oferta</div>
      </div>
    </section>

    <!-- Gráficos -->
    <section class="charts-grid">
      <div class="panel">
        <div class="panel-cab">
          <h3>Reservas de los últimos 7 días</h3>
          <span class="panel-badge">Semanal</span>
        </div>
        <canvas id="chartLinea" height="110"></canvas>
      </div>
      <div class="panel">
        <div class="panel-cab"><h3>Estado de reservas</h3></div>
        <canvas id="chartDona" height="180"></canvas>
        <div class="dona-leyenda" id="donaLeyenda"></div>
      </div>
    </section>

    <!-- Tablas -->
    <section class="tablas-grid">
      <div class="panel">
        <div class="panel-cab">
          <h3>Últimas reservas</h3>
          <a href="reservas.php" class="panel-link">Ver todas →</a>
        </div>
        <div class="tabla-scroll">
          <table class="tabla">
            <thead>
              <tr><th>Código</th><th>Cliente</th><th>Paquete</th><th>Personas</th><th>Monto</th><th>Estado</th></tr>
            </thead>
            <tbody>
              <?php if (!$ultimas): ?>
                <tr><td colspan="6" class="vacio">Aún no hay reservas registradas.</td></tr>
              <?php endif; ?>
              <?php foreach ($ultimas as $r):
                  [$lbl, $color] = estadoReserva($r['estado']);
                  $personas = (int)$r['cantidad_adultos'] + (int)$r['cantidad_ninos']; ?>
                <tr>
                  <td><strong><?= e($r['codigo_reserva'] ?: '—') ?></strong></td>
                  <td>
                    <div class="cliente-cell">
                      <span class="cliente-ava"><?= e(mb_strtoupper(mb_substr($r['nombre_completo'], 0, 1))) ?></span>
                      <div>
                        <b><?= e($r['nombre_completo']) ?></b>
                        <small><?= e($r['numero_celular']) ?></small>
                      </div>
                    </div>
                  </td>
                  <td><?= e($r['paquete']) ?></td>
                  <td><?= $personas ?></td>
                  <td><b>Bs <?= number_format((float)$r['monto_total'], 0, ',', '.') ?></b></td>
                  <td><span class="badge badge-<?= $color ?>"><?= e($lbl) ?></span></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="panel">
        <div class="panel-cab"><h3>Paquetes más solicitados</h3></div>
        <ul class="top-lista">
          <?php $pos = 1; foreach ($topPaquetes as $tp): ?>
            <li>
              <span class="top-pos"><?= $pos++ ?></span>
              <div class="top-info">
                <b><?= e($tp['nombre']) ?></b>
                <small><?= e(precio($tp['precio_adulto'], $tp['moneda'])) ?></small>
              </div>
              <span class="top-n"><?= (int)$tp['n'] ?> 📋</span>
            </li>
          <?php endforeach; ?>
          <?php if (!$topPaquetes): ?><li class="vacio">Sin datos todavía.</li><?php endif; ?>
        </ul>
      </div>
    </section>

  </main>
</div>

<script>
const CHART_LABELS = <?= json_encode($labels) ?>;
const CHART_VALORES = <?= json_encode($valores) ?>;
const DONA_DATA = <?= json_encode($distribucion) ?>;
</script>
<script src="../assets/js/admin.js"></script>
</body>
</html>
