<?php
/*
 * Botones Aceptar / Rechazar del modal (tramite/tram_col_lista_detalle.php).
 * La descarga deja CR y CN pendientes (P). Tras revisar la documentación:
 *   CR -> lo evalúa el Consejo Regional del colegiado
 *   CN -> lo evalúa el Consejo Nacional (s_local() = '28')
 * Graba mediante dbo.sp_v1_tram_conceptos_detalle_control (inserta una fila nueva de control).
 * Responde JSON: {error, message}
 */
require_once(dirname(__DIR__) . "/util/seguridad.php");
require_once(dirname(__DIR__) . "/util/util.php");
s_validar_pagina(true);
require_once(u_src() . "bo/bo_tram_conceptos_detalle.php");

header('Content-Type: application/json; charset=utf-8');

try {
    $cc_detalle = (string) s_crypt($_POST['cc_detalle'] ?? '', 'out');
    if (!ctype_digit($cc_detalle) || (int) $cc_detalle <= 0) {
        throw new Exception('Trámite no válido.');
    }

    $codigo = strtoupper(trim((string) ($_POST['codigo'] ?? '')));
    if (!in_array($codigo, array('CR', 'CN'), true)) {
        throw new Exception('Nivel de revisión no válido.');
    }

    $estado = strtoupper(trim((string) ($_POST['estado'] ?? '')));
    if (!in_array($estado, array('A', 'R'), true)) {
        throw new Exception('Acción no válida.');
    }

    if ($codigo === 'CN' && s_local() !== '28') {
        throw new Exception('Solo el Consejo Nacional puede evaluar esta parte del trámite.');
    }
    /* CR: el SP comprueba que s_local() sea el consejo del colegiado */

    $motivo = trim(preg_replace('/\s+/u', ' ', (string) ($_POST['motivo'] ?? '')));
    if (mb_strlen($motivo, 'UTF-8') > 300) {
        $motivo = mb_substr($motivo, 0, 300, 'UTF-8');
    }
    if ($estado === 'R' && mb_strlen($motivo, 'UTF-8') < 5) {
        throw new Exception('Escriba el motivo del rechazo (mínimo 5 caracteres).');
    }

    $bo = new bo_tram_conceptos_detalle();
    $bo->controlPortal((int) $cc_detalle, $codigo, $estado, $motivo, s_usuario(), s_local());

    echo json_encode(array(
        'error'   => false,
        'message' => $estado === 'A' ? 'Trámite aceptado.' : 'Trámite rechazado.',
    ));
} catch (Throwable $e) {
    echo json_encode(array('error' => true, 'message' => $e->getMessage()));
}
