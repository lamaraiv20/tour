<?php
/** Sidebar del panel admin. Define $activo antes de incluir. */
$activo = $activo ?? '';
$cfgSb = configSitio();
?>
<aside class="sidebar" id="sidebar">
  <a href="../index.php" class="sidebar-logo"><img src="../logo.png" alt="logo" class="logo-img"> <span class="logo-txt"><?= e($cfgSb['nombre_empresa'] ?? 'BoliviaXplore') ?></span></a>
  <nav class="sidebar-nav">
    <span class="nav-label">Principal</span>
    <a href="dashboard.php" class="<?= $activo==='dashboard'?'activo':'' ?>"><span>📊</span> <span class="logo-txt">Dashboard</span></a>
    <a href="reservas.php" class="<?= $activo==='reservas'?'activo':'' ?>"><span>📋</span> <span class="logo-txt">Reservas</span></a>
    <a href="paquetes.php" class="<?= $activo==='paquetes'?'activo':'' ?>"><span>🧭</span> <span class="logo-txt">Paquetes</span></a>
    <a href="#"><span>📍</span> <span class="logo-txt">Destinos</span></a>
    <span class="nav-label">Gestión</span>
    <a href="#"><span>👥</span> <span class="logo-txt">Clientes</span></a>
    <a href="#"><span>💰</span> <span class="logo-txt">Pagos</span></a>
    <a href="#"><span>⚙️</span> <span class="logo-txt">Configuración</span></a>
  </nav>
  <a href="logout.php" class="sidebar-salir"><span>🚪</span> <span class="logo-txt">Cerrar sesión</span></a>
</aside>
