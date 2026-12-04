<?php
header("Cache-Control: no-store, no-cache, must-revalidate");
header("Content-Type: text/html; charset=utf-8");

define('ENV', 'PROD');   // servidor 11 (producción). En tu PC local: 'LOCAL'

if (ENV === 'PROD') {
    error_reporting(E_ALL);
    ini_set('display_errors', 0);          // el usuario no ve errores ni rutas internas
    ini_set('display_startup_errors', 0);
    ini_set('log_errors', 1);              // se siguen guardando en el log de PHP
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);          // en local sí los ves para corregirlos
    ini_set('display_startup_errors', 1);
}

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();
// PARA EL SERVIDOR 11)
//define('BASE_URI', 'https://' . $_SERVER['SERVER_NAME'] . '/pegasoweb2026/');
//define('BASE_MAIN_PATH', $_SERVER['CONTEXT_DOCUMENT_ROOT'] . DIRECTORY_SEPARATOR . 'pegasoweb2026' . DIRECTORY_SEPARATOR);

// PARA EL SERVIDOR LOCAL)
define('BASE_URI', 'http://' . $_SERVER['SERVER_NAME'] . '/pegaso2024/');
define('BASE_MAIN_PATH', $_SERVER['CONTEXT_DOCUMENT_ROOT'] . DIRECTORY_SEPARATOR . 'pegaso2024' . DIRECTORY_SEPARATOR);

// PRUEBA LOCAL api_foto: repositorio real de fotos (quitar o ajustar antes de subir a git)
define('FOTOS_DIR', '//192.168.88.9/fotos');


date_default_timezone_set('America/Lima');

/**CONFIGURACION NOMBRES TITULOS E IMAGENES */
define('nombre', 'CEP-NACIONAL');
define('abr_nombre', 'CEP-NACIONAL');
define('nombre_anho', 'Año de la Esperanza y el Fortalecimiento de la Democracia');
define('logo', url('images/logo_print.jpg'));
define('icon', url('images/favicon.ico'));


function url($value = "")
{
    return BASE_URI . $value;
}

function url_files($value = "")
{
    return BASE_URI_FILES . $value;
}

define('PORTAL_API_URL', 'http://119.8.199.111/portaldelcolegiado/public/api_tramite_archivo.php');
define('PORTAL_API_CLAVE', 'fb4e9c7f099c107a6952ca09eaeb558ef0d1db6a4ae65b3c31b0834f20165a59');
define('QPDF_BIN', 'C:/Program Files/qpdf 12.4.2/bin/qpdf.exe');
