<?php
/* Plantilla: cópiala como config-violeta-andina.php (fuera de la carpeta pública) o config.php, y completa los datos. */
/*
 * Configuración del formulario de contacto.
 * Este archivo tiene datos privados: no lo compartas ni lo subas a GitHub
 * (ya está en .gitignore). Completa los datos en Hostinger o antes de subirlo.
 */
return [
    // Dónde llegan los mensajes del formulario
    'destinatario' => 'tu-correo@ejemplo.com',

    // ---- Envío por SMTP de Hostinger (recomendado) ----
    // 1. En hPanel → Correos, crea una casilla de tu dominio (ej.: hola@violetaandina.cl).
    // 2. Escribe aquí esa casilla y su contraseña.
    // Si los dejas vacíos, el formulario usa la función mail() de PHP (límite: 100 correos al día).
    'smtp_usuario' => '',   // ej.: 'hola@violetaandina.cl'
    'smtp_clave'   => '',   // contraseña de esa casilla
    'smtp_host'    => 'smtp.hostinger.com',
    'smtp_puerto'  => 465,  // 465 (SSL) o 587 (TLS)

    // Nombre que verás como remitente en tu bandeja
    'remitente_nombre' => 'Web Violeta Andina',

    // Remitente cuando se usa mail() sin SMTP (debe ser una dirección de TU dominio)
    'remitente_mail' => '',  // ej.: 'no-responder@violetaandina.cl'
];
