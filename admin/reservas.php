<?php
require_once __DIR__ . '/../includes/functions.php';
iniciarSesion();
requiereAdmin();
$cfg = configSitio();
$pdo = db();

/* Filtro por estado */
$filtro = $_GET['estado'] ?? 'todas';
$where = '';
$params = [];
if (in_array($filtro, ['pendiente','confirmado','pagado','cancelado'], true)) {
    $where = 'WHERE r.estado = ?';
    $params[] = $filtro;
}

$reservas = $pdo->prepare(
    "SELECT r.*, c.nombre_completo, c.numero_celular, p.nombre AS paquete, p.moneda,
            s.fecha_salida
     FROM reservas r
     JOIN clientes c ON c.id = r.cliente_id
     JOIN paquetes p ON p.id = r.paquete_id
     LEFT JOIN salidas s ON s.id = r.salida_id
     $where
     ORDER BY FIELD(r.estado,'pendiente') DESC, r.fecha_reserva DESC"
);
$reservas->execute($params);
$reservas = $reservas->fetchAll();

/* Conteos para las pestañas */
$conteos = $pdo->query("SELECT estado, COUNT(*) n FROM reservas GROUP BY estado")->fetchAll(PDO::FETCH_KEY_PAIR);
$totalTodas = array_sum($conteos);
$nPend = (int)($conteos['pendiente'] ?? 0);

$tabs = [
    'todas'      => ['Todas', $totalTodas],
    'pendiente'  => ['Pendientes', $nPend],
    'confirmado' => ['Aprobadas', (int)($conteos['confirmado'] ?? 0)],
    'pagado'     => ['Pagadas', (int)($conteos['pagado'] ?? 0)],
    'cancelado'  => ['Canceladas', (int)($conteos['cancelado'] ?? 0)],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reservas · <?= e($cfg['nombre_empresa'] ?? 'BoliviaXplore') ?></title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/admin.css?v=<?= @filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
</head>
<body>
<div class="admin-layout">
  <?php $activo = 'reservas'; include __DIR__ . '/_sidebar.php'; ?>
  <main class="contenido">
    <header class="topbar">
      <div class="topbar-izq">
        <button class="menu-btn" id="menuBtn">☰</button>
        <div><h1>Reservas</h1><p>Gestiona y aprueba las reservas de tus clientes</p></div>
      </div>
      <div class="topbar-der">
        <a href="../index.php" target="_blank" class="btn-ghost">🌐 Ver sitio</a>
      </div>
    </header>

    <div class="res-tabs">
      <?php foreach ($tabs as $k => [$lbl, $n]): ?>
        <a href="?estado=<?= $k ?>" class="res-tab <?= $filtro === $k ? 'activo' : '' ?>">
          <?= e($lbl) ?> <span class="res-tab-n"><?= $n ?></span>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="panel">
      <div class="tabla-scroll">
        <table class="tabla">
          <thead>
            <tr><th>Código</th><th>Cliente</th><th>Paquete</th><th>Fecha tour</th><th>Personas</th><th>Total</th><th>Pagado</th><th>Estado</th><th></th></tr>
          </thead>
          <tbody>
            <?php if (!$reservas): ?>
              <tr><td colspan="9" class="vacio">No hay reservas en esta vista.</td></tr>
            <?php endif; ?>
            <?php foreach ($reservas as $r):
                [$lbl, $color] = estadoReserva($r['estado']);
                $personas = (int)$r['cantidad_adultos'] + (int)$r['cantidad_ninos'];
                $saldo = (float)$r['monto_total'] - (float)$r['monto_pagado']; ?>
              <tr>
                <td><strong><?= e($r['codigo_reserva'] ?: '—') ?></strong></td>
                <td>
                  <div class="cliente-cell">
                    <span class="cliente-ava"><?= e(mb_strtoupper(mb_substr($r['nombre_completo'],0,1))) ?></span>
                    <div><b><?= e($r['nombre_completo']) ?></b><small><?= e($r['numero_celular']) ?></small></div>
                  </div>
                </td>
                <td><?= e($r['paquete']) ?></td>
                <td><?= $r['fecha_salida'] ? e(fechaLarga($r['fecha_salida'])) : '—' ?></td>
                <td><?= $personas ?></td>
                <td><b><?= e(precio($r['monto_total'], $r['moneda'])) ?></b></td>
                <td><?= e(precio($r['monto_pagado'], $r['moneda'])) ?><?php if ($saldo > 0 && $r['estado'] !== 'cancelado'): ?><br><small style="color:var(--rojo)">Falta <?= e(precio($saldo, $r['moneda'])) ?></small><?php endif; ?></td>
                <td><span class="badge badge-<?= $color ?>"><?= e($lbl) ?></span></td>
                <td><a href="reserva_detalle.php?id=<?= (int)$r['id'] ?>" class="btn-mini">Ver →</a></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </main>
</div>
<script src="../assets/js/admin.js"></script>
</body>
</html>
