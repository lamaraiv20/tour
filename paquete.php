<?php
require_once __DIR__ . '/includes/functions.php';
iniciarSesion();

$cfg = configSitio();
$slug = trim($_GET['slug'] ?? '');

/* ---- Cargar paquete ---- */
$stmt = db()->prepare(
    "SELECT p.*, d.nombre AS destino, d.departamento_region AS region, c.nombre AS categoria
     FROM paquetes p
     LEFT JOIN destinos d ON d.id = p.destino_id
     LEFT JOIN categorias c ON c.id = p.categoria_id
     WHERE p.slug = ? AND p.estado <> 'inactivo'
     LIMIT 1"
);
$stmt->execute([$slug]);
$paq = $stmt->fetch();

if (!$paq) {
    http_response_code(404);
    $cfgNombre = $cfg['nombre_empresa'] ?? 'BoliviaXplore';
    echo "<!DOCTYPE html><html lang='es'><head><meta charset='utf-8'><title>No encontrado</title></head><body style='font-family:sans-serif;text-align:center;padding:5rem'><h1>😕 Paquete no encontrado</h1><p>El tour que buscas no existe o ya no está disponible.</p><a href='index.php' style='color:#16a34a;font-weight:bold'>← Volver al inicio</a></body></html>";
    exit;
}
$paqueteId = (int)$paq['id'];

/* ---- Datos relacionados ---- */
$galeria = db()->prepare("SELECT url_imagen, texto_alt FROM paquete_galeria WHERE paquete_id=? ORDER BY orden");
$galeria->execute([$paqueteId]);
$galeria = $galeria->fetchAll();

$incluye = db()->prepare("SELECT item, tipo FROM paquete_incluye WHERE paquete_id=? ORDER BY tipo DESC, orden");
$incluye->execute([$paqueteId]);
$incluye = $incluye->fetchAll();

$itinerario = db()->prepare("SELECT dia_numero, titulo, descripcion FROM paquete_itinerario WHERE paquete_id=? ORDER BY dia_numero");
$itinerario->execute([$paqueteId]);
$itinerario = $itinerario->fetchAll();

$almuerzos = db()->prepare("SELECT id, nombre, descripcion FROM paquete_menu WHERE paquete_id=? AND tipo='almuerzo' AND activo=1 ORDER BY orden");
$almuerzos->execute([$paqueteId]);
$almuerzos = $almuerzos->fetchAll();

$refrigerio = db()->prepare("SELECT nombre, descripcion FROM paquete_menu WHERE paquete_id=? AND tipo='refrigerio' AND activo=1 ORDER BY orden LIMIT 1");
$refrigerio->execute([$paqueteId]);
$refrigerio = $refrigerio->fetch();

$salidas = db()->prepare(
    "SELECT id, fecha_salida, hora_salida, cupo_maximo, cupo_ocupado
     FROM salidas
     WHERE paquete_id=? AND estado='disponible' AND fecha_salida >= CURDATE()
     ORDER BY fecha_salida"
);
$salidas->execute([$paqueteId]);
$salidas = $salidas->fetchAll();

$precioAdulto = (float)$paq['precio_adulto'];
$precioNino   = $paq['precio_nino'] !== null ? (float)$paq['precio_nino'] : 0.0;
$moneda       = $paq['moneda'];

$imgPaqDefault = 'https://images.unsplash.com/photo-1526392060635-9d6019884377?q=80&w=1200&auto=format&fit=crop';
$imgDestino = [
    'Salar de Uyuni' => 'https://images.unsplash.com/photo-1601063476271-a159c71ab0b3?q=80&w=1200&auto=format&fit=crop',
    'La Paz'         => 'https://images.unsplash.com/photo-1531968455001-5c5272a41129?q=80&w=1200&auto=format&fit=crop',
];
$imgPrincipal = $paq['imagen_principal'] ?: ($imgDestino[$paq['destino']] ?? $imgPaqDefault);

/* Lista de fotos: principal + galería (sin duplicar) */
$fotos = [['url' => $imgPrincipal, 'alt' => $paq['nombre']]];
foreach ($galeria as $g) {
    if ($g['url_imagen'] !== $imgPrincipal) {
        $fotos[] = ['url' => $g['url_imagen'], 'alt' => $g['texto_alt'] ?: $paq['nombre']];
    }
}

/* ============================================================
   PROCESAR RESERVA (POST)
   ============================================================ */
$resultado = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $resultado = procesarReserva($paq, $almuerzos, $salidas, $precioAdulto, $precioNino);
}

function procesarReserva(array $paq, array $almuerzos, array $salidas, float $precioAdulto, float $precioNino): array
{
    if (!csrfValido($_POST['csrf'] ?? null)) {
        return ['ok' => false, 'msg' => 'Sesión expirada. Recarga la página e intenta de nuevo.'];
    }

    $salidaId   = (int)($_POST['salida_id'] ?? 0);
    $nombreTit  = trim($_POST['titular_nombre'] ?? '');
    $carnet     = trim($_POST['titular_carnet'] ?? '');
    $telefono   = trim($_POST['titular_telefono'] ?? '');
    $telRemp    = trim($_POST['titular_remplazo'] ?? '');
    $email      = trim($_POST['titular_email'] ?? '');
    $almTit     = (int)($_POST['titular_almuerzo'] ?? 0);

    $accNombres   = $_POST['acomp_nombre']   ?? [];
    $accTipos     = $_POST['acomp_tipo']     ?? [];
    $accAlmuerzos = $_POST['acomp_almuerzo'] ?? [];

    /* Validaciones */
    $salidaOk = false;
    foreach ($salidas as $s) { if ((int)$s['id'] === $salidaId) { $salidaOk = true; break; } }
    if (!$salidaOk)                                     return ['ok'=>false,'msg'=>'Selecciona una fecha de salida disponible.'];
    if (mb_strlen($nombreTit) < 3)                      return ['ok'=>false,'msg'=>'Ingresa el nombre completo del titular.'];
    if ($carnet === '')                                 return ['ok'=>false,'msg'=>'Ingresa el número de carnet del titular.'];
    if (!preg_match('/^[0-9+\s]{6,20}$/', $telefono))   return ['ok'=>false,'msg'=>'Ingresa un teléfono válido del titular.'];
    if (!preg_match('/^[0-9+\s]{6,20}$/', $telRemp))    return ['ok'=>false,'msg'=>'Ingresa un teléfono de reemplazo válido.'];
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) return ['ok'=>false,'msg'=>'El correo no es válido.'];

    $almuerzoIds = array_column($almuerzos, 'id');
    if ($almuerzos && !in_array($almTit, array_map('intval', $almuerzoIds), true)) {
        return ['ok'=>false,'msg'=>'Selecciona el almuerzo del titular.'];
    }

    /* Construir lista de pasajeros: titular + acompañantes */
    $pasajeros = [[
        'nombre'   => $nombreTit,
        'tipo'     => 'adulto',
        'almuerzo' => $almTit ?: null,
        'titular'  => 1,
    ]];
    $n = count($accNombres);
    for ($i = 0; $i < $n; $i++) {
        $nom = trim($accNombres[$i] ?? '');
        if ($nom === '') return ['ok'=>false,'msg'=>'Completa el nombre de todos los acompañantes.'];
        $tipo = ($accTipos[$i] ?? 'adulto') === 'nino' ? 'nino' : 'adulto';
        $alm  = (int)($accAlmuerzos[$i] ?? 0) ?: null;
        if ($almuerzos && !$alm) return ['ok'=>false,'msg'=>'Selecciona el almuerzo de cada acompañante.'];
        $pasajeros[] = ['nombre'=>$nom, 'tipo'=>$tipo, 'almuerzo'=>$alm, 'titular'=>0];
    }

    $adultos = count(array_filter($pasajeros, fn($p) => $p['tipo'] === 'adulto'));
    $ninos   = count(array_filter($pasajeros, fn($p) => $p['tipo'] === 'nino'));
    if ($adultos < 1) return ['ok'=>false,'msg'=>'Debe haber al menos un adulto (el titular).'];

    $montoTotal = $adultos * $precioAdulto + $ninos * $precioNino;
    $montoReserva = round($montoTotal * 0.35, 2);

    $celularLimpio = preg_replace('/\s+/', '', $telefono);

    try {
        $pdo = db();
        $pdo->beginTransaction();

        /* Cliente titular (por celular único) */
        $st = $pdo->prepare("SELECT id FROM clientes WHERE numero_celular=?");
        $st->execute([$celularLimpio]);
        $clienteId = $st->fetchColumn();
        if ($clienteId) {
            $pdo->prepare("UPDATE clientes SET nombre_completo=?, carnet=?, telefono_remplazo=?, email=? WHERE id=?")
                ->execute([$nombreTit, $carnet, $telRemp, $email ?: null, $clienteId]);
        } else {
            $pdo->prepare("INSERT INTO clientes (nombre_completo, numero_celular, carnet, telefono_remplazo, email) VALUES (?,?,?,?,?)")
                ->execute([$nombreTit, $celularLimpio, $carnet, $telRemp, $email ?: null]);
            $clienteId = (int)$pdo->lastInsertId();
        }

        /* Fecha de la salida elegida */
        $st = $pdo->prepare("SELECT fecha_salida FROM salidas WHERE id=?");
        $st->execute([$salidaId]);
        $fechaTour = $st->fetchColumn();

        /* Mensaje WhatsApp */
        $personasTxt = "$adultos adulto(s)" . ($ninos > 0 ? ", $ninos niño(s)" : '');
        $wsp = whatsappLink($paq['nombre'], fechaLarga($fechaTour), $personasTxt, $nombreTit);

        /* Reserva */
        $codigo = generarCodigoReserva();
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        $pdo->prepare(
            "INSERT INTO reservas
                (codigo_reserva, cliente_id, paquete_id, salida_id, fecha_tour_deseada,
                 cantidad_adultos, cantidad_ninos, monto_total, estado, mensaje_whatsapp, ip_origen)
             VALUES (?,?,?,?,?,?,?,?, 'pendiente', ?, ?)"
        )->execute([$codigo, $clienteId, $paq['id'], $salidaId, $fechaTour, $adultos, $ninos, $montoTotal, $wsp, $ip]);
        $reservaId = (int)$pdo->lastInsertId();

        /* Pasajeros */
        $insPas = $pdo->prepare(
            "INSERT INTO reserva_pasajeros (reserva_id, nombre_completo, tipo, almuerzo_menu_id, es_titular) VALUES (?,?,?,?,?)"
        );
        foreach ($pasajeros as $p) {
            $insPas->execute([$reservaId, $p['nombre'], $p['tipo'], $p['almuerzo'], $p['titular']]);
        }

        /* Cupo */
        $pdo->prepare("UPDATE salidas SET cupo_ocupado = cupo_ocupado + ? WHERE id=?")
            ->execute([count($pasajeros), $salidaId]);

        $pdo->commit();

        return [
            'ok'       => true,
            'codigo'   => $codigo,
            'total'    => $montoTotal,
            'reserva'  => $montoReserva,
            'fecha'    => $fechaTour,
            'personas' => $personasTxt,
            'whatsapp' => $wsp,
        ];
    } catch (Throwable $ex) {
        if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
        return ['ok'=>false,'msg'=>'Ocurrió un error al registrar tu reserva. Intenta nuevamente.'];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($paq['nombre']) ?> · <?= e($cfg['nombre_empresa'] ?? 'BoliviaXplore') ?></title>
<link rel="icon" type="image/png" href="logo.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css?v=<?= @filemtime(__DIR__ . '/assets/css/style.css') ?>">
<link rel="stylesheet" href="assets/css/paquete.css?v=<?= @filemtime(__DIR__ . '/assets/css/paquete.css') ?>">
</head>
<body class="pagina-detalle">

<!-- NAV -->
<nav class="nav scrolled" id="nav">
  <div class="contenedor">
    <a href="index.php" class="logo"><img src="logo.png" alt="<?= e($cfg['nombre_empresa'] ?? 'BoliviaXplore') ?>" class="logo-img"> <?= e($cfg['nombre_empresa'] ?? 'BoliviaXplore') ?></a>
    <ul class="nav-links" id="navLinks">
      <li><a href="index.php">Inicio</a></li>
      <li><a href="index.php#paquetes">Paquetes</a></li>
      <li><a href="index.php#destinos">Destinos</a></li>
      <li><a href="admin/login.php" style="opacity:.7">Administrador</a></li>
    </ul>
    <button class="nav-toggle" id="navToggle">☰</button>
  </div>
</nav>

<?php if ($resultado && $resultado['ok']): ?>
  <!-- CONFIRMACIÓN -->
  <div class="confirmacion">
    <div class="confirmacion-card">
      <div class="conf-check">✓</div>
      <h1>¡Reserva registrada!</h1>
      <p>Tu código de reserva es</p>
      <div class="conf-codigo"><?= e($resultado['codigo']) ?></div>
      <div class="conf-detalle">
        <div><span>Tour</span><strong><?= e($paq['nombre']) ?></strong></div>
        <div><span>Fecha</span><strong><?= e(fechaLarga($resultado['fecha'])) ?> · 06:30</strong></div>
        <div><span>Personas</span><strong><?= e($resultado['personas']) ?></strong></div>
        <div><span>Precio total</span><strong><?= e(precio($resultado['total'], $moneda)) ?></strong></div>
        <div class="conf-reserva"><span>Reserva (35%)</span><strong><?= e(precio($resultado['reserva'], $moneda)) ?></strong></div>
      </div>
      <p class="conf-nota">Para confirmar tu cupo, realiza el pago del <strong>35% (<?= e(precio($resultado['reserva'], $moneda)) ?>)</strong>. Te enviaremos los datos de pago por WhatsApp.</p>

      <div class="conf-cta">
        <span class="conf-cta-num">1</span>
        <p>Haz clic en el botón de abajo para <strong>confirmar tu reserva por WhatsApp</strong> y recibir los datos de pago.</p>
      </div>

      <div class="conf-acciones">
        <a href="<?= e($resultado['whatsapp']) ?>" target="_blank" class="btn btn-wsp btn-confirmar">
          <svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 0 0-8.5 15.2L2 22l4.9-1.4A10 10 0 1 0 12 2z"/><path d="M8.5 8.5c.3 2 1.5 3.7 3 5 1.2 1 2.6 1.7 3.8 1.8.5 0 .9-.3 1.1-.8.1-.4 0-.7-.2-.9l-1.5-1c-.3-.2-.7-.1-.9.1l-.5.6c-1-.5-1.8-1.3-2.3-2.3l.6-.5c.3-.2.3-.6.1-.9l-1-1.5c-.2-.3-.6-.4-.9-.2-.5.2-.8.6-.8 1.1z"/></svg>
          Confirmar reserva por WhatsApp
        </a>
        <a href="index.php" class="btn btn-claro" style="color:var(--tinta);border-color:#e2e8f0">Volver al inicio</a>
      </div>
    </div>
  </div>
<?php else: ?>

<!-- HERO DETALLE -->
<header class="detalle-hero" style="background-image:linear-gradient(180deg,rgba(4,30,24,.35),rgba(4,30,24,.85)),url('<?= e($imgPrincipal) ?>')">
  <div class="contenedor">
    <a href="index.php#paquetes" class="detalle-volver">← Volver a paquetes</a>
    <span class="detalle-cat"><?= e($paq['categoria'] ?: 'Tour') ?></span>
    <h1><?= e($paq['nombre']) ?></h1>
    <div class="detalle-meta">
      <span>📍 <?= e($paq['destino']) ?>, <?= e($paq['region']) ?></span>
      <span>🗓️ <?= (int)$paq['duracion_dias'] ?> día(s) / <?= (int)$paq['duracion_noches'] ?> noche(s)</span>
      <span>⏰ <?= e(hhmm($paq['hora_inicio'])) ?> - <?= e(hhmm($paq['hora_fin'])) ?></span>
      <?php if (!empty($paq['categoria'])): ?><span>🏷️ <?= e($paq['categoria']) ?></span><?php endif; ?>
    </div>
    <button type="button" class="detalle-fotos-btn" onclick="abrirGaleria(0)">📷 Ver fotos (<?= count($fotos) ?>)</button>
  </div>
</header>

<main class="detalle-cuerpo contenedor">
  <div class="detalle-grid">

    <!-- COLUMNA IZQUIERDA: info -->
    <div class="detalle-info">
      <?php if (count($fotos) > 0): ?>
        <section class="bloque bloque-galeria">
          <div class="galeria-cab">
            <h2>📸 Galería</h2>
            <span>Desliza para ver las <?= count($fotos) ?> fotos →</span>
          </div>
          <div class="carrusel">
            <div class="carrusel-track" id="carruselTrack">
              <?php foreach ($fotos as $i => $f): ?>
                <div class="carrusel-slide" onclick="abrirGaleria(<?= $i ?>)">
                  <img src="<?= e($f['url']) ?>" alt="<?= e($f['alt']) ?>" loading="<?= $i === 0 ? 'eager' : 'lazy' ?>">
                  <span class="carrusel-zoom">⤢</span>
                </div>
              <?php endforeach; ?>
            </div>
            <?php if (count($fotos) > 1): ?>
              <button type="button" class="carrusel-flecha izq" id="carrIzq" aria-label="Anterior">‹</button>
              <button type="button" class="carrusel-flecha der" id="carrDer" aria-label="Siguiente">›</button>
              <div class="carrusel-dots" id="carruselDots"></div>
            <?php endif; ?>
          </div>
        </section>
      <?php endif; ?>

      <?php if ($paq['descripcion_completa'] || $paq['descripcion_corta']): ?>
        <section class="bloque">
          <h2>Sobre este tour</h2>
          <p><?= nl2br(e($paq['descripcion_completa'] ?: $paq['descripcion_corta'])) ?></p>
        </section>
      <?php endif; ?>

      <section class="bloque bloque-horario">
        <div class="horario-item"><span class="ho-ico">🕡</span><div><small>Hora de inicio</small><strong><?= e(hhmm($paq['hora_inicio'])) ?> hrs</strong></div></div>
        <div class="horario-item"><span class="ho-ico">🏁</span><div><small>Hora aproximada de retorno</small><strong><?= e(hhmm($paq['hora_fin'])) ?> hrs</strong></div></div>
        <?php if ($paq['punto_encuentro']): ?>
          <div class="horario-item"><span class="ho-ico">📌</span><div><small>Punto de encuentro</small><strong><?= e($paq['punto_encuentro']) ?></strong></div></div>
        <?php endif; ?>
      </section>

      <?php if ($incluye): ?>
        <section class="bloque">
          <h2>✨ Este tour incluye</h2>
          <div class="incluye-grid">
            <?php foreach ($incluye as $it): if ($it['tipo'] !== 'incluye') continue; ?>
              <div class="incluye-item">
                <span class="inc-ico"><?= iconoIncluye($it['item']) ?></span>
                <span><?= e($it['item']) ?></span>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>

      <?php if ($refrigerio): ?>
        <section class="bloque bloque-refri">
          <h2>🥪 Refrigerio incluido</h2>
          <p><strong><?= e($refrigerio['nombre']) ?>.</strong> <?= e($refrigerio['descripcion']) ?></p>
        </section>
      <?php endif; ?>

      <?php if ($itinerario): ?>
        <section class="bloque">
          <h2>Itinerario</h2>
          <div class="itinerario">
            <?php foreach ($itinerario as $dia): ?>
              <div class="itin-dia">
                <span class="itin-num">Día <?= (int)$dia['dia_numero'] ?></span>
                <div><strong><?= e($dia['titulo']) ?></strong><p><?= e($dia['descripcion']) ?></p></div>
              </div>
            <?php endforeach; ?>
          </div>
        </section>
      <?php endif; ?>
    </div>

    <!-- COLUMNA DERECHA: reserva -->
    <aside class="detalle-reserva">
      <div class="reserva-card">
        <div class="reserva-precio">
          <span>Desde</span>
          <strong><?= e(precio($precioAdulto, $moneda)) ?></strong>
          <small>por adulto<?php if ($precioNino > 0): ?> · niños <?= e(precio($precioNino, $moneda)) ?><?php endif; ?></small>
        </div>

        <?php if ($resultado && !$resultado['ok']): ?>
          <div class="alerta alerta-error"><?= e($resultado['msg']) ?></div>
        <?php endif; ?>

        <?php if (!$salidas): ?>
          <p class="sin-fechas">No hay fechas disponibles por ahora. Escríbenos por WhatsApp para coordinar.</p>
          <a href="<?= e(whatsappLink($paq['nombre'])) ?>" target="_blank" class="btn btn-wsp" style="width:100%;justify-content:center">Consultar por WhatsApp</a>
        <?php else: ?>
        <form method="post" id="formReserva"
              data-precio-adulto="<?= $precioAdulto ?>"
              data-precio-nino="<?= $precioNino ?>"
              data-moneda="<?= e($moneda) ?>">
          <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">

          <!-- Fecha y personas -->
          <div class="rsv-bloque rsv-bloque-top">
            <h3><span class="rsv-num">1</span> Fecha y personas</h3>
            <div class="rsv-campo">
              <label><svg class="campo-ico" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 9h18M8 3v4M16 3v4"/></svg> Elige el día disponible</label>
              <select name="salida_id" required>
                <option value="">Selecciona una fecha…</option>
                <?php foreach ($salidas as $s):
                    $cupos = (int)$s['cupo_maximo'] - (int)$s['cupo_ocupado']; ?>
                  <option value="<?= (int)$s['id'] ?>" <?= $cupos <= 0 ? 'disabled' : '' ?>>
                    <?= e(fechaLarga($s['fecha_salida'])) ?> · <?= e(hhmm($s['hora_salida'])) ?> hrs
                    <?= $cupos <= 0 ? '(Agotado)' : "($cupos cupos)" ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="rsv-doble">
              <div class="rsv-campo">
                <label><svg class="campo-ico" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M5 21c0-3.9 3.1-7 7-7s7 3.1 7 7"/></svg> Adultos</label>
                <input type="number" id="numAdultos" name="num_adultos" min="1" max="30" value="1" required inputmode="numeric">
              </div>
              <div class="rsv-campo">
                <label><svg class="campo-ico" viewBox="0 0 24 24"><circle cx="12" cy="9" r="3"/><path d="M7 21c0-3 2.2-5 5-5s5 2 5 5"/></svg> Niños</label>
                <input type="number" id="numNinos" name="num_ninos" min="0" max="30" value="0" inputmode="numeric">
              </div>
            </div>
            <div class="rsv-encuentro">
              <svg class="campo-ico" viewBox="0 0 24 24"><path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>
              <div>
                <small>Punto de encuentro</small>
                <strong><?= !empty($paq['punto_encuentro']) ? e($paq['punto_encuentro']) : 'Se coordina por WhatsApp al confirmar tu reserva' ?></strong>
              </div>
            </div>
          </div>

          <?php if ($almuerzos): ?>
          <!-- Menú del día (referencia) -->
          <div class="menu-dia">
            <div class="menu-dia-cab">
              <svg class="campo-ico" viewBox="0 0 24 24"><path d="M5 3v7a2 2 0 0 0 2 2h0a2 2 0 0 0 2-2V3M7 3v18M17 3c-1.5 0-3 1.5-3 4s1.5 4 3 4v10"/></svg>
              <span>Menú de almuerzo a elegir</span>
            </div>
            <ul class="menu-dia-lista">
              <?php foreach ($almuerzos as $a): ?>
                <li>
                  <strong><?= e($a['nombre']) ?></strong>
                  <?php if (!empty($a['descripcion'])): ?><span><?= e($a['descripcion']) ?></span><?php endif; ?>
                </li>
              <?php endforeach; ?>
            </ul>
            <?php if (!empty($refrigerio)): ?>
              <div class="menu-dia-refri">
                <span class="menu-refri-tag">Refrigerio</span>
                <span><?= e($refrigerio['nombre']) ?><?php if (!empty($refrigerio['descripcion']) && $refrigerio['descripcion'] !== $refrigerio['nombre']): ?> · <?= e($refrigerio['descripcion']) ?><?php endif; ?></span>
              </div>
            <?php endif; ?>
          </div>
          <?php endif; ?>

          <!-- Titular -->
          <div class="rsv-bloque">
            <h3><span class="rsv-num">2</span> Datos del titular</h3>
            <div class="rsv-campo">
              <label>Nombre completo *</label>
              <input type="text" name="titular_nombre" required placeholder="Ej. María Quispe Mamani">
            </div>
            <div class="rsv-campo">
              <label>N° de Carnet (CI) *</label>
              <input type="text" name="titular_carnet" required placeholder="Ej. 8765432 LP" inputmode="numeric">
            </div>
            <div class="rsv-campo">
              <label>Teléfono / WhatsApp *</label>
              <input type="tel" name="titular_telefono" required placeholder="Ej. 70000000" pattern="[0-9+\s]{6,20}" inputmode="tel">
            </div>
            <div class="rsv-campo">
              <label>Teléfono de reemplazo *</label>
              <input type="tel" name="titular_remplazo" required placeholder="Otro contacto por si acaso" pattern="[0-9+\s]{6,20}" inputmode="tel">
            </div>
            <div class="rsv-campo">
              <label>Correo electrónico</label>
              <input type="email" name="titular_email" placeholder="correo@ejemplo.com" inputmode="email">
            </div>
            <?php if ($almuerzos): ?>
              <div class="rsv-campo">
                <label><svg class="campo-ico" viewBox="0 0 24 24"><path d="M5 3v7a2 2 0 0 0 2 2h0a2 2 0 0 0 2-2V3M7 3v18M17 3c-1.5 0-3 1.5-3 4s1.5 4 3 4v10"/></svg> Almuerzo del titular *</label>
                <select name="titular_almuerzo" required>
                  <option value="">Elige tu almuerzo…</option>
                  <?php foreach ($almuerzos as $a): ?>
                    <option value="<?= (int)$a['id'] ?>"><?= e($a['nombre']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            <?php endif; ?>
          </div>

          <!-- Acompañantes (generados por JS) -->
          <div class="rsv-bloque" id="bloqueAcomp" style="display:none">
            <h3><span class="rsv-num">3</span> Acompañantes</h3>
            <div id="acompContenedor"></div>
          </div>

          <!-- Cotización -->
          <div class="cotizacion">
            <div class="cot-fila"><span>Adultos (<span id="cotNumAd">1</span> × <?= e(precio($precioAdulto, $moneda)) ?>)</span><strong id="cotAdultos">—</strong></div>
            <div class="cot-fila" id="cotFilaNinos" style="display:none"><span>Niños (<span id="cotNumNi">0</span> × <?= e(precio($precioNino, $moneda)) ?>)</span><strong id="cotNinos">—</strong></div>
            <div class="cot-fila cot-total"><span>Precio total</span><strong id="cotTotal">—</strong></div>
            <div class="cot-fila cot-reserva"><span>Reserva ahora (35%)</span><strong id="cotReserva">—</strong></div>
            <p class="cot-nota">El saldo restante se paga el día del tour.</p>
          </div>

          <!-- Plantilla de almuerzos para JS -->
          <template id="tplAlmuerzo">
            <select class="acomp-almuerzo" required>
              <option value="">Elige almuerzo…</option>
              <?php foreach ($almuerzos as $a): ?>
                <option value="<?= (int)$a['id'] ?>"><?= e($a['nombre']) ?></option>
              <?php endforeach; ?>
            </select>
          </template>

          <button type="submit" class="btn btn-primario btn-reservar">
            Confirmar reserva
            <svg viewBox="0 0 24 24"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
          </button>
          <p class="rsv-seguro"><svg viewBox="0 0 24 24"><path d="M12 3l7 3v6c0 4-3 7-7 9-4-2-7-5-7-9V6z"/><path d="M9 12l2 2 4-4"/></svg> Pago seguro · Solo reservas el 35% hoy</p>
        </form>
        <?php endif; ?>
      </div>
    </aside>

  </div>
</main>

<!-- WhatsApp flotante -->
<a href="<?= e(whatsappLink($paq['nombre'])) ?>" target="_blank" class="wsp-flotante" title="Escríbenos">💬</a>

<!-- Lightbox de galería -->
<div class="lightbox" id="lightbox" aria-hidden="true">
  <button class="lb-cerrar" onclick="cerrarGaleria()" aria-label="Cerrar">×</button>
  <button class="lb-nav lb-prev" onclick="navGaleria(-1)" aria-label="Anterior">‹</button>
  <figure class="lb-figura">
    <img id="lbImg" src="" alt="">
    <figcaption id="lbContador"></figcaption>
  </figure>
  <button class="lb-nav lb-next" onclick="navGaleria(1)" aria-label="Siguiente">›</button>
</div>
<script>const FOTOS = <?= json_encode(array_column($fotos, 'url'), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?>;</script>

<?php endif; ?>

<script src="assets/js/paquete.js?v=<?= @filemtime(__DIR__ . '/assets/js/paquete.js') ?>"></script>
</body>
</html>
