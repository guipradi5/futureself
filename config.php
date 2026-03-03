<?php
// ============================================================
// config.php — Configuración de base de datos y correo
// ============================================================

// --- Base de datos ---
define('DB_HOST', 'localhost');
define('DB_NAME', 'my_db');
define('DB_USER', 'root');        // Cambia por tu usuario MySQL
define('DB_PASS', '');            // Cambia por tu contraseña MySQL
define('DB_CHARSET', 'utf8mb4');

// --- Correo (PHPMailer vía SMTP) ---
define('MAIL_HOST',       'smtp.gmail.com');    // Servidor SMTP
define('MAIL_PORT',       587);                 // 587 = TLS, 465 = SSL
define('MAIL_USERNAME',   'FutureSelf@gmail.com');      // Tu dirección de correo
define('MAIL_PASSWORD',   'tu_app_password');   // Contraseña o App Password
define('MAIL_FROM',       'FutureSelf@gmail.com');      // Remitente
define('MAIL_FROM_NAME',  'FutureSelf');

// --- App ---
define('APP_URL', 'http://localhost/Futureself'); // URL base del proyecto
