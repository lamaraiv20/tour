<?php
/**
 * Endpoint de reserva pública (AJAX).
 * El cliente solo entrega nombre + celular (+ detalles del tour).
 * Crea/actualiza el cliente y registra la reserva en estado 'pendiente'.
 */
require_once __DIR__ . '/includes/functions.php';
header('Content-Type: application/json; charset=utf-8');

function responder(bool $ok, string $mensaje, array $extra = []): void
{
    echo json_encode(array_merge(['ok' => $ok, 'mensaje' => $mensaje], $extra), JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(false, 'Método no permitido.');
}
if (!csrfValido($_POST['csrf'] ?? null)) {
    responder(false, 'Sesión expirada. Recarga la página e intenta otra vez.');
}

$paqueteId = (int)($_POST['paquete_id'] ?? 0);
$nombre    = trim($_POST['nombre'] ?? '');
$celular   = trim($_POST['celular'] ?? '');
$adultos   = max(1, (int)($_POST['adultos'] ?? 1));
$ninos     = max(0, (int)($_POST['ninos'] ?? 0));
$fecha     = trim($_POST['fecha'] ?? '');

if ($nombre === '' || mb_strlen($nombre) < 3) {
    responder(false, 'Ingresa tu nombre completo.');
}
if (!preg_match('/^[0-9+\s]{6,20}$/', $celular)) {
    responder(false, 'Ingresa un número de celular válido.');
}
$celularLimpio = preg_replace('/\s+/', '', $celular);
$fechaSql = ($fecha && strtotime($fecha)) ? date('Y-m-d', strtotime($fecha)) : null;

try {
    $pdo = db();

    /* Validar paquete activo y obtener precio */
    $stmt = $pdo->prepare("SELECT id, nombre, precio_adulto, precio_nino, moneda FROM paquetes WHERE id = ? AND estado <> 'inactivo'");
    $stmt->execute([$paqueteId]);
    $paquete = $stmt->fetch();
    if (!$paquete) {
        responder(false, 'El paquete seleccionado ya no está disponible.');
    }

    $pdo->beginTransaction();

    /* Cliente: buscar por celular (único) o crear */
    $stmt = $pdo->prepare("SELECT id FROM clientes WHERE numero_celular = ?");
    $stmt->execute([$celularLimpio]);
    $clienteId = $stmt->fetchColumn();

    if ($clienteId) {
        $pdo->prepare("UPDATE clientes SET nombre_completo = ? WHERE id = ?")
            ->execute([$nombre, $clienteId]);
    } else {
        $pdo->prepare("INSERT INTO clientes (nombre_completo, numero_celular) VALUES (?, ?)")
            ->execute([$nombre, $celularLimpio]);
        $clienteId = (int)$pdo->lastInsertId();
    }

    /* Calcular monto */
    $precioNino = $paquete['precio_nino'] !== null ? (float)$paquete['precio_nino'] : 0.0;
    $montoTotal = $adultos * (float)$paquete['precio_adulto'] + $ninos * $precioNino;

    /* Mensaje de WhatsApp */
    $personasTxt = $adultos . ' adulto(s)' . ($ninos > 0 ? ", $ninos niño(s)" : '');
    $wsp = whatsappLink($paquete['nombre'], $fechaSql ?: 'por definir', $personasTxt, $nombre);

    /* Crear reserva */
    $codigo = generarCodigoReserva();
    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $stmt = $pdo->prepare(
        "INSERT INTO reservas
            (codigo_reserva, cliente_id, paquete_id, fecha_tour_deseada,
             cantidad_adultos, cantidad_ninos, monto_total, estado, mensaje_whatsapp, ip_origen)
         VALUES (?, ?, ?, ?, ?, ?, ?, 'pendiente', ?, ?)"
    );
    $stmt->execute([$codigo, $clienteId, $paqueteId, $fechaSql, $adultos, $ninos, $montoTotal, $wsp, $ip]);

    $pdo->commit();

    responder(true,
        "¡Reserva recibida! Tu código es $codigo. Te contactaremos muy pronto por WhatsApp.",
        ['codigo' => $codigo, 'whatsapp' => $wsp]
    );

} catch (Throwable $ex) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    responder(false, 'Ocurrió un error al registrar tu reserva. Intenta nuevamente.');
}
