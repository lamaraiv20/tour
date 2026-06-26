<?php
require_once __DIR__ . '/../includes/functions.php';
iniciarSesion();
requiereAdmin();
$cfg = configSitio();
$pdo = db();

$id = (int)($_GET['id'] ?? 0);
$mensaje = null; $error = null;

/* Cargar reserva */
function cargarReserva(PDO $pdo, int $id) {
    $st = $pdo->prepare(
        "SELECT r.*, c.nombre_completo, c.numero_celular, c.carnet, c.telefono_remplazo, c.email,
                p.nombre AS paquete, p.moneda, p.precio_adulto, p.precio_nino, p.punto_encuentro,
                p.hora_inicio, p.slug,
                s.fecha_salida, s.hora_salida
         FROM reservas r
         JOIN clientes c ON c.id = r.cliente_id
         JOIN paquetes p ON p.id = r.paquete_id
         LEFT JOIN salidas s ON s.id = r.salida_id
         WHERE r.id = ?"
    );
    $st->execute([$id]);
    return $st->fetch();
}

$r = cargarReserva($pdo, $id);
if (!$r) { redirigir('reservas.php'); }

/* ---- Acciones ---- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValido($_POST['csrf'] ?? null)) {
        $error = 'Sesión expirada. Recarga la página.';
    } else {
        $accion = $_POST['accion'] ?? '';
        $adminId = $_SESSION['admin_id'] ?? null;

        if ($accion === 'aprobar') {
            // 35% como monto pagado al aprobar
            $reserva35 = round((float)$r['monto_total'] * 0.35, 2);
            $pagar = max($reserva35, (float)$r['monto_pagado']);
            $pdo->prepare("UPDATE reservas SET estado='confirmado', monto_pagado=?, fecha_confirmacion=NOW(), atendido_por=? WHERE id=?")
                ->execute([$pagar, $adminId, $id]);
            $mensaje = 'Reserva aprobada. Se registró el pago del 35%.';
        }
        elseif ($accion === 'pago') {
            $monto = (float)($_POST['monto'] ?? 0);
            if ($monto > 0) {
                $nuevo = min((float)$r['monto_total'], (float)$r['monto_pagado'] + $monto);
                $estado = $nuevo >= (float)$r['monto_total'] ? 'pagado' : $r['estado'];
                $set = "monto_pagado=?, estado=?";
                $params = [$nuevo, $estado];
                if ($estado === 'pagado') { $set .= ", fecha_pago=NOW()"; }
                $params[] = $id;
                $pdo->prepare("UPDATE reservas SET $set WHERE id=?")->execute($params);
                $mensaje = 'Pago registrado.';
            } else { $error = 'Ingresa un monto válido.'; }
        }
        elseif ($accion === 'cancelar') {
            $pdo->prepare("UPDATE reservas SET estado='cancelado' WHERE id=?")->execute([$id]);
            // liberar cupo
            if ($r['salida_id']) {
                $personas = (int)$r['cantidad_adultos'] + (int)$r['cantidad_ninos'];
                $pdo->prepare("UPDATE salidas SET cupo_ocupado = GREATEST(0, cupo_ocupado - ?) WHERE id=?")
                    ->execute([$personas, $r['salida_id']]);
            }
            $mensaje = 'Reserva cancelada y cupo liberado.';
        }
        elseif ($accion === 'notas') {
            $pdo->prepare("UPDATE reservas SET notas_admin=? WHERE id=?")->execute([trim($_POST['notas'] ?? '') ?: null, $id]);
            $mensaje = 'Notas guardadas.';
        }
        $r = cargarReserva($pdo, $id); // recargar
    }
}

/* Pasajeros con su almuerzo */
$pasajeros = $pdo->prepare(
    "SELECT rp.*, m.nombre AS almuerzo
     FROM reserva_pasajeros rp
     LEFT JOIN paquete_menu m ON m.id = rp.almuerzo_menu_id
     WHERE rp.reserva_id = ?
     ORDER BY rp.es_titular DESC, rp.tipo, rp.id"
);
$pasajeros->execute([$id]);
$pasajeros = $pasajeros->fetchAll();

[$estLbl, $estColor] = estadoReserva($r['estado']);
$moneda = $r['moneda'];
$total  = (float)$r['monto_total'];
$pagado = (float)$r['monto_pagado'];
$saldo  = $total - $pagado;
$reserva35 = round($total * 0.35, 2);
$esPendiente = $r['estado'] === 'pendiente';
$esCancelado = $r['estado'] === 'cancelado';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reserva <?= e($r['codigo_reserva']) ?></title>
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
        <div><h1>Reserva <?= e($r['codigo_reserva']) ?></h1><p>Detalle completo de la reserva</p></div>
      </div>
      <div class="topbar-der">
        <a href="reservas.php" class="btn-ghost">← Volver</a>
      </div>
    </header>

    <?php if ($mensaje): ?><div class="alerta alerta-exito"><?= e($mensaje) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alerta alerta-error"><?= e($error) ?></div><?php endif; ?>

    <!-- Barra de estado + acciones -->
    <div class="panel res-acciones-bar">
      <div>
        <span class="badge badge-<?= $estColor ?>" style="font-size:.9rem"><?= e($estLbl) ?></span>
        <span class="res-fecha">Reservado el <?= date('d/m/Y H:i', strtotime($r['fecha_reserva'])) ?></span>
      </div>
      <div class="res-acciones">
        <?php if ($esPendiente): ?>
          <form method="post" onsubmit="return confirm('¿Aprobar esta reserva? Se registrará el pago del 35% (<?= e(precio($reserva35,$moneda)) ?>).')">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="accion" value="aprobar">
            <button class="btn-aprobar">✓ Aprobar reserva</button>
          </form>
        <?php endif; ?>
        <?php if (!$esPendiente && !$esCancelado): ?>
          <a href="recibo.php?id=<?= $id ?>" target="_blank" class="btn-recibo">🧾 Imprimir recibo</a>
        <?php endif; ?>
        <?php if (!$esCancelado): ?>
          <form method="post" onsubmit="return confirm('¿Cancelar esta reserva? Se liberará el cupo.')">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="accion" value="cancelar">
            <button class="btn-cancelar">✕ Cancelar</button>
          </form>
        <?php endif; ?>
      </div>
    </div>

    <div class="res-grid">
      <!-- Columna izquierda -->
      <div class="res-col">
        <!-- Cliente / titular -->
        <div class="panel">
          <div class="panel-cab"><h3>Titular de la reserva</h3></div>
          <div class="dato-lista">
            <div><span>Nombre completo</span><strong><?= e($r['nombre_completo']) ?></strong></div>
            <div><span>Carnet (CI)</span><strong><?= e($r['carnet'] ?: '—') ?></strong></div>
            <div><span>Teléfono / WhatsApp</span><strong><?= e($r['numero_celular']) ?></strong></div>
            <div><span>Teléfono de reemplazo</span><strong><?= e($r['telefono_remplazo'] ?: '—') ?></strong></div>
            <div><span>Correo</span><strong><?= e($r['email'] ?: '—') ?></strong></div>
          </div>
        </div>

        <!-- Pasajeros -->
        <div class="panel">
          <div class="panel-cab"><h3>Pasajeros (<?= count($pasajeros) ?>)</h3></div>
          <div class="tabla-scroll">
            <table class="tabla">
              <thead><tr><th>#</th><th>Nombre</th><th>Tipo</th><th>Almuerzo</th></tr></thead>
              <tbody>
                <?php foreach ($pasajeros as $i => $pa): ?>
                  <tr>
                    <td><?= $i + 1 ?></td>
                    <td><b><?= e($pa['nombre_completo']) ?></b><?= $pa['es_titular'] ? ' <span class="badge badge-verde" style="font-size:.65rem">Titular</span>' : '' ?></td>
                    <td><?= $pa['tipo'] === 'nino' ? 'Niño' : 'Adulto' ?></td>
                    <td><?= e($pa['almuerzo'] ?: '—') ?></td>
                  </tr>
                <?php endforeach; ?>
                <?php if (!$pasajeros): ?><tr><td colspan="4" class="vacio">Sin pasajeros registrados.</td></tr><?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Notas admin -->
        <div class="panel">
          <div class="panel-cab"><h3>Notas internas</h3></div>
          <form method="post">
            <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
            <input type="hidden" name="accion" value="notas">
            <textarea name="notas" rows="3" class="res-notas" placeholder="Anotaciones sobre esta reserva..."><?= e($r['notas_admin']) ?></textarea>
            <button class="btn-mini" style="margin-top:.6rem">Guardar notas</button>
          </form>
        </div>
      </div>

      <!-- Columna derecha -->
      <div class="res-col">
        <!-- Tour -->
        <div class="panel">
          <div class="panel-cab"><h3>Detalle del tour</h3></div>
          <div class="dato-lista">
            <div><span>Paquete</span><strong><?= e($r['paquete']) ?></strong></div>
            <div><span>Fecha de salida</span><strong><?= $r['fecha_salida'] ? e(fechaLarga($r['fecha_salida'])) : '—' ?></strong></div>
            <div><span>Hora de inicio</span><strong><?= e(hhmm($r['hora_salida'] ?: $r['hora_inicio'])) ?> hrs</strong></div>
            <div><span>Punto de encuentro</span><strong><?= e($r['punto_encuentro'] ?: '—') ?></strong></div>
            <div><span>Adultos / Niños</span><strong><?= (int)$r['cantidad_adultos'] ?> / <?= (int)$r['cantidad_ninos'] ?></strong></div>
          </div>
        </div>

        <!-- Pagos -->
        <div class="panel">
          <div class="panel-cab"><h3>Resumen de pago</h3></div>
          <div class="pago-resumen">
            <div class="pago-fila"><span>Precio total</span><strong><?= e(precio($total, $moneda)) ?></strong></div>
            <div class="pago-fila"><span>Reserva (35%)</span><strong><?= e(precio($reserva35, $moneda)) ?></strong></div>
            <div class="pago-fila pago-pagado"><span>Pagado</span><strong><?= e(precio($pagado, $moneda)) ?></strong></div>
            <div class="pago-fila pago-saldo"><span>Saldo pendiente</span><strong><?= e(precio($saldo, $moneda)) ?></strong></div>
          </div>

          <?php if (!$esCancelado && $saldo > 0): ?>
            <form method="post" class="pago-form">
              <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
              <input type="hidden" name="accion" value="pago">
              <label>Registrar un pago</label>
              <div class="pago-input">
                <input type="number" name="monto" step="0.01" min="0" max="<?= $saldo ?>" placeholder="<?= e(number_format($saldo,2,'.','')) ?>" required>
                <button class="btn-add">Registrar</button>
              </div>
            </form>
          <?php elseif ($saldo <= 0 && !$esCancelado): ?>
            <p class="pago-completo">✓ Pago completo</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </main>
</div>
<script src="../assets/js/admin.js"></script>
</body>
</html>
