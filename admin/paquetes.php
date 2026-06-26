<?php
require_once __DIR__ . '/../includes/functions.php';
iniciarSesion();
requiereAdmin();
$cfg = configSitio();

$paquetes = db()->query(
    "SELECT p.*, d.nombre AS destino, d.departamento_region AS region,
            (SELECT COUNT(*) FROM paquete_galeria g WHERE g.paquete_id = p.id) AS num_fotos
     FROM paquetes p
     LEFT JOIN destinos d ON d.id = p.destino_id
     ORDER BY p.created_at DESC"
)->fetchAll();

$imgDestino = [
    'Salar de Uyuni' => 'https://images.unsplash.com/photo-1601063476271-a159c71ab0b3?q=80&w=600&auto=format&fit=crop',
    'La Paz'         => 'https://images.unsplash.com/photo-1531968455001-5c5272a41129?q=80&w=600&auto=format&fit=crop',
];
$imgDef = 'https://images.unsplash.com/photo-1526392060635-9d6019884377?q=80&w=600&auto=format&fit=crop';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Paquetes · <?= e($cfg['nombre_empresa'] ?? 'BoliviaXplore') ?></title>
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
        <div><h1>Paquetes</h1><p>Administra tus tours y sus fotos</p></div>
      </div>
      <div class="topbar-der">
        <a href="paquete_form.php" class="btn-nuevo">+ Nuevo paquete</a>
        <a href="../index.php" target="_blank" class="btn-ghost">🌐 Ver sitio</a>
      </div>
    </header>

    <div class="cards-paquetes">
      <?php foreach ($paquetes as $p):
          $img = $p['imagen_principal'] ?: ($imgDestino[$p['destino']] ?? $imgDef);
          $imgSrc = (str_starts_with($img, 'http')) ? $img : '../' . $img; ?>
        <div class="card-paq">
          <div class="card-paq-img" style="background-image:url('<?= e($imgSrc) ?>')">
            <span class="card-paq-fotos">📷 <?= (int)$p['num_fotos'] ?></span>
            <?php if ($p['estado'] === 'inactivo'): ?><span class="card-paq-oculto">Oculto</span><?php endif; ?>
          </div>
          <div class="card-paq-body">
            <h3><?= e($p['nombre']) ?></h3>
            <p>📍 <?= e($p['destino'] ?: 'Bolivia') ?> · <?= e(precio($p['precio_adulto'], $p['moneda'])) ?></p>
            <div class="card-paq-acciones">
              <a href="paquete_form.php?id=<?= (int)$p['id'] ?>" class="btn-mini btn-editar">✏ Editar</a>
              <a href="galeria.php?paquete=<?= (int)$p['id'] ?>" class="btn-mini">📸 Fotos</a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
      <?php if (!$paquetes): ?><p style="color:var(--gris)">No hay paquetes todavía. <a href="paquete_form.php" style="color:var(--azul);font-weight:700">Crea el primero →</a></p><?php endif; ?>
    </div>
  </main>
</div>
<script src="../assets/js/admin.js"></script>
</body>
</html>
