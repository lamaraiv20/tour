<?php
require_once __DIR__ . '/includes/functions.php';
iniciarSesion();

$cfg = configSitio();

/* Categorías activas */
$categorias = db()->query(
    "SELECT * FROM categorias WHERE activo = 1 ORDER BY orden, nombre"
)->fetchAll();

/* Paquetes activos (destacados primero) con destino y categoría */
$paquetes = db()->query(
    "SELECT p.*, d.nombre AS destino, d.departamento_region AS region, c.nombre AS categoria
     FROM paquetes p
     LEFT JOIN destinos d ON d.id = p.destino_id
     LEFT JOIN categorias c ON c.id = p.categoria_id
     WHERE p.estado <> 'inactivo'
     ORDER BY p.destacado DESC, p.created_at DESC
     LIMIT 24"
)->fetchAll();

/* Departamentos: solo La Paz disponible por ahora */
$departamentos = [
    ['nombre' => 'La Paz',     'disponible' => true],
    ['nombre' => 'Cochabamba', 'disponible' => false],
    ['nombre' => 'Tarija',     'disponible' => false],
    ['nombre' => 'Santa Cruz', 'disponible' => false],
];
$deptoInicial = 'La Paz';

/* Vitrina de departamentos con fotos (directas de internet) */
$deptosVitrina = [
    ['nombre' => 'La Paz',     'desc' => 'La sede de gobierno más alta del mundo', 'disponible' => true,  'img' => 'https://magritouroperator.com/wp-content/uploads/2023/09/senda-verde-los-yungas-magri-1.jpg'],
    ['nombre' => 'Cochabamba', 'desc' => 'La ciudad de la eterna primavera',        'disponible' => false, 'img' => 'https://pxcdn.reduno.com.bo/reduno/092025/1757713627729.jpg'],
    ['nombre' => 'Tarija',     'desc' => 'Valles, viñedos y vino boliviano',         'disponible' => false, 'img' => 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT9i7tz-tP7-Fn68J69A56gPegXoyIZkINn34IMa9cT61OLQiDINveKpeU&s=10'],
    ['nombre' => 'Santa Cruz', 'desc' => 'Trópico, naturaleza y vida vibrante',      'disponible' => false, 'img' => 'https://wp-content.miviaje.com/2019/07/santa-cruz-sierra-bolivia-768x576.jpg'],
];

/* Destinos activos */
$destinos = db()->query(
    "SELECT d.*, COUNT(p.id) AS total_paquetes
     FROM destinos d
     LEFT JOIN paquetes p ON p.destino_id = d.id AND p.estado <> 'inactivo'
     WHERE d.activo = 1
     GROUP BY d.id
     ORDER BY d.nombre"
)->fetchAll();

/* Iconos de respaldo por categoría */
$iconosCat = ['aventura' => '🧗', 'cultural' => '🏛️', 'naturaleza' => '🌿', 'gastronomia' => '🍲', 'playa' => '🏖️'];
/* Imágenes de respaldo por destino conocido */
$imgDestino = [
    'Salar de Uyuni' => 'https://images.unsplash.com/photo-1601063476271-a159c71ab0b3?q=80&w=1000&auto=format&fit=crop',
    'La Paz'         => 'https://images.unsplash.com/photo-1531968455001-5c5272a41129?q=80&w=1000&auto=format&fit=crop',
];
$imgPaqDefault = 'https://images.unsplash.com/photo-1526392060635-9d6019884377?q=80&w=1000&auto=format&fit=crop';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($cfg['nombre_empresa'] ?? 'Bolivia Tours') ?> · Descubre Bolivia</title>
<meta name="description" content="Tours y paquetes turísticos inolvidables por Bolivia. Reserva fácil, sin complicaciones.">
<link rel="icon" type="image/png" href="logo.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css?v=<?= @filemtime(__DIR__ . '/assets/css/style.css') ?>">
</head>
<body>

<!-- NAV -->
<nav class="nav" id="nav">
  <div class="contenedor">
    <a href="#inicio" class="logo"><img src="logo.png" alt="<?= e($cfg['nombre_empresa'] ?? 'BoliviaXplore') ?>" class="logo-img"> <?= e($cfg['nombre_empresa'] ?? 'Bolivia Tours') ?></a>
    <ul class="nav-links" id="navLinks">
      <li><a href="#inicio" onclick="cerrarMenu()"><svg class="nav-ico" viewBox="0 0 24 24"><path d="M3 11.5 12 4l9 7.5"/><path d="M5 10v9h14v-9"/></svg>Inicio</a></li>
      <li><a href="#paquetes" onclick="cerrarMenu()"><svg class="nav-ico" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5z"/></svg>Paquetes</a></li>
      <li><a href="#destinos" onclick="cerrarMenu()"><svg class="nav-ico" viewBox="0 0 24 24"><path d="M12 21s-7-6.2-7-11a7 7 0 0 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>Destinos</a></li>
      <li><a href="#categorias" onclick="cerrarMenu()"><svg class="nav-ico" viewBox="0 0 24 24"><path d="m12 3 2.2 5.6L20 11l-5.8 2.4L12 19l-2.2-5.6L4 11l5.8-2.4z"/></svg>Experiencias</a></li>
      <li><a href="admin/login.php" onclick="cerrarMenu()"><svg class="nav-ico" viewBox="0 0 24 24"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>Administrador</a></li>
    </ul>
    <button class="nav-toggle" id="navToggle">
      <svg class="nav-burger" viewBox="0 0 24 24"><path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/></svg>
    </button>
  </div>
</nav>

<!-- HERO -->
<header class="hero" id="inicio">
  <video class="hero-video" autoplay muted loop playsinline preload="auto">
    <source src="videohero.mp4" type="video/mp4">
  </video>
  <div class="hero-overlay"></div>
  <div class="contenedor">
    <div class="hero-contenido">
      <span class="pildora">✨ Experiencias auténticas en el corazón de los Andes</span>
      <h1>Vive la magia de <span>Bolivia</span> como nunca antes</h1>
      <span class="hero-linea"></span>
      <p>Del infinito Salar de Uyuni a las cumbres de La Paz. Descubre paquetes diseñados para que solo te preocupes por disfrutar.</p>
      <div class="hero-acciones">
        <a href="#paquetes" class="btn btn-primario">Ver paquetes 🧭</a>
        <a href="<?= e(whatsappLink()) ?>" target="_blank" class="btn btn-claro">Hablar por WhatsApp</a>
      </div>
      <div class="hero-stats">
        <div class="stat"><strong><?= count($destinos) ?>+</strong><span>Destinos únicos</span></div>
        <div class="stat"><strong><?= count($paquetes) ?>+</strong><span>Paquetes disponibles</span></div>
        <div class="stat"><strong>100%</strong><span>Reserva sin tarjeta</span></div>
      </div>
    </div>
  </div>
</header>

<!-- CATEGORÍAS -->
<section class="seccion" id="categorias">
  <div class="contenedor">
    <div class="seccion-titulo reveal">
      <span class="eyebrow">Elige tu estilo</span>
      <h2>Experiencias para cada viajero</h2>
      <p>Aventura, cultura o naturaleza pura. Tenemos el tour perfecto para ti.</p>
    </div>
    <div class="categorias">
      <?php foreach ($categorias as $c):
          $ico = $c['icono'] ?: ($iconosCat[$c['slug']] ?? '🌎'); ?>
        <div class="cat-card reveal">
          <div class="ico"><?= e($ico) ?></div>
          <h3><?= e($c['nombre']) ?></h3>
          <p><?= e($c['descripcion'] ?: 'Descubre tours de ' . strtolower($c['nombre'])) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- PAQUETES -->
<section class="seccion" id="paquetes" style="background:var(--gris-claro)">
  <div class="contenedor">
    <div class="seccion-titulo reveal">
      <span class="eyebrow">Elige por departamento</span>
      <h2>¿Desde qué departamento quieres explorar?</h2>
      <p>Selecciona tu departamento y descubre los tours disponibles. ¡Pronto sumaremos más regiones de Bolivia!</p>
    </div>

    <!-- Menú de departamentos -->
    <div class="departamentos reveal">
      <?php foreach ($departamentos as $dep): ?>
        <?php if ($dep['disponible']): ?>
          <button class="depto-chip<?= $dep['nombre'] === $deptoInicial ? ' activo' : '' ?>" data-depto="<?= e($dep['nombre']) ?>">
            📍 <?= e($dep['nombre']) ?>
          </button>
        <?php else: ?>
          <button class="depto-chip bloqueado" disabled title="Próximamente disponible">
            <?= e($dep['nombre']) ?> <span class="proximo">Próximamente</span>
          </button>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>

    <p id="paqVacio" class="paq-vacio" style="display:none">Aún no hay tours publicados para este departamento. ¡Vuelve pronto! 🙌</p>

    <div class="paquetes">
      <?php if (!$paquetes): ?>
        <p style="grid-column:1/-1;text-align:center;color:var(--gris)">Pronto publicaremos nuevos paquetes. ¡Vuelve pronto!</p>
      <?php endif; ?>
      <?php foreach ($paquetes as $p):
          $img = $p['imagen_principal'] ?: ($imgDestino[$p['destino']] ?? $imgPaqDefault);
          $cal = (float)$p['calificacion_promedio'];
          $estrellas = $cal > 0 ? round($cal) : 5; ?>
        <article class="paquete-card reveal" data-destino="<?= (int)$p['destino_id'] ?>" data-categoria="<?= (int)$p['categoria_id'] ?>" data-departamento="<?= e($p['region'] ?? '') ?>">
          <a class="paquete-img" href="paquete.php?slug=<?= e($p['slug']) ?>">
            <img src="<?= e($img) ?>" alt="<?= e($p['nombre']) ?>" loading="lazy">
            <?php if ($p['destacado']): ?><span class="paquete-badge">⭐ Destacado</span><?php endif; ?>
            <?php if ($p['estado'] === 'agotado'): ?><span class="paquete-badge" style="background:var(--gris)">Agotado</span><?php endif; ?>
            <div class="paquete-fav">🤍</div>
          </a>
          <div class="paquete-cuerpo">
            <div class="paquete-meta">
              <span>📍 <?= e($p['destino'] ?: 'Bolivia') ?></span>
              <span>🗓️ <?= (int)$p['duracion_dias'] ?>d / <?= (int)$p['duracion_noches'] ?>n</span>
            </div>
            <div class="paquete-titulo-fila">
              <h3><a href="paquete.php?slug=<?= e($p['slug']) ?>" style="color:inherit"><?= e($p['nombre']) ?></a></h3>
              <?php if (!empty($p['categoria'])): ?>
                <span class="paquete-cat cat-<?= e(slugify($p['categoria'])) ?>"><?= e($p['categoria']) ?></span>
              <?php endif; ?>
            </div>
            <p class="paquete-desc"><?= e($p['descripcion_corta'] ?: 'Una experiencia inolvidable por ' . ($p['destino'] ?: 'Bolivia') . '.') ?></p>
            <div class="estrellas"><?= str_repeat('★', (int)$estrellas) . str_repeat('☆', 5 - (int)$estrellas) ?></div>
            <div class="paquete-pie">
              <div class="paquete-precio">
                <small>Desde</small>
                <strong><?= e(precio($p['precio_adulto'], $p['moneda'])) ?></strong>
              </div>
              <a class="btn btn-primario" href="paquete.php?slug=<?= e($p['slug']) ?>">Ver detalles →</a>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- DESTINOS -->
<section class="seccion" id="destinos">
  <div class="contenedor">
    <div class="seccion-titulo reveal">
      <span class="eyebrow">Explora el país</span>
      <h2>Destinos que enamoran</h2>
      <p>Cada rincón de Bolivia guarda una historia. Ven a descubrirla.</p>
    </div>
    <div class="deptos-grid">
      <?php foreach ($deptosVitrina as $d): ?>
        <div class="destino-card reveal <?= $d['disponible'] ? '' : 'destino-pronto' ?>">
          <img src="<?= e($d['img']) ?>" alt="<?= e($d['nombre']) ?>" loading="lazy">
          <?php if (!$d['disponible']): ?><span class="destino-tag">Próximamente</span><?php endif; ?>
          <div class="destino-info">
            <h3><?= e($d['nombre']) ?></h3>
            <span><?= e($d['desc']) ?></span>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- CTA -->
<section class="seccion">
  <div class="contenedor">
    <div class="cta-franja reveal">
      <h2>¿Listo para tu próxima aventura?</h2>
      <p>Escríbenos por WhatsApp y arma tu viaje a medida. Sin compromisos, sin tarjetas, solo aventura.</p>
      <a href="<?= e(whatsappLink()) ?>" target="_blank" class="btn btn-wsp">💬 Escribir por WhatsApp</a>
    </div>
  </div>
</section>

<!-- FOOTER -->
<footer class="footer">
  <div class="contenedor">
    <div class="footer-grid">
      <div>
        <a href="#" class="logo"><img src="logo.png" alt="<?= e($cfg['nombre_empresa'] ?? 'BoliviaXplore') ?>" class="logo-img"> <?= e($cfg['nombre_empresa'] ?? 'Bolivia Tours') ?></a>
        <p style="max-width:300px;font-size:.92rem">Hacemos que descubrir Bolivia sea simple, seguro e inolvidable. Tu próxima aventura empieza aquí.</p>
      </div>
      <div>
        <h4>Explorar</h4>
        <ul>
          <li><a href="#paquetes">Paquetes</a></li>
          <li><a href="#destinos">Destinos</a></li>
          <li><a href="#categorias">Experiencias</a></li>
        </ul>
      </div>
      <div>
        <h4>Contacto</h4>
        <ul>
          <li><a href="<?= e(whatsappLink()) ?>" target="_blank">📱 WhatsApp</a></li>
          <?php if (!empty($cfg['email_contacto'])): ?><li><a href="mailto:<?= e($cfg['email_contacto']) ?>">✉️ <?= e($cfg['email_contacto']) ?></a></li><?php endif; ?>
          <?php if (!empty($cfg['direccion'])): ?><li>📍 <?= e($cfg['direccion']) ?></li><?php endif; ?>
        </ul>
      </div>
      <div>
        <h4>Síguenos</h4>
        <div class="redes">
          <?php if (!empty($cfg['facebook_url'])): ?><a href="<?= e($cfg['facebook_url']) ?>" target="_blank">f</a><?php endif; ?>
          <?php if (!empty($cfg['instagram_url'])): ?><a href="<?= e($cfg['instagram_url']) ?>" target="_blank">📷</a><?php endif; ?>
          <a href="<?= e(whatsappLink()) ?>" target="_blank">💬</a>
        </div>
      </div>
    </div>
    <div class="footer-bottom">
      © <?= date('Y') ?> <?= e($cfg['nombre_empresa'] ?? 'Bolivia Tours') ?>. Todos los derechos reservados · Hecho con 🤍 en Bolivia
    </div>
  </div>
</footer>

<!-- WhatsApp flotante -->
<a href="<?= e(whatsappLink()) ?>" target="_blank" class="wsp-flotante" title="Escríbenos">💬</a>

<script src="assets/js/main.js?v=<?= @filemtime(__DIR__ . '/assets/js/main.js') ?>"></script>
</body>
</html>
