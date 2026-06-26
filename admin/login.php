<?php
require_once __DIR__ . '/../includes/functions.php';
iniciarSesion();

if (adminLogueado()) {
    redirigir('dashboard.php');
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValido($_POST['csrf'] ?? null)) {
        $error = 'Sesión expirada. Recarga la página.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $pass  = $_POST['password'] ?? '';

        $stmt = db()->prepare(
            "SELECT * FROM administradores WHERE (email = ? OR usuario = ?) AND activo = 1 LIMIT 1"
        );
        $stmt->execute([$email, $email]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($pass, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id']     = (int)$admin['id'];
            $_SESSION['admin_nombre'] = $admin['nombre_completo'];
            $_SESSION['admin_rol']    = $admin['rol'];
            db()->prepare("UPDATE administradores SET ultimo_acceso = NOW() WHERE id = ?")
                ->execute([$admin['id']]);
            redirigir('dashboard.php');
        } else {
            $error = 'Correo o contraseña incorrectos.';
        }
    }
}
$cfg = configSitio();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Acceso Administrador · <?= e($cfg['nombre_empresa'] ?? 'Bolivia Tours') ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="login-body">
  <div class="login-split">
    <!-- Panel ilustrativo -->
    <div class="login-aside">
      <div class="login-aside-cont">
        <a href="../index.php" class="login-logo"><img src="../logo.png" alt="logo" class="logo-img"> <?= e($cfg['nombre_empresa'] ?? 'Bolivia Tours') ?></a>
        <h2>Panel de administración</h2>
        <p>Gestiona reservas, paquetes y clientes desde un solo lugar. Bienvenido de vuelta.</p>
        <ul class="login-features">
          <li>📊 Visualiza tus reservas en tiempo real</li>
          <li>🧭 Administra paquetes y destinos</li>
          <li>💰 Controla pagos e ingresos</li>
        </ul>
      </div>
    </div>

    <!-- Formulario -->
    <div class="login-form-wrap">
      <div class="login-card">
        <h1>Iniciar sesión</h1>
        <p class="login-sub">Ingresa tus credenciales para continuar</p>

        <?php if ($error): ?>
          <div class="alerta alerta-error">⚠️ <?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" autocomplete="off">
          <input type="hidden" name="csrf" value="<?= e(csrfToken()) ?>">
          <div class="campo-form">
            <label>Correo o usuario</label>
            <div class="input-ico">
              <span>✉️</span>
              <input type="text" name="email" required autofocus placeholder="admin@tuempresa.com">
            </div>
          </div>
          <div class="campo-form">
            <label>Contraseña</label>
            <div class="input-ico">
              <span>🔒</span>
              <input type="password" name="password" id="pass" required placeholder="••••••••">
              <button type="button" class="ver-pass" onclick="const p=document.getElementById('pass');p.type=p.type==='password'?'text':'password';this.textContent=p.type==='password'?'👁️':'🙈'">👁️</button>
            </div>
          </div>
          <button type="submit" class="btn-login">Entrar al panel →</button>
        </form>

        <a href="../index.php" class="volver-inicio">← Volver al sitio</a>
      </div>
    </div>
  </div>
</body>
</html>
