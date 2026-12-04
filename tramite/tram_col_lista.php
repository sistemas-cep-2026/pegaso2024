<?php
require_once(dirname(__DIR__) . "/util/seguridad.php");
require_once(dirname(__DIR__) . "/util/util.php");
s_validar_pagina();
require_once(u_src() . "bo/bo_tram_conceptos_detalle.php");

$bo_conceptos_det = new bo_tram_conceptos_detalle();

$varbuscar = trim((string) ($_REQUEST['varbuscar'] ?? ''));
if (strlen($varbuscar) > 60) {
    $varbuscar = substr($varbuscar, 0, 60);
}

$data = $bo_conceptos_det->listarPortal($varbuscar, s_local());
if (empty($data)) {
    exit(errors('No hay trámites descargados del portal.', 'warning'));
}

/* Estado del control CR / CN: P pendiente, A aceptado, R rechazado */
function tram_col_estado($e)
{
    $mapa = array(
        'P' => array('Pendiente', 'bg-warning-subtle text-warning'),
        'A' => array('Aceptado', 'bg-success-subtle text-success'),
        'R' => array('Rechazado', 'bg-danger-subtle text-danger'),
    );
    $e = strtoupper(trim((string) $e));
    return isset($mapa[$e]) ? $mapa[$e] : array('Sin registro', 'bg-secondary-subtle text-secondary');
}

$h = function ($v) {
    return htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
};
?>
<div class="table-responsive">
    <table class="table table-sm table-hover align-middle mb-0">
        <thead class="table-light">
            <tr>
                <th>NOMBRE</th>
                <th>CONSEJO</th>
                <th>FECHA REGISTRO</th>
                <th>TRÁMITE</th>
                <th class="text-center">ESTADO CR</th>
                <th class="text-center">ESTADO CN</th>
                <th>ARCHIVOS</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($data as $row) {
                $cr   = tram_col_estado($row['estado_cr']);
                $cn   = tram_col_estado($row['estado_cn']);
            ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center">
                            <div class="avatar-xs flex-shrink-0">
                                <span class="avatar-title bg-primary-subtle text-primary rounded fs-13">
                                    <?= $h(obtener_iniciales((string) $row['nombre_completo'])) ?>
                                </span>
                            </div>
                            <div class="ms-2">
                                <a href="javascript:void(0);" onclick="fn_buscarRegistroDetalle({cc_detalle:'<?= $h(s_crypt($row['cc_detalle'])) ?>'})">
                                    <h6 class="mb-0">[<?= $h($row['cep']) ?>] <?= $h($row['nombre_completo']) ?></h6>
                                </a>
                                <small class="text-muted">DNI: <?= $h($row['num_documento']) ?> / Correo: <?= $h($row['Email1']) ?> / Celular: <?= $h($row['celular1']) ?></small>
                            </div>
                        </div>
                    </td>
                    <td><?= $h($row['c_local_abv']) ?></td>
                    <td><?= $h($row['fecha_creacion_hora_text']) ?></td>
                    <td><?= $h(bo_tram_conceptos_detalle::nombreTramite($row['nombre_concepto'], $row['cc_concepto'])) ?></td>
                    <td class="text-center"><span class="badge <?= $cr[1] ?>"><?= $h($cr[0]) ?></span></td>
                    <td class="text-center"><span class="badge <?= $cn[1] ?>"><?= $h($cn[0]) ?></span></td>
                    <td>
                        <small class="d-block"><i class="ri-file-pdf-2-line text-danger"></i> <?= $h($row['documento'] ?: 'Sin PDF') ?></small>
                        <small class="d-block"><i class="ri-image-line text-info"></i> <?= $h($row['foto'] ?: 'Sin foto') ?></small>
                    </td>
                </tr>
            <?php } ?>
        </tbody>
    </table>
</div>
