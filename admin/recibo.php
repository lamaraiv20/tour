<?php
require_once __DIR__ . '/../includes/functions.php';
iniciarSesion();
requiereAdmin();
$cfg = configSitio();
$pdo = db();

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare(
    "SELECT r.*, c.nombre_completo, c.numero_celular, c.carnet, c.telefono_remplazo, c.email,
            p.nombre AS paquete, p.moneda, p.punto_encuentro, p.hora_inicio,
            s.fecha_salida, s.hora_salida
     FROM reservas r
     JOIN clientes c ON c.id = r.cliente_id
     JOIN paquetes p ON p.id = r.paquete_id
     LEFT JOIN salidas s ON s.id = r.salida_id
     WHERE r.id = ?"
);
$st->execute([$id]);
$r = $st->fetch();
if (!$r) { redirigir('reservas.php'); }

$pasajeros = $pdo->prepare(
    "SELECT rp.*, m.nombre AS almuerzo
     FROM reserva_pasajeros rp
     LEFT JOIN paquete_menu m ON m.id = rp.almuerzo_menu_id
     WHERE rp.reserva_id = ? ORDER BY rp.es_titular DESC, rp.tipo, rp.id"
);
$pasajeros->execute([$id]);
$pasajeros = $pasajeros->fetchAll();

$moneda = $r['moneda'];
$total  = (float)$r['monto_total'];
$pagado = (float)$r['monto_pagado'];
$saldo  = $total - $pagado;
$empresa = $cfg['nombre_empresa'] ?? 'BoliviaXplore';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Recibo <?= e($r['codigo_reserva']) ?></title>
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family:'Segoe UI',system-ui,sans-serif; background:#eef2f7; color:#06251f; padding:2rem 1rem; }
  .recibo { max-width:760px; margin:0 auto; background:#fff; border-radius:16px; overflow:hidden; box-shadow:0 10px 40px rgba(0,0,0,.12); }
  .recibo-cab { background:linear-gradient(135deg,#15803d,#0f766e); color:#fff; padding:2rem 2.2rem; display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1rem; }
  .recibo-cab .marca { font-size:1.6rem; font-weight:800; display:flex; align-items:center; gap:.6rem; }
  .recibo-logo { width:42px; height:42px; border-radius:10px; object-fit:cover; background:#fff; }
  .recibo-cab .doc { text-align:right; }
  .recibo-cab .doc small { opacity:.85; font-size:.8rem; text-transform:uppercase; letter-spacing:1px; }
  .recibo-cab .doc strong { display:block; font-size:1.3rem; letter-spacing:1px; }
  .recibo-estado { display:inline-block; margin-top:.5rem; padding:.25rem .8rem; border-radius:999px; font-size:.78rem; font-weight:800; background:rgba(255,255,255,.2); }
  .recibo-cuerpo { padding:2rem 2.2rem; }
  .sec { margin-bottom:1.6rem; }
  .sec h3 { font-size:.78rem; text-transform:uppercase; letter-spacing:1px; color:#64748b; border-bottom:2px solid #eef2f7; padding-bottom:.4rem; margin-bottom:.8rem; }
  .grid2 { display:grid; grid-template-columns:1fr 1fr; gap:.6rem 1.5rem; }
  .dato { font-size:.92rem; }
  .dato span { color:#64748b; display:block; font-size:.78rem; }
  .dato strong { color:#06251f; }
  table { width:100%; border-collapse:collapse; font-size:.9rem; }
  th { text-align:left; color:#64748b; font-size:.72rem; text-transform:uppercase; letter-spacing:.5px; padding:.5rem .4rem; border-bottom:2px solid #eef2f7; }
  td { padding:.55rem .4rem; border-bottom:1px solid #f1f5f9; }
  .pagos { background:#f0fdf4; border:1.5px solid #d8eee2; border-radius:14px; padding:1.2rem 1.4rem; }
  .pago-l { display:flex; justify-content:space-between; padding:.4rem 0; font-size:.95rem; }
  .pago-l.total { border-top:1px solid #d8eee2; margin-top:.3rem; padding-top:.7rem; font-size:1.05rem; }
  .pago-l.saldo strong { color:#b91c1c; font-size:1.2rem; }
  .pago-l.pagado strong { color:#15803d; }
  .recibo-pie { text-align:center; padding:1.4rem; color:#64748b; font-size:.82rem; border-top:1px dashed #e2e8f0; }
  .barra-print { max-width:760px; margin:0 auto 1rem; display:flex; gap:.6rem; justify-content:flex-end; }
  .barra-print button, .barra-print a { font-family:inherit; font-weight:700; font-size:.9rem; padding:.7rem 1.3rem; border-radius:10px; border:none; cursor:pointer; text-decoration:none; }
  .b-print { background:#15803d; color:#fff; }
  .b-volver { background:#fff; color:#06251f; border:1px solid #cbd5e1; }
  @media print {
    body { background:#fff; padding:0; }
    .barra-print { display:none; }
    .recibo { box-shadow:none; border-radius:0; max-width:100%; }
  }
</style>
</head>
<body>

<div class="barra-print">
  <a href="reserva_detalle.php?id=<?= $id ?>" class="b-volver">← Volver</a>
  <button class="b-print" onclick="window.print()">🖨 Imprimir / Guardar PDF</button>
</div>

<div class="recibo">
  <div class="recibo-cab">
    <div>
      <div class="marca"><img src="../logo.png" alt="logo" class="recibo-logo"> <?= e($empresa) ?></div>
      <span class="recibo-estado"><?= $saldo <= 0 ? 'PAGADO' : 'RESERVA CONFIRMADA' ?></span>
    </div>
    <div class="doc">
      <small>Recibo de reserva</small>
      <strong><?= e($r['codigo_reserva']) ?></strong>
      <div style="font-size:.82rem;opacity:.9;margin-top:.3rem"><?= date('d/m/Y H:i') ?></div>
    </div>
  </div>

  <div class="recibo-cuerpo">
    <div class="sec">
      <h3>Cliente</h3>
      <div class="grid2">
        <div class="dato"><span>Nombre</span><strong><?= e($r['nombre_completo']) ?></strong></div>
        <div class="dato"><span>Carnet (CI)</span><strong><?= e($r['carnet'] ?: '—') ?></strong></div>
        <div class="dato"><span>Teléfono</span><strong><?= e($r['numero_celular']) ?></strong></div>
        <div class="dato"><span>Tel. reemplazo</span><strong><?= e($r['telefono_remplazo'] ?: '—') ?></strong></div>
        <?php if ($r['email']): ?><div class="dato"><span>Correo</span><strong><?= e($r['email']) ?></strong></div><?php endif; ?>
      </div>
    </div>

    <div class="sec">
      <h3>Tour reservado</h3>
      <div class="grid2">
        <div class="dato"><span>Paquete</span><strong><?= e($r['paquete']) ?></strong></div>
        <div class="dato"><span>Fecha de salida</span><strong><?= $r['fecha_salida'] ? e(fechaLarga($r['fecha_salida'])) : '—' ?></strong></div>
        <div class="dato"><span>Hora de inicio</span><strong><?= e(hhmm($r['hora_salida'] ?: $r['hora_inicio'])) ?> hrs</strong></div>
        <div class="dato"><span>Punto de encuentro</span><strong><?= e($r['punto_encuentro'] ?: '—') ?></strong></div>
        <div class="dato"><span>Adultos / Niños</span><strong><?= (int)$r['cantidad_adultos'] ?> / <?= (int)$r['cantidad_ninos'] ?></strong></div>
      </div>
    </div>

    <div class="sec">
      <h3>Pasajeros</h3>
      <table>
        <thead><tr><th>#</th><th>Nombre</th><th>Tipo</th><th>Almuerzo</th></tr></thead>
        <tbody>
          <?php foreach ($pasajeros as $i => $pa): ?>
            <tr>
              <td><?= $i + 1 ?></td>
              <td><?= e($pa['nombre_completo']) ?><?= $pa['es_titular'] ? ' (titular)' : '' ?></td>
              <td><?= $pa['tipo'] === 'nino' ? 'Niño' : 'Adulto' ?></td>
              <td><?= e($pa['almuerzo'] ?: '—') ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="sec">
      <h3>Detalle de pago</h3>
      <div class="pagos">
        <div class="pago-l"><span>Precio total</span><strong><?= e(precio($total, $moneda)) ?></strong></div>
        <div class="pago-l pagado"><span>Monto pagado</span><strong><?= e(precio($pagado, $moneda)) ?></strong></div>
        <div class="pago-l saldo total"><span>Saldo pendiente</span><strong><?= e(precio($saldo, $moneda)) ?></strong></div>
      </div>
      <?php if ($saldo > 0): ?>
        <p style="font-size:.85rem;color:#64748b;margin-top:.8rem">El saldo de <strong><?= e(precio($saldo, $moneda)) ?></strong> se cancela el día del tour.</p>
      <?php endif; ?>
    </div>
  </div>

  <div class="recibo-pie">
    Gracias por reservar con <?= e($empresa) ?> · Presenta este recibo el día del tour
  </div>
</div>

</body>
</html>
