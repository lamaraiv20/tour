<?php
require_once __DIR__ . '/../includes/functions.php';
iniciarSesion();
requiereAdmin();
$cfg = configSitio();
$pdo = db();

$id = (int)($_GET['id'] ?? 0);
$mensaje = null; $error = null;

/* Cargar catálogos */
$categorias = $pdo->query("SELECT id,nombre FROM categorias WHERE activo=1 ORDER BY nombre")->fetchAll();
$destinos   = $pdo->query("SELECT id,nombre,departamento_region FROM destinos WHERE activo=1 ORDER BY nombre")->fetchAll();

/* ===================== ACCIONES POST ===================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValido($_POST['csrf'] ?? null)) {
        $error = 'Sesión expirada. Recarga la página.';
    } else {
        $accion = $_POST['accion'] ?? '';

        /* ---- Guardar datos principales (crear / editar) ---- */
        if ($accion === 'guardar') {
            $nombre = trim($_POST['nombre'] ?? '');
            if ($nombre === '') {
                $error = 'El nombre del paquete es obligatorio.';
            } else {
                $datos = [
                    'categoria_id'         => ($_POST['categoria_id'] ?? '') ?: null,
                    'destino_id'           => ($_POST['destino_id'] ?? '') ?: null,
                    'nombre'               => $nombre,
                    'descripcion_corta'    => trim($_POST['descripcion_corta'] ?? '') ?: null,
                    'descripcion_completa' => trim($_POST['descripcion_completa'] ?? '') ?: null,
                    'duracion_dias'        => max(1, (int)($_POST['duracion_dias'] ?? 1)),
                    'duracion_noches'      => max(0, (int)($_POST['duracion_noches'] ?? 0)),
                    'precio_adulto'        => (float)($_POST['precio_adulto'] ?? 0),
                    'precio_nino'          => ($_POST['precio_nino'] ?? '') !== '' ? (float)$_POST['precio_nino'] : null,
                    'moneda'               => trim($_POST['moneda'] ?? 'BOB') ?: 'BOB',
                    'dificultad'           => in_array($_POST['dificultad'] ?? '', ['baja','media','alta'], true) ? $_POST['dificultad'] : 'baja',
                    'punto_encuentro'      => trim($_POST['punto_encuentro'] ?? '') ?: null,
                    'hora_inicio'          => ($_POST['hora_inicio'] ?? '') ?: '06:30',
                    'hora_fin'             => ($_POST['hora_fin'] ?? '') ?: null,
                    'recomendaciones'      => trim($_POST['recomendaciones'] ?? '') ?: null,
                    'requisitos'           => trim($_POST['requisitos'] ?? '') ?: null,
                    'destacado'            => isset($_POST['destacado']) ? 1 : 0,
                    'estado'               => in_array($_POST['estado'] ?? '', ['activo','inactivo','agotado'], true) ? $_POST['estado'] : 'activo',
                ];

                if ($id > 0) {
                    /* EDITAR */
                    $sets = implode(', ', array_map(fn($k) => "$k = :$k", array_keys($datos)));
                    $datos['id'] = $id;
                    $pdo->prepare("UPDATE paquetes SET $sets WHERE id = :id")->execute($datos);
                    $mensaje = 'Datos del paquete actualizados.';
                } else {
                    /* CREAR — generar slug único */
                    $base = slugify($nombre); $slug = $base; $n = 2;
                    $chk = $pdo->prepare("SELECT COUNT(*) FROM paquetes WHERE slug = ?");
                    while (true) {
                        $chk->execute([$slug]);
                        if (!$chk->fetchColumn()) break;
                        $slug = $base . '-' . $n++;
                    }
                    $datos['slug'] = $slug;
                    $cols = implode(', ', array_keys($datos));
                    $vals = implode(', ', array_map(fn($k) => ":$k", array_keys($datos)));
                    $pdo->prepare("INSERT INTO paquetes ($cols) VALUES ($vals)")->execute($datos);
                    $nuevoId = (int)$pdo->lastInsertId();
                    redirigir("paquete_form.php?id=$nuevoId&creado=1");
                }
            }
        }

        /* ---- Salidas ---- */
        elseif ($accion === 'salida_add' && $id > 0) {
            $fecha = $_POST['fecha_salida'] ?? '';
            if ($fecha) {
                $pdo->prepare("INSERT INTO salidas (paquete_id, fecha_salida, hora_salida, cupo_maximo) VALUES (?,?,?,?)")
                    ->execute([$id, $fecha, ($_POST['hora_salida'] ?? '06:30') ?: '06:30', max(1,(int)($_POST['cupo_maximo'] ?? 20))]);
                $mensaje = 'Fecha de salida agregada.';
            } else { $error = 'Selecciona una fecha.'; }
        }
        elseif ($accion === 'salida_del' && $id > 0) {
            $sid = (int)($_POST['salida_id'] ?? 0);
            $ocupado = (int)$pdo->query("SELECT cupo_ocupado FROM salidas WHERE id=$sid")->fetchColumn();
            if ($ocupado > 0) {
                $error = 'No se puede eliminar: esta salida ya tiene reservas. Cámbiala a "cancelada".';
            } else {
                $pdo->prepare("DELETE FROM salidas WHERE id=? AND paquete_id=?")->execute([$sid, $id]);
                $mensaje = 'Salida eliminada.';
            }
        }
        elseif ($accion === 'salida_estado' && $id > 0) {
            $sid = (int)($_POST['salida_id'] ?? 0);
            $est = in_array($_POST['estado'] ?? '', ['disponible','agotado','cancelado','finalizado'], true) ? $_POST['estado'] : 'disponible';
            $pdo->prepare("UPDATE salidas SET estado=? WHERE id=? AND paquete_id=?")->execute([$est, $sid, $id]);
            $mensaje = 'Estado de la salida actualizado.';
        }

        /* ---- Menú (almuerzo / refrigerio) ---- */
        elseif ($accion === 'menu_add' && $id > 0) {
            $tipo = ($_POST['tipo'] ?? 'almuerzo') === 'refrigerio' ? 'refrigerio' : 'almuerzo';
            $nom  = trim($_POST['menu_nombre'] ?? '');
            if ($nom) {
                $pdo->prepare("INSERT INTO paquete_menu (paquete_id, tipo, nombre, descripcion, activo, orden) VALUES (?,?,?,?,1,?)")
                    ->execute([$id, $tipo, $nom, trim($_POST['menu_desc'] ?? '') ?: null, (int)($_POST['menu_orden'] ?? 0)]);
                $mensaje = ucfirst($tipo) . ' agregado.';
            } else { $error = 'Escribe el nombre del menú.'; }
        }
        elseif ($accion === 'menu_del' && $id > 0) {
            $pdo->prepare("DELETE FROM paquete_menu WHERE id=? AND paquete_id=?")->execute([(int)($_POST['menu_id'] ?? 0), $id]);
            $mensaje = 'Opción de menú eliminada.';
        }

        /* ---- Incluye / No incluye ---- */
        elseif ($accion === 'inc_add' && $id > 0) {
            $tipo = ($_POST['tipo'] ?? 'incluye') === 'no_incluye' ? 'no_incluye' : 'incluye';
            $item = trim($_POST['inc_item'] ?? '');
            if ($item) {
                $pdo->prepare("INSERT INTO paquete_incluye (paquete_id, item, tipo, orden) VALUES (?,?,?,?)")
                    ->execute([$id, $item, $tipo, (int)($_POST['inc_orden'] ?? 0)]);
                $mensaje = 'Elemento agregado.';
            } else { $error = 'Escribe el elemento.'; }
        }
        elseif ($accion === 'inc_del' && $id > 0) {
            $pdo->prepare("DELETE FROM paquete_incluye WHERE id=? AND paquete_id=?")->execute([(int)($_POST['inc_id'] ?? 0), $id]);
            $mensaje = 'Elemento eliminado.';
        }
    }
}

/* ===================== CARGAR DATOS ===================== */
$esNuevo = ($id === 0);
if (!$esNuevo) {
    $st = $pdo->prepare("SELECT * FROM paquetes WHERE id=?");
    $st->execute([$id]);
    $paq = $st->fetch();
    if (!$paq) { redirigir('paquetes.php'); }

    $salidas = $pdo->prepare("SELECT * FROM salidas WHERE paquete_id=? ORDER BY fecha_salida");
    $salidas->execute([$id]); $salidas = $salidas->fetchAll();

    $menus = $pdo->prepare("SELECT * FROM paquete_menu WHERE paquete_id=? ORDER BY tipo, orden, id");
    $menus->execute([$id]); $menus = $menus->fetchAll();
    $almuerzos  = array_filter($menus, fn($m) => $m['tipo'] === 'almuerzo');
    $refrigerios = array_filter($menus, fn($m) => $m['tipo'] === 'refrigerio');

    $incluye = $pdo->prepare("SELECT * FROM paquete_incluye WHERE paquete_id=? ORDER BY tipo DESC, orden, id");
    $incluye->execute([$id]); $incluye = $incluye->fetchAll();
    $incSi = array_filter($incluye, fn($x) => $x['tipo'] === 'incluye');
    $incNo = array_filter($incluye, fn($x) => $x['tipo'] === 'no_incluye');
} else {
    $paq = [
        'nombre'=>'','categoria_id'=>'','destino_id'=>'','descripcion_corta'=>'','descripcion_completa'=>'',
        'duracion_dias'=>1,'duracion_noches'=>0,'precio_adulto'=>'','precio_nino'=>'','moneda'=>'BOB',
        'dificultad'=>'baja','punto_encuentro'=>'','hora_inicio'=>'06:30','hora_fin'=>'13:30',
        'recomendaciones'=>'','requisitos'=>'','destacado'=>0,'estado'=>'activo',
    ];
}
if (isset($_GET['creado'])) { $mensaje = 'Paquete creado. Ahora completa fechas, menús e inclusiones.'; }

function sel($a, $b) { return (string)$a === (string)$b ? 'selected' : ''; }
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $esNuevo ? 'Nuevo paquete' : 'Editar: ' . e($paq['nombre']) ?> · <?= e($cfg['nombre_empresa'] ?? 'BoliviaXplore') ?></title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/admin.css?v=<?= @filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
</head>
<body>
<div class="admin-layout">
  <?php $activo = 'paquetes'; include __DIR__ . '/_sidebar.php'; ?>
  <main class="contenido">
    <header class="topbar">
      <div class="topbar-izq">
        <button class="menu-btn" id="menuBtn">☰</button>
        <div>
          <h1><?= $esNuevo ? 'Nuevo paquete' : 'Editar paquete' ?></h1>
          <p><?= $esNuevo ? 'Crea un nuevo tour' : e($paq['nombre']) ?></p>
        </div>
      </div>
      <div class="topbar-der">
        <a href="paquetes.php" class="btn-ghost">← Volver</a>
        <?php if (!$esNuevo): ?>
          <a href="../paquete.php?slug=<?= e($paq['slug']) ?>" target="_blank" class="btn-ghost">👁 Ver en sitio</a>
        <?php endif; ?>
      </div>
    </header>

    <?php if ($mensaje): ?><div class="alerta alerta-exito"><?= e($mensaje) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alerta alerta-error"><?= e($error) ?></div><?php endif; ?>

    <!-- ============ DATOS PRINCIPALES ============ -->
    <div class="panel">
      <div class="panel-cab"><h3>Información del tour</h3></div>
      <form method="post" class="form-grid">
        <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
        <input type="hidden" name="accion" value="guardar">

        <div class="campo col-2">
          <label>Nombre del paquete *</label>
          <input type="text" name="nombre" required value="<?= e($paq['nombre']) ?>" placeholder="Ej. City Tour La Paz + Teleférico">
        </div>

        <div class="campo">
          <label>Categoría</label>
          <select name="categoria_id">
            <option value="">— Sin categoría —</option>
            <?php foreach ($categorias as $c): ?>
              <option value="<?= $c['id'] ?>" <?= sel($c['id'], $paq['categoria_id']) ?>><?= e($c['nombre']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="campo">
          <label>Destino</label>
          <select name="destino_id">
            <option value="">— Sin destino —</option>
            <?php foreach ($destinos as $d): ?>
              <option value="<?= $d['id'] ?>" <?= sel($d['id'], $paq['destino_id']) ?>><?= e($d['nombre']) ?> (<?= e($d['departamento_region']) ?>)</option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="campo col-2">
          <label>Descripción corta <small>(aparece en la tarjeta)</small></label>
          <input type="text" name="descripcion_corta" maxlength="500" value="<?= e($paq['descripcion_corta']) ?>" placeholder="Una frase que resuma el tour">
        </div>

        <div class="campo col-2">
          <label>Descripción completa</label>
          <textarea name="descripcion_completa" rows="4" placeholder="Detalle del tour..."><?= e($paq['descripcion_completa']) ?></textarea>
        </div>

        <div class="campo">
          <label>Precio adulto *</label>
          <input type="number" name="precio_adulto" step="0.01" min="0" required value="<?= e($paq['precio_adulto']) ?>" placeholder="250">
        </div>
        <div class="campo">
          <label>Precio niño</label>
          <input type="number" name="precio_nino" step="0.01" min="0" value="<?= e($paq['precio_nino']) ?>" placeholder="200">
        </div>

        <div class="campo">
          <label>Moneda</label>
          <input type="text" name="moneda" maxlength="10" value="<?= e($paq['moneda']) ?>">
        </div>
        <div class="campo">
          <label>Dificultad</label>
          <select name="dificultad">
            <option value="baja"  <?= sel('baja',  $paq['dificultad']) ?>>Baja</option>
            <option value="media" <?= sel('media', $paq['dificultad']) ?>>Media</option>
            <option value="alta"  <?= sel('alta',  $paq['dificultad']) ?>>Alta</option>
          </select>
        </div>

        <div class="campo">
          <label>Duración (días)</label>
          <input type="number" name="duracion_dias" min="1" value="<?= e($paq['duracion_dias']) ?>">
        </div>
        <div class="campo">
          <label>Duración (noches)</label>
          <input type="number" name="duracion_noches" min="0" value="<?= e($paq['duracion_noches']) ?>">
        </div>

        <div class="campo">
          <label>Hora de inicio</label>
          <input type="time" name="hora_inicio" value="<?= e(substr((string)$paq['hora_inicio'],0,5)) ?>">
        </div>
        <div class="campo">
          <label>Hora de fin (aprox.)</label>
          <input type="time" name="hora_fin" value="<?= e(substr((string)$paq['hora_fin'],0,5)) ?>">
        </div>

        <div class="campo col-2">
          <label>Punto de encuentro</label>
          <input type="text" name="punto_encuentro" value="<?= e($paq['punto_encuentro']) ?>" placeholder="Ej. Plaza San Francisco, La Paz">
        </div>

        <div class="campo col-2">
          <label>Recomendaciones</label>
          <textarea name="recomendaciones" rows="2" placeholder="Ropa abrigada, protector solar..."><?= e($paq['recomendaciones']) ?></textarea>
        </div>
        <div class="campo col-2">
          <label>Requisitos</label>
          <textarea name="requisitos" rows="2" placeholder="Carnet de identidad, buen estado físico..."><?= e($paq['requisitos']) ?></textarea>
        </div>

        <div class="campo">
          <label>Estado</label>
          <select name="estado">
            <option value="activo"   <?= sel('activo',   $paq['estado']) ?>>Activo (visible)</option>
            <option value="agotado"  <?= sel('agotado',  $paq['estado']) ?>>Agotado</option>
            <option value="inactivo" <?= sel('inactivo', $paq['estado']) ?>>Inactivo (oculto)</option>
          </select>
        </div>
        <div class="campo campo-check">
          <label class="check-lbl">
            <input type="checkbox" name="destacado" <?= $paq['destacado'] ? 'checked' : '' ?>>
            <span>Destacar este paquete</span>
          </label>
        </div>

        <div class="form-acciones col-2">
          <button type="submit" class="btn-guardar"><?= $esNuevo ? 'Crear paquete' : 'Guardar cambios' ?></button>
        </div>
      </form>
    </div>

    <?php if ($esNuevo): ?>
      <p class="hint-nuevo">💡 Guarda el paquete para poder agregarle fechas, menús, inclusiones y fotos.</p>
    <?php else: ?>

    <div class="sub-grid">
      <!-- ============ SALIDAS ============ -->
      <div class="panel">
        <div class="panel-cab"><h3>Fechas de salida</h3><span class="panel-badge"><?= count($salidas) ?></span></div>

        <form method="post" class="fila-add">
          <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
          <input type="hidden" name="accion" value="salida_add">
          <input type="date" name="fecha_salida" required>
          <input type="time" name="hora_salida" value="06:30" title="Hora">
          <input type="number" name="cupo_maximo" value="20" min="1" title="Cupos" style="max-width:80px">
          <button class="btn-add">+ Agregar</button>
        </form>

        <div class="tabla-scroll">
          <table class="tabla">
            <thead><tr><th>Fecha</th><th>Hora</th><th>Cupos</th><th>Estado</th><th></th></tr></thead>
            <tbody>
              <?php if (!$salidas): ?><tr><td colspan="5" class="vacio">Sin fechas todavía.</td></tr><?php endif; ?>
              <?php foreach ($salidas as $s): ?>
                <tr>
                  <td><strong><?= e(fechaLarga($s['fecha_salida'])) ?></strong></td>
                  <td><?= e(hhmm($s['hora_salida'])) ?></td>
                  <td><?= (int)$s['cupo_ocupado'] ?>/<?= (int)$s['cupo_maximo'] ?></td>
                  <td>
                    <form method="post" class="inline-form">
                      <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                      <input type="hidden" name="accion" value="salida_estado">
                      <input type="hidden" name="salida_id" value="<?= $s['id'] ?>">
                      <select name="estado" onchange="this.form.submit()" class="mini-select">
                        <?php foreach (['disponible','agotado','cancelado','finalizado'] as $e): ?>
                          <option value="<?= $e ?>" <?= sel($e, $s['estado']) ?>><?= ucfirst($e) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </form>
                  </td>
                  <td>
                    <form method="post" onsubmit="return confirm('¿Eliminar esta fecha?')">
                      <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                      <input type="hidden" name="accion" value="salida_del">
                      <input type="hidden" name="salida_id" value="<?= $s['id'] ?>">
                      <button class="btn-del" title="Eliminar">✕</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- ============ FOTOS (atajo) ============ -->
      <div class="panel panel-fotos-link">
        <div class="panel-cab"><h3>Fotos del tour</h3></div>
        <p class="texto-suave">Gestiona la galería de imágenes y la foto principal de este paquete.</p>
        <a href="galeria.php?paquete=<?= $id ?>" class="btn-mini">📸 Gestionar fotos →</a>
      </div>
    </div>

    <div class="sub-grid">
      <!-- ============ ALMUERZOS ============ -->
      <div class="panel">
        <div class="panel-cab"><h3>Opciones de almuerzo</h3><span class="panel-badge"><?= count($almuerzos) ?></span></div>
        <form method="post" class="fila-add">
          <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
          <input type="hidden" name="accion" value="menu_add">
          <input type="hidden" name="tipo" value="almuerzo">
          <input type="text" name="menu_nombre" required placeholder="Ej. Pollo a la plancha">
          <input type="text" name="menu_desc" placeholder="Descripción (opcional)">
          <button class="btn-add">+</button>
        </form>
        <ul class="lista-items">
          <?php if (!$almuerzos): ?><li class="vacio">Sin opciones de almuerzo.</li><?php endif; ?>
          <?php foreach ($almuerzos as $m): ?>
            <li>
              <div><strong><?= e($m['nombre']) ?></strong><?php if ($m['descripcion']): ?><small><?= e($m['descripcion']) ?></small><?php endif; ?></div>
              <form method="post" onsubmit="return confirm('¿Eliminar?')">
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                <input type="hidden" name="accion" value="menu_del">
                <input type="hidden" name="menu_id" value="<?= $m['id'] ?>">
                <button class="btn-del">✕</button>
              </form>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <!-- ============ REFRIGERIO ============ -->
      <div class="panel">
        <div class="panel-cab"><h3>Refrigerio</h3><span class="panel-badge"><?= count($refrigerios) ?></span></div>
        <form method="post" class="fila-add">
          <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
          <input type="hidden" name="accion" value="menu_add">
          <input type="hidden" name="tipo" value="refrigerio">
          <input type="text" name="menu_nombre" required placeholder="Ej. Sándwich + bebida">
          <input type="text" name="menu_desc" placeholder="Descripción (opcional)">
          <button class="btn-add">+</button>
        </form>
        <ul class="lista-items">
          <?php if (!$refrigerios): ?><li class="vacio">Sin refrigerio.</li><?php endif; ?>
          <?php foreach ($refrigerios as $m): ?>
            <li>
              <div><strong><?= e($m['nombre']) ?></strong><?php if ($m['descripcion']): ?><small><?= e($m['descripcion']) ?></small><?php endif; ?></div>
              <form method="post" onsubmit="return confirm('¿Eliminar?')">
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                <input type="hidden" name="accion" value="menu_del">
                <input type="hidden" name="menu_id" value="<?= $m['id'] ?>">
                <button class="btn-del">✕</button>
              </form>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>

    <div class="sub-grid">
      <!-- ============ INCLUYE ============ -->
      <div class="panel">
        <div class="panel-cab"><h3>Este tour incluye</h3><span class="panel-badge"><?= count($incSi) ?></span></div>
        <form method="post" class="fila-add">
          <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
          <input type="hidden" name="accion" value="inc_add">
          <input type="hidden" name="tipo" value="incluye">
          <input type="text" name="inc_item" required placeholder="Ej. Transporte ida y vuelta">
          <button class="btn-add">+</button>
        </form>
        <ul class="lista-items">
          <?php if (!$incSi): ?><li class="vacio">Sin elementos.</li><?php endif; ?>
          <?php foreach ($incSi as $it): ?>
            <li>
              <div><span class="inc-emoji"><?= iconoIncluye($it['item']) ?></span> <?= e($it['item']) ?></div>
              <form method="post">
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                <input type="hidden" name="accion" value="inc_del">
                <input type="hidden" name="inc_id" value="<?= $it['id'] ?>">
                <button class="btn-del">✕</button>
              </form>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>

      <!-- ============ NO INCLUYE ============ -->
      <div class="panel">
        <div class="panel-cab"><h3>No incluye</h3><span class="panel-badge"><?= count($incNo) ?></span></div>
        <form method="post" class="fila-add">
          <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
          <input type="hidden" name="accion" value="inc_add">
          <input type="hidden" name="tipo" value="no_incluye">
          <input type="text" name="inc_item" required placeholder="Ej. Propinas">
          <button class="btn-add">+</button>
        </form>
        <ul class="lista-items">
          <?php if (!$incNo): ?><li class="vacio">Sin elementos.</li><?php endif; ?>
          <?php foreach ($incNo as $it): ?>
            <li>
              <div><?= e($it['item']) ?></div>
              <form method="post">
                <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                <input type="hidden" name="accion" value="inc_del">
                <input type="hidden" name="inc_id" value="<?= $it['id'] ?>">
                <button class="btn-del">✕</button>
              </form>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>

    <?php endif; ?>
  </main>
</div>
<script src="../assets/js/admin.js"></script>
</body>
</html>
