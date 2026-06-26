<?php
/**
 * Funciones auxiliares del sistema de Tours
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

/** Escapa salida HTML */
function e(?string $valor): string
{
    return htmlspecialchars($valor ?? '', ENT_QUOTES, 'UTF-8');
}

/** Formatea precio en Bolivianos */
function precio($monto, string $moneda = 'BOB'): string
{
    return $moneda . ' ' . number_format((float)$monto, 0, ',', '.');
}

/** Redirige a una URL y termina */
function redirigir(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Obtiene la configuración del sitio (fila única id=1) */
function configSitio(): array
{
    static $config = null;
    if ($config === null) {
        $stmt = db()->query('SELECT * FROM configuracion_sitio WHERE id = 1');
        $config = $stmt->fetch() ?: [];
    }
    return $config;
}

/** Construye el enlace de WhatsApp con la plantilla configurada */
function whatsappLink(string $paquete = '', string $fecha = '', string $personas = '', string $nombre = ''): string
{
    $cfg = configSitio();
    $numero = preg_replace('/\D/', '', $cfg['whatsapp_numero'] ?? '');
    $plantilla = $cfg['mensaje_whatsapp_plantilla'] ?? 'Hola, me interesa el paquete: {paquete}.';
    $mensaje = strtr($plantilla, [
        '{paquete}'  => $paquete,
        '{fecha}'    => $fecha,
        '{personas}' => $personas,
        '{nombre}'   => $nombre,
    ]);
    return 'https://wa.me/' . $numero . '?text=' . rawurlencode($mensaje);
}

/** Inicia sesión de forma segura una sola vez */
function iniciarSesion(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/** Token CSRF */
function csrfToken(): string
{
    iniciarSesion();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfValido(?string $token): bool
{
    iniciarSesion();
    return !empty($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

/** Devuelve true si hay un administrador autenticado */
function adminLogueado(): bool
{
    iniciarSesion();
    return !empty($_SESSION['admin_id']);
}

/** Protege páginas de administración */
function requiereAdmin(): void
{
    if (!adminLogueado()) {
        redirigir('login.php');
    }
}

/** Etiqueta y color para el estado de una reserva */
function estadoReserva(string $estado): array
{
    $mapa = [
        'pendiente'   => ['Pendiente',   'amarillo'],
        'contactado'  => ['Contactado',  'azul'],
        'confirmado'  => ['Aprobada',    'verde'],
        'pagado'      => ['Pagado total','azul'],
        'completado'  => ['Completado',  'gris'],
        'cancelado'   => ['Cancelado',   'rojo'],
    ];
    return $mapa[$estado] ?? [ucfirst($estado), 'gris'];
}

/** Convierte un texto a slug url-amigable (sin tildes ni símbolos) */
function slugify(string $texto): string
{
    $texto = trim($texto);
    $orig = ['á','à','ä','â','é','è','ë','ê','í','ì','ï','î','ó','ò','ö','ô','ú','ù','ü','û','ñ','ç','Á','À','É','Í','Ó','Ú','Ñ'];
    $dest = ['a','a','a','a','e','e','e','e','i','i','i','i','o','o','o','o','u','u','u','u','n','c','a','a','e','i','o','u','n'];
    $texto = str_replace($orig, $dest, $texto);
    $texto = mb_strtolower($texto);
    $texto = preg_replace('/[^a-z0-9]+/', '-', $texto);
    return trim($texto, '-') ?: 'paquete';
}

/** Genera un código de reserva único tipo TR-XXXXXX */
function generarCodigoReserva(): string
{
    return 'TR-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
}

/** Formatea una hora HH:MM:SS a HH:MM */
function hhmm(?string $hora): string
{
    return $hora ? substr($hora, 0, 5) : '--:--';
}

/** Devuelve un ícono (emoji) según el texto de un item incluido */
function iconoIncluye(string $texto): string
{
    $t = mb_strtolower($texto);
    $mapa = [
        'transporte' => '🚐', 'movilidad' => '🚐', 'bus' => '🚐', 'traslado' => '🚐',
        'guía' => '🧑‍🏫', 'guia' => '🧑‍🏫',
        'almuerzo' => '🍽️', 'comida' => '🍽️', 'cena' => '🍽️',
        'desayuno' => '☕',
        'refrigerio' => '🥪', 'snack' => '🥪', 'sándwich' => '🥪', 'sandwich' => '🥪', 'coca' => '🥤', 'cola' => '🥤',
        'entrada' => '🎟️', 'ticket' => '🎟️', 'ingreso' => '🎟️',
        'botiquín' => '⛑️', 'botiquin' => '⛑️', 'seguridad' => '⛑️', 'primeros' => '⛑️',
        'oxígeno' => '🫁', 'oxigeno' => '🫁',
        'agua' => '💧', 'hidrata' => '💧',
        'hotel' => '🏨', 'alojamiento' => '🏨', 'hospedaje' => '🏨',
        'foto' => '📷', 'equipo' => '🎒',
        'seguro' => '🛡️',
    ];
    foreach ($mapa as $clave => $icono) {
        if (str_contains($t, $clave)) return $icono;
    }
    return '✅';
}

/** Formatea una fecha YYYY-MM-DD a algo legible en español */
function fechaLarga(string $fecha): string
{
    $meses = [1=>'ene',2=>'feb',3=>'mar',4=>'abr',5=>'may',6=>'jun',7=>'jul',8=>'ago',9=>'sep',10=>'oct',11=>'nov',12=>'dic'];
    $t = strtotime($fecha);
    $dias = ['Sun'=>'Dom','Mon'=>'Lun','Tue'=>'Mar','Wed'=>'Mié','Thu'=>'Jue','Fri'=>'Vie','Sat'=>'Sáb'];
    return $dias[date('D', $t)] . ' ' . date('d', $t) . ' ' . $meses[(int)date('n', $t)] . ' ' . date('Y', $t);
}
