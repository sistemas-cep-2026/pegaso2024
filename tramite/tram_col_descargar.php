<?php
/*
 * Botón "Descargar registros del portal" (tramite/tram_col_index.php).
 * 1. Datos: trae de PostgreSQL (cep.tram_conceptos_detalle, estado_pago = 3) a SQL Server los
 *    trámites que aún no existen y crea sus 2 filas de control (CR y CN), mediante
 *    dbo.sp_v1_tram_conceptos_detalle_descargar. En PostgreSQL no modifica nada.
 * 2. Archivos: por la API firmada del portal (PORTAL_API_URL) baja la ficha y el PDF del colegiado,
 *    los une con qpdf en PORTAL_EXPEDIENTES_DIR\<documento> y copia la foto a PORTAL_FOTOS_DIR\<foto>.
 *    Revisa también los trámites anteriores que quedaron pendientes; lo que ya existe no se vuelve a bajar.
 *    Por cada clic se bajan como máximo TRAM_COL_LOTE trámites (el resto, en el siguiente clic).
 * Responde JSON: {error, message, nuevos, registros:[{cc_detalle, cc_persona}], archivos:{...}, detalle:[...]}
 */
require_once(dirname(__DIR__) . "/util/seguridad.php");
require_once(dirname(__DIR__) . "/util/util.php");
require_once(dirname(__DIR__) . "/util/config_file.php");
s_validar_pagina(true);
require_once(u_src() . "bo/bo_tram_conceptos_detalle.php");

header('Content-Type: application/json; charset=utf-8');
@set_time_limit(300);

const TRAM_COL_LOTE = 30;       // trámites con archivos por bajar en cada clic
const TRAM_COL_SEGUNDOS = 200;  // tiempo máximo dedicado a los archivos

try {
    $bo = new bo_tram_conceptos_detalle();

    /* 1. Datos */
    $nuevos = $bo->descargarPortal(s_usuario(), s_local());
    $nuevos = is_array($nuevos) ? $nuevos : array();

    $registros = array();
    foreach ($nuevos as $r) {
        $registros[] = array(
            'cc_detalle' => (int) $r['cc_detalle'],
            'cc_persona' => trim((string) $r['cc_persona']),
        );
    }

    $total = count($registros);
    $msg = $total === 0
        ? 'No hay trámites nuevos para descargar.'
        : ($total === 1 ? 'Se descargó 1 trámite nuevo.' : 'Se descargaron ' . $total . ' trámites nuevos.');

    /* 2. Archivos (si fallan, los datos ya quedaron grabados) */
    $archivos = array('unidos' => 0, 'sin_unir' => 0, 'fotos' => 0, 'pendientes' => 0, 'errores' => 0, 'quedan' => false);
    $detalle = array();
    $agregar = function ($texto) use (&$detalle) {
        if (count($detalle) < 10) {
            $detalle[] = $texto;
        } elseif (count($detalle) === 10) {
            $detalle[] = 'Hay más errores: revise el registro de errores de PHP.';
        }
    };

    if (!u_file_portal_api_lista()) {
        $agregar('Los archivos quedan pendientes: falta configurar PORTAL_API_URL y PORTAL_API_CLAVE en util/config.php.');
    } else {
        try {
            $lista = $bo->listarPortalArchivos(200, s_local());
            $lista = is_array($lista) ? $lista : array();
            $inicio = time();
            $bajados = 0;

            foreach ($lista as $r) {
                if ($bajados >= TRAM_COL_LOTE || (time() - $inicio) > TRAM_COL_SEGUNDOS) {
                    $archivos['quedan'] = true;
                    break;
                }
                $cc = (int) $r['cc_detalle'];
                $trabajo = false;

                if (trim((string) $r['documento']) !== '') {
                    try {
                        $res = u_file_portal_expediente($cc, $r['documento']);
                        if ($res === 'unido') {
                            $archivos['unidos']++;
                        } elseif ($res === 'sin_unir') {
                            $archivos['sin_unir']++;
                            $agregar('Trámite ' . $cc . ': no se pudo unir la ficha; se guardaron por separado.');
                        } elseif ($res === 'pendiente') {
                            $archivos['pendientes']++;
                        }
                        $trabajo = $trabajo || in_array($res, array('unido', 'sin_unir'), true);
                    } catch (Exception $e) {
                        $archivos['errores']++;
                        $trabajo = true;
                        $agregar('Trámite ' . $cc . ' (PDF): ' . $e->getMessage());
                    }
                }

                if (trim((string) $r['foto']) !== '') {
                    try {
                        $res = u_file_portal_foto($cc, $r['foto']);
                        if ($res === 'copiado') {
                            $archivos['fotos']++;
                            $trabajo = true;
                        } elseif ($res === 'pendiente') {
                            $archivos['pendientes']++;
                        }
                    } catch (Exception $e) {
                        $archivos['errores']++;
                        $trabajo = true;
                        $agregar('Trámite ' . $cc . ' (foto): ' . $e->getMessage());
                    }
                }

                if ($trabajo) {
                    $bajados++;
                }
            }
        } catch (Exception $e) {
            // Carpeta de destino sin acceso o sin permiso, etc.
            error_log('tram_col_descargar (archivos): ' . $e->getMessage());
            $archivos['errores']++;
            $agregar('Archivos: ' . $e->getMessage());
        }

        $partes = array();
        if ($archivos['unidos'] > 0) {
            $partes[] = $archivos['unidos'] . ' PDF unido(s)';
        }
        if ($archivos['sin_unir'] > 0) {
            $partes[] = $archivos['sin_unir'] . ' PDF sin unir';
        }
        if ($archivos['fotos'] > 0) {
            $partes[] = $archivos['fotos'] . ' foto(s)';
        }
        $msg .= $partes ? ' Archivos copiados: ' . implode(', ', $partes) . '.' : ' No había archivos nuevos por copiar.';
        if ($archivos['pendientes'] > 0) {
            $agregar($archivos['pendientes'] . ' archivo(s) pendientes: falta configurar QPDF_BIN en util/config.php.');
        }
        if ($archivos['quedan']) {
            $agregar('Quedan archivos por copiar: vuelva a pulsar el botón.');
        }
    }

    echo json_encode(array(
        'error'     => false,
        'message'   => $msg,
        'nuevos'    => $total,
        'registros' => $registros,
        'archivos'  => $archivos,
        'detalle'   => $detalle,
    ));
} catch (Throwable $e) {
    error_log('tram_col_descargar: ' . $e->getMessage());
    echo json_encode(array('error' => true, 'message' => $e->getMessage()));
}
