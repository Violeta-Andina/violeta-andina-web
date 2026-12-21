<?php
/*
 * Violeta Andina — recibe el formulario de contacto y lo envía por email.
 * Los datos de envío se configuran en config.php.
 */
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception as MailException;

$quiereJson = stripos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;

function responder(bool $ok, string $mensaje, int $codigo, bool $json): void
{
    http_response_code($codigo);
    if ($json) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'message' => $mensaje], JSON_UNESCAPED_UNICODE);
    } else {
        // Respaldo si el navegador no tiene JavaScript
        header('Content-Type: text/html; charset=utf-8');
        $texto = htmlspecialchars($mensaje, ENT_QUOTES, 'UTF-8');
        echo "<!doctype html><html lang=\"es\"><meta charset=\"utf-8\"><meta name=\"viewport\" content=\"width=device-width,initial-scale=1\">"
           . "<title>Violeta Andina</title><body style=\"font-family:sans-serif;max-width:560px;margin:80px auto;padding:0 24px;color:#00172e\">"
           . "<p>{$texto}</p><p><a href=\"index.html\" style=\"color:#2a3c90\">Volver al sitio</a></p></body></html>";
    }
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    responder(false, 'Método no permitido.', 405, $quiereJson);
}

// Valores por defecto: sin config.php, el formulario igual funciona con mail() de PHP.
$config = [
    'destinatario'     => 'agencia.violetandina@gmail.com',
    'smtp_usuario'     => '',
    'smtp_clave'       => '',
    'smtp_host'        => 'smtp.hostinger.com',
    'smtp_puerto'      => 465,
    'remitente_nombre' => 'Web Violeta Andina',
    'remitente_mail'   => '',
];
// config.php puede estar junto a este archivo o una carpeta más arriba
// (fuera de la carpeta pública, así los despliegues desde GitHub no lo tocan).
foreach ([__DIR__ . '/config.php', dirname(__DIR__) . '/config-violeta-andina.php'] as $archivo) {
    if (is_file($archivo)) {
        $config = array_merge($config, (array) require $archivo);
        break;
    }
}

// ---- Antispam ----
// 1) Campo trampa: las personas no lo ven; si viene con algo, es un bot.
if (!empty($_POST['web'])) {
    responder(true, 'Gracias.', 200, $quiereJson); // se responde "ok" para no dar pistas
}
// 2) Envíos demasiado rápidos (menos de 3 segundos desde que cargó la página)
$t = (int) ($_POST['t'] ?? 0);
if ($t > 0 && (microtime(true) * 1000 - $t) < 3000) {
    responder(true, 'Gracias.', 200, $quiereJson);
}
// 3) Límite por IP: máximo 5 envíos cada 10 minutos
$ip = $_SERVER['REMOTE_ADDR'] ?? 'desconocida';
$registro = sys_get_temp_dir() . '/va_form_' . hash('sha256', $ip);
$ahora = time();
$intentos = [];
if (is_file($registro)) {
    $intentos = array_filter(
        array_map('intval', explode(',', (string) file_get_contents($registro))),
        fn ($x) => $x > $ahora - 600
    );
}
if (count($intentos) >= 5) {
    responder(false, 'Recibimos varios mensajes seguidos. Intenta de nuevo en unos minutos.', 429, $quiereJson);
}
$intentos[] = $ahora;
@file_put_contents($registro, implode(',', $intentos));

// ---- Datos ----
$limpiar = fn (string $v, int $max) => mb_substr(trim(str_replace(["\r", "\0"], '', $v)), 0, $max);
$nombre   = $limpiar((string) ($_POST['nombre'] ?? ''), 120);
$email    = $limpiar((string) ($_POST['email'] ?? ''), 160);
$celular  = $limpiar((string) ($_POST['celular'] ?? ''), 30);
$servicio = $limpiar((string) ($_POST['servicio'] ?? ''), 80);
$mensaje  = $limpiar((string) ($_POST['mensaje'] ?? ''), 3000);

$nombre = str_replace("\n", ' ', $nombre);
if (mb_strlen($nombre) < 2 || !filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($mensaje) < 5) {
    responder(false, 'Revisa tu nombre, email y mensaje.', 422, $quiereJson);
}

// ---- Correo ----
$asunto = 'Nuevo mensaje de la web: ' . $nombre;
$e = fn (string $v) => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$filas = [
    'Nombre'   => $nombre,
    'Email'    => $email,
    'Celular'  => $celular !== '' ? $celular : '—',
    'Servicio' => $servicio !== '' ? $servicio : 'Todavía no lo sabe',
];
$html = '<div style="font-family:Arial,sans-serif;color:#00172e;max-width:600px">'
      . '<h2 style="color:#2a3c90;font-weight:normal">Nuevo mensaje desde violetaandina</h2>'
      . '<table cellpadding="6" style="border-collapse:collapse">';
foreach ($filas as $k => $v) {
    $html .= '<tr><td style="color:#2b265c"><strong>' . $k . '</strong></td><td>' . $e($v) . '</td></tr>';
}
$html .= '</table><p style="color:#2b265c"><strong>Mensaje</strong></p>'
       . '<p style="white-space:pre-line;background:#f6f3fd;padding:16px">' . $e($mensaje) . '</p>'
       . '<p style="font-size:12px;color:#2b265c">Responde este correo para escribirle directamente a ' . $e($nombre) . '.</p></div>';
$texto = '';
foreach ($filas as $k => $v) { $texto .= "$k: $v\n"; }
$texto .= "\nMensaje:\n$mensaje\n";

$enviado = false;

if ($config['smtp_usuario'] !== '' && $config['smtp_clave'] !== '') {
    // Envío por SMTP con PHPMailer (recomendado)
    require __DIR__ . '/lib/PHPMailer/Exception.php';
    require __DIR__ . '/lib/PHPMailer/PHPMailer.php';
    require __DIR__ . '/lib/PHPMailer/SMTP.php';
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = $config['smtp_host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $config['smtp_usuario'];
        $mail->Password   = $config['smtp_clave'];
        $mail->Port       = (int) $config['smtp_puerto'];
        $mail->SMTPSecure = $mail->Port === 465 ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom($config['smtp_usuario'], $config['remitente_nombre']);
        $mail->addAddress($config['destinatario']);
        $mail->addReplyTo($email, $nombre);
        $mail->Subject = $asunto;
        $mail->isHTML(true);
        $mail->Body    = $html;
        $mail->AltBody = $texto;
        $enviado = $mail->send();
    } catch (MailException $ex) {
        error_log('Formulario Violeta Andina: ' . $mail->ErrorInfo);
        $enviado = false;
    }
} else {
    // Respaldo: función mail() de PHP (Hostinger: 100 correos/día)
    $dominio = preg_replace('/^www\./', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    $remitente = $config['remitente_mail'] !== '' ? $config['remitente_mail'] : 'no-responder@' . $dominio;
    $limite = md5(uniqid('', true));
    $cabeceras = [
        'MIME-Version: 1.0',
        'From: ' . mb_encode_mimeheader($config['remitente_nombre']) . ' <' . $remitente . '>',
        'Reply-To: ' . mb_encode_mimeheader($nombre) . ' <' . $email . '>',
        'Content-Type: multipart/alternative; boundary="' . $limite . '"',
    ];
    $cuerpo = "--$limite\r\nContent-Type: text/plain; charset=UTF-8\r\n\r\n$texto\r\n"
            . "--$limite\r\nContent-Type: text/html; charset=UTF-8\r\n\r\n$html\r\n--$limite--";
    $enviado = mail($config['destinatario'], mb_encode_mimeheader($asunto), $cuerpo, implode("\r\n", $cabeceras), '-f' . $remitente);
}

if ($enviado) {
    responder(true, '¡Gracias! Recibimos tu mensaje y te respondemos en 24 a 48 horas.', 200, $quiereJson);
}
responder(false, 'No pudimos enviar tu mensaje. Intenta de nuevo o escríbenos por WhatsApp.', 500, $quiereJson);
