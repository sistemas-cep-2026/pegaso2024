<?php
/*
 * Entrega los archivos del portal del colegiado copiados en PORTAL_*_DIR
 * (no son públicos). Requiere sesión de PEGASO.
 *   t = e  PDF del trámite   (perfil portal_expediente)
 *   t = f  foto del trámite  (perfil portal_foto)
 *   f = s_crypt(nombre del archivo)
 */
ob_start();

require_once(dirname(__DIR__) . "/util/seguridad.php");
require_once(dirname(__DIR__) . "/util/util.php");
require_once(dirname(__DIR__) . "/util/config_file.php");

@ini_set('display_errors', '0');

try {
    s_validar_pagina();

    $t = isset($_GET['t']) ? (string) $_GET['t'] : '';
    $tipos = array('e' => 'portal_expediente', 'f' => 'portal_foto');
    if (!isset($tipos[$t])) {
        throw new Exception("Tipo de archivo no válido.");
    }
    $tipo = $tipos[$t];

    $nombre = u_file_portal_nombre_valido($tipo, (string) s_crypt(isset($_GET['f']) ? (string) $_GET['f'] : '', 'out'));
    if ($nombre === '') {
        throw new Exception("Archivo no válido.");
    }
    u_file_servir($tipo, $nombre, false, $tipo === 'portal_foto' ? 86400 : 0);
} catch (Throwable $e) {
    error_log("api_portal: " . $e->getMessage());
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code(404);
        header('Content-Type: text/plain; charset=utf-8');
    }
    echo $e->getMessage();
}
