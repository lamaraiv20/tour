<?php
require_once __DIR__ . '/../includes/functions.php';
iniciarSesion();
requiereAdmin();
$cfg = configSitio();

$paqueteId = (int)($_GET['paquete'] ?? 0);
$stmt = db()->prepare("SELECT * FROM paquetes WHERE id=?");
$stmt->execute([$paqueteId]);
$paq = $stmt->fetch();
if (!$paq) { redirigir('paquetes.php'); }

$DIR_SUBIDA = __DIR__ . '/../assets/img/galeria/';
$RUTA_WEB   = 'assets/img/galeria/';
$mensaje = null; $error = null;

/* ---------- Acciones POST ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValido($_POST['csrf'] ?? null)) {
        $error = 'Sesión expirada. Recarga la página.';
    } else {
        $accion = $_POST['accion'] ?? '';

        if ($accion === 'subir' && !empty($_FILES['fotos']['name'][0])) {
            if (!is_dir($DIR_SUBIDA)) { @mkdir($DIR_SUBIDA, 0775, true); }
            $permitidos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $subidas = 0; $fallos = 0;
            $total = count($_FILES['fotos']['name']);
            for ($i = 0; $i < $total; $i++) {
                if ($_FILES['fotos']['error'][$i] !== UPLOAD_ERR_OK) { $fallos++; continue; }
                if ($_FILES['fotos']['size'][$i] > 5 * 1024 * 1024) { $fallos++; continue; } // 5MB
                $tmp = $_FILES['fotos']['tmp_name'][$i];
                $tipo = mime_content_type($tmp);
                if (!isset($permitidos[$tipo])) { $fallos++; continue; }
                $nombre = 'p' . $paqueteId . '_' . bin2hex(random_bytes(5)) . '.' . $permitidos[$tipo];
                if (move_uploaded_file($tmp, $DIR_SUBIDA . $nombre)) {
                    db()->prepare("INSERT INTO paquete_galeria (paquete_id, url_imagen, texto_alt, orden) VALUES (?,?,?,?)")
                        ->execute([$paqueteId, $RUTA_WEB . $nombre, $paq['nombre'], 99]);
                    $subidas++;
                } else { $fallos++; }
            }
            $mensaje = "Se subieron $subidas foto(s)." . ($fallos ? " $fallos no válidas (usa JPG/PNG/WEBP, máx 5MB)." : '');
        }

        elseif ($accion === 'url' && !empty($_POST['url_foto'])) {
            $url = trim($_POST['url_foto']);
            if (filter_var($url, FILTER_VALIDATE_URL)) {
                db()->prepare("INSERT INTO paquete_galeria (paquete_id, url_imagen, texto_alt, orden) VALUES (?,?,?,?)")
                    ->execute([$paqueteId, $url, $paq['nombre'], 99]);
                $mensaje = 'Foto agregada por enlace.';
            } else { $error = 'El enlace no es válido.'; }
        }

        elseif ($accion === 'eliminar') {
            $fotoId = (int)($_POST['foto_id'] ?? 0);
            $st = db()->prepare("SELECT url_imagen FROM paquete_galeria WHERE id=? AND paquete_id=?");
            $st->execute([$fotoId, $paqueteId]);
            $url = $st->fetchColumn();
            if ($url) {
                if (!str_starts_with($url, 'http')) { @unlink(__DIR__ . '/../' . $url); }
                db()->prepare("DELETE FROM paquete_galeria WHERE id=?")->execute([$fotoId]);
                $mensaje = 'Foto eliminada.';
            }
        }

        elseif ($accion === 'principal') {
            $url = trim($_POST['url_principal'] ?? '');
            if ($url) {
                db()->prepare("UPDATE paquetes SET imagen_principal=? WHERE id=?")->execute([$url, $paqueteId]);
                $mensaje = 'Imagen principal actualizada.';
            }
        }
    }
}

/* Recargar galería */
$fotos = db()->prepare("SELECT * FROM paquete_galeria WHERE paquete_id=? ORDER BY orden, id");
$fotos->execute([$paqueteId]);
$fotos = $fotos->fetchAll();

function rutaWeb(string $url): string { return str_starts_with($url, 'http') ? $url : '../' . $url; }
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Fotos · <?= e($paq['nombre']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<div class="admin-layout">
  <?php $activo = 'paquetes'; include __DIR__ . '/_sidebar.php'; ?>
  <main class="contenido">
    <header class="topbar">
      <div class="topbar-izq">
        <button class="menu-btn" id="menuBtn">☰</button>
        <div>
          <h1>Fotos del tour</h1>
          <p><a href="paquetes.php" style="color:var(--azul)">← Paquetes</a> · <?= e($paq['nombre']) ?></p>
        </div>
      </div>
    </header>

    <?php if ($mensaje): ?><div class="alerta alerta-exito">✅ <?= e($mensaje) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alerta alerta-error">⚠️ <?= e($error) ?></div><?php endif; ?>

    <div class="gal-admin-grid">
      <!-- Subir / agregar -->
      <div class="panel">
        <h3 style="margin-bottom:1rem">Agregar fotos</h3>

        <form method="post" enctype="multipart/form-data" class="form-subir">
          <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
          <input type="hidden" name="accion" value="subir">
          <label class="dropzone" id="dropzone">
            <input type="file" name="fotos[]" accept="image/jpeg,image/png,image/webp" multiple id="inputFotos" hidden>
            <span class="dz-ico">📤</span>
            <strong>Subir desde tu dispositivo</strong>
            <small>JPG, PNG o WEBP · máx 5MB c/u · puedes elegir varias</small>
            <span id="dzInfo" class="dz-info"></span>
          </label>
          <button type="submit" class="btn-login" style="margin-top:.8rem">Subir fotos</button>
        </form>

        <div class="separador"><span>o</span></div>

        <form method="post">
          <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
          <input type="hidden" name="accion" value="url">
          <label style="font-weight:700;font-size:.85rem;display:block;margin-bottom:.4rem">Agregar por enlace (URL)</label>
          <input type="url" name="url_foto" placeholder="https://..." style="width:100%;padding:.8rem;border:1.5px solid var(--borde);border-radius:11px;font-family:inherit">
          <button type="submit" class="btn-ghost" style="margin-top:.7rem;width:100%">Agregar enlace</button>
        </form>
      </div>

      <!-- Galería actual -->
      <div class="panel">
        <h3 style="margin-bottom:1rem">Fotos actuales (<?= count($fotos) ?>)</h3>
        <?php if (!$fotos): ?>
          <p style="color:var(--gris)">Aún no hay fotos. Sube la primera 👈</p>
        <?php else: ?>
          <div class="gal-admin-fotos">
            <?php foreach ($fotos as $f):
                $esPrincipal = ($paq['imagen_principal'] === $f['url_imagen']); ?>
              <div class="gal-foto <?= $esPrincipal ? 'es-principal' : '' ?>">
                <img src="<?= e(rutaWeb($f['url_imagen'])) ?>" alt="<?= e($f['texto_alt']) ?>">
                <?php if ($esPrincipal): ?><span class="badge-principal">★ Principal</span><?php endif; ?>
                <div class="gal-foto-acc">
                  <?php if (!$esPrincipal): ?>
                    <form method="post">
                      <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                      <input type="hidden" name="accion" value="principal">
                      <input type="hidden" name="url_principal" value="<?= e($f['url_imagen']) ?>">
                      <button class="gf-btn" title="Marcar como principal">★</button>
                    </form>
                  <?php endif; ?>
                  <form method="post" onsubmit="return confirm('¿Eliminar esta foto?')">
                    <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
                    <input type="hidden" name="accion" value="eliminar">
                    <input type="hidden" name="foto_id" value="<?= (int)$f['id'] ?>">
                    <button class="gf-btn gf-del" title="Eliminar">🗑</button>
                  </form>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>
<script src="../assets/js/admin.js"></script>
<script>
  const inp = document.getElementById('inputFotos');
  inp?.addEventListener('change', () => {
    document.getElementById('dzInfo').textContent = inp.files.length ? inp.files.length + ' foto(s) seleccionada(s)' : '';
    document.getElementById('dropzone').classList.toggle('lleno', inp.files.length > 0);
  });
</script>
</body>
</html>
