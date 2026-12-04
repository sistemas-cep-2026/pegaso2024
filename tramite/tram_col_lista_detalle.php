<?php
require_once(dirname(__DIR__) . "/util/seguridad.php");
require_once(dirname(__DIR__) . "/util/util.php");
require_once(dirname(__DIR__) . "/util/config_file.php");
s_validar_pagina();
require_once(u_src() . "bo/bo_tram_conceptos_detalle.php");

$bo_conceptos_det  = new bo_tram_conceptos_detalle();
$ent_conceptos_det = new tram_conceptos_detalle();

$cc_detalle = (string) s_crypt($_REQUEST['cc_detalle'] ?? '', 'out');
if (!ctype_digit($cc_detalle)) {
    exit(errors('Trámite no válido.'));
}
$data = $bo_conceptos_det->listarPortalID($cc_detalle);
if (empty($data)) {
    exit(errors('No se encontró el trámite.'));
}
$row = $data[0];

/* Estado del control (última fila CR y CN). La descarga deja las dos en P;
   CR lo evalúa el Consejo Regional del colegiado y CN el Consejo Nacional. */
$control   = $bo_conceptos_det->listarControl($cc_detalle);
$cc_token  = (string) s_crypt($cc_detalle);
$estados = array(
    'P' => array('Pendiente', 'bg-warning-subtle text-warning'),
    'A' => array('Aceptado', 'bg-success-subtle text-success'),
    'R' => array('Rechazado', 'bg-danger-subtle text-danger'),
);

$h = function ($v) {
    return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
};

/* Enlaces al visor (comun/api_portal.php): solo si el archivo ya está copiado.
   El PDF es único (ficha + documento). Si qpdf no pudo unirlos, la ficha queda aparte: <nombre>_ficha.pdf */
$url_pdf = '';
$url_ficha = '';
$url_foto = '';
try {
    $doc = u_file_portal_nombre_valido('portal_expediente', $row['documento']);
    if ($doc !== '' && u_file_ruta('portal_expediente', $doc) !== null) {
        $url_pdf = url('comun/api_portal.php?t=e&f=' . rawurlencode((string) s_crypt($doc)));
        $fic = u_file_portal_nombre_valido('portal_expediente', pathinfo($doc, PATHINFO_FILENAME) . '_ficha.pdf');
        if ($fic !== '' && u_file_ruta('portal_expediente', $fic) !== null) {
            $url_ficha = url('comun/api_portal.php?t=e&f=' . rawurlencode((string) s_crypt($fic)));
        }
    }
    $fot = u_file_portal_nombre_valido('portal_foto', $row['foto']);
    if ($fot !== '' && u_file_ruta('portal_foto', $fot) !== null) {
        $url_foto = url('comun/api_portal.php?t=f&f=' . rawurlencode((string) s_crypt($fot)));
    }
} catch (Throwable $e) {
    error_log('tram_col_lista_detalle: ' . $e->getMessage());
}
?>
<div class="modal-header">
    <h4 class="modal-title">Trámite de <?= $h($row['nombre_completo']) ?></h4>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
</div>
<div class="modal-body">
    <div class="d-flex align-items-start">
        <div class="flex-shrink-0">
            <img loading="lazy" src="<?= $url_foto !== '' ? $h($url_foto) : 'images/sinfoto.jpg' ?>"
                onerror="this.onerror=null; this.src='images/sinfoto.jpg';" class="rounded img-fluid material-shadow" width="120" alt="Foto">
        </div>
        <div class="flex-grow-1 ms-3 row fs-14">
            <div class="col-xl-6">
                <ul class="list-unstyled mb-0">
                    <li class="mb-1"><b>CEP / Nombre:</b> <?= $h($row['cep']) ?> / <?= $h($row['nombre_completo']) ?></li>
                    <li class="mb-1"><b>DNI:</b> <?= $h($row['num_documento']) ?></li>
                    <li class="mb-1"><b>Consejo:</b> <?= $h($row['c_local_text']) ?></li>
                    <li class="mb-1"><b>Fecha registro:</b> <?= $h($row['fecha_creacion_hora_text']) ?></li>
                </ul>
            </div>
            <div class="col-xl-6">
                <ul class="list-unstyled mb-0">
                    <li class="mb-1"><b>Correo:</b> <?= $h($row['Email1']) ?></li>
                    <li class="mb-1"><b>Celular:</b> <?= $h($row['celular1']) ?></li>
                    <li class="mb-1"><b>Trámite:</b> <?= $h(bo_tram_conceptos_detalle::nombreTramite($row['nombre_concepto'], $row['cc_concepto'])) ?></li>
                    <li class="mb-1"><b>Estado:</b> <?= $h($row['estado_pago_text'] ?: $row['estado_pago']) ?></li>
                </ul>
            </div>
            <?php if (trim((string) $row['denominacion']) !== '') { ?>
                <div class="col-12"><b>Denominación:</b> <?= $h($row['denominacion']) ?></div>
            <?php } ?>
        </div>
    </div>
    <div class="row g-2 mt-2">
        <?php foreach (array('CR' => 'Consejo Regional', 'CN' => 'Consejo Nacional') as $cod => $titulo) {
            $c  = isset($control[$cod]) ? $control[$cod] : null;
            $es = $c ? strtoupper(trim((string) $c['estado'])) : '';
            $b  = isset($estados[$es]) ? $estados[$es] : array('Sin registro', 'bg-secondary-subtle text-secondary');
            $evaluar = ($es === 'P' && bo_tram_conceptos_detalle::puedeEvaluar($cod, s_local(), $row['c_local']));
        ?>
            <div class="col-md-6">
                <div class="border rounded p-2 h-100">
                    <div class="d-flex align-items-center mb-1">
                        <span class="fw-semibold flex-grow-1"><?= $h($titulo) ?></span>
                        <span class="badge <?= $b[1] ?>"><?= $h($b[0]) ?></span>
                    </div>
                    <?php if ($c) { ?>
                        <small class="text-muted d-block"><?= $h($c['fecha_text']) ?></small>
                        <small class="d-block"><?= $h($c['detalle']) ?></small>
                    <?php } ?>
                    <?php if ($evaluar) { ?>
                        <div class="d-flex gap-2 mt-2">
                            <button type="button" class="btn btn-sm btn-success btn-label waves-effect waves-light"
                                data-cc="<?= $h($cc_token) ?>" data-codigo="<?= $h($cod) ?>" data-opc="A" onclick="fn_controlTramite(this)">
                                <i class="ri-check-double-line label-icon align-middle fs-16 me-2"></i> Aceptar
                            </button>
                            <button type="button" class="btn btn-sm btn-danger btn-label waves-effect waves-light"
                                data-cc="<?= $h($cc_token) ?>" data-codigo="<?= $h($cod) ?>" data-opc="R" onclick="fn_controlTramite(this)">
                                <i class="ri-close-circle-line label-icon align-middle fs-16 me-2"></i> Rechazar
                            </button>
                        </div>
                    <?php } ?>
                </div>
            </div>
        <?php } ?>
    </div>
    <hr>
    <?php if ($url_ficha !== '') { ?>
        <div class="alert alert-warning py-2 mb-2">
            La ficha no se pudo unir al documento.
            <a href="<?= $h($url_ficha) ?>" target="_blank" rel="noopener" class="alert-link">Ver ficha del expediente</a>
        </div>
    <?php } ?>
    <?php if ($url_pdf !== '') { ?>
        <div class="ratio ratio-16x9">
            <iframe src="<?= $h($url_pdf) ?>" title="Documento del trámite"></iframe>
        </div>
    <?php } else { ?>
        <?= errors('El PDF del trámite todavía no se ha copiado desde el portal.', 'warning') ?>
    <?php } ?>
</div>
<div class="modal-footer">
    <?php bt_cerrar(); ?>
</div>
