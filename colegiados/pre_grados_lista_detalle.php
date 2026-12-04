<?php
require_once dirname(__DIR__) . "/util/seguridad.php";
require_once dirname(__DIR__) . "/util/util.php";
s_validar_pagina();
require_once(u_src() . "bo/bo_tram_conceptos_detalle.php");
require_once u_src() . 'bo/bo_tram_conceptos_detalle_control.php';
require_once(u_src() . "bo/bo_tram_conceptos_detalle_control.php");
require_once(u_src() . "bo/bo_gen_personas.php");

$bo_tram_colegiacion = new bo_tram_conceptos_detalle();
$bo_colegiacion_doc = new bo_tram_conceptos_detalle_control();
$bo_tram_conceptos_detalle_cont = new bo_tram_conceptos_detalle_control();
$bo_personas = new bo_gen_personas();

$ent_tram_colegiacion = new tram_conceptos_detalle();
$ent_colegiacion_doc = new tram_conceptos_detalle_control();
$ent_tram_conceptos_detalle_cont = new tram_conceptos_detalle_control();

$disabled = s_local() !== '28' ? 'disabled' : '';
$cc_detalle = s_crypt($_REQUEST["cc_detalle"], 'out');

if (empty($cc_detalle)) {
    die(errors());
}
$fotoper = '';
$documento = '';
$ent_tram_colegiacion->setCc_detalle($cc_detalle);

$data_persona_grado = $bo_tram_colegiacion->listarID($ent_tram_colegiacion);
//print_r($data_persona_grado);
foreach ($data_persona_grado as $row) {

    $c_persona = $row['c_persona'];
    $cep = $row['cep'];
    $nombre_completo = $row['nombre_completo'];
    $c_local = $row['c_local'];
    $c_local_text = $row['c_local_text'];
    $c_local_abv = $row['c_local_abv'];
    $num_documento = $row['num_documento'];
    $flag_activo = $row['flag_activo'];
    $flag_activo_text = $row['flag_activo_text'];
    $Email1 = $row['Email1'];
    $celular1 = $row['celular1'];
    $flag_habil = $row['flag_habil'];
    $flag_habil_text = $row['flag_habil_text'];
    $abono_favor = $row['abono_favor'];
    $cc_detalle = $row['cc_detalle'];
    $nombre_concepto = $row['nombre_concepto'];
    $tipo_tramite = $row['tipo_tramite'];
    $cc_concepto = $row['cc_concepto'];
    $estado_pago = $row['estado_pago'];
    $fecha_vencimiento = $row['fecha_vencimiento'];
    $pago = $row['pago'];
    $denominacion = $row['denominacion'];
    $documento = $row['documento'];
    $foto = $row['foto'];
    $fecha_envio = $row['fecha_envio'];
    $fecha_creacion_hora_text = $row['fecha_creacion_hora_text'];
    $fecha_creacion_text = $row['fecha_creacion_text'];
    $estado_pago_text = $row['estado_pago_text'];
}

$ruta_documento = url('file_tramites/' . $documento);
$ruta_foto = url('file_tramites/' . $foto);

?>
<div class="modal-header">
    <h5 class="modal-title">Expediente de <?= $nombre_completo; ?></h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
    <hr>
</div>
<div class="modal-body">
    <!-- <div class="row">
        <div class="col-12">
            <div class="card bg-light overflow-hidden">
                <div class="card-body">
                    <div class="d-flex">
                        <div class="flex-grow-1">
                            <h6 class="mb-0"><b class="text-<?= ''; //$color; 
                                                            ?>"><?= ''; //decimal($porcentaje, 0) 
                                                                ?>%</b> Progreso del expediente completado</h6>
                        </div>
                    </div>
                </div>
                <div class="progress bg-<?= ''; //$color; 
                                        ?>-subtle rounded-0">
                    <div class="progress-bar bg-<?= ''; //$color; 
                                                ?>" role="progressbar" style="width: <?= ''; //decimal($porcentaje, 0) 
                                                                                        ?>%" aria-valuenow="<?= ''; //decimal($porcentaje, 0) 
                                                                                                            ?>" aria-valuemin="0" aria-valuemax="100"></div>
                </div>
            </div>
        </div>
    </div> -->
    <div id="divListarEstadosTramitado"><?= cargador(); ?></div>
    <hr>
    <div class="row p-1">
        <div class="col-sm-3 p-1">
            <div class="text-center">
                <img loading="lazy" onerror="this.onerror=null; this.src='images/sinfoto.jpg';" src="<?= $ruta_foto ?>" class="rounded img-fluid material-shadow" width="120">
            </div>


            <ul class="list-unstyled f-12 mb-0">
                <li class="mb-25 text-center">
                    <?= $nombre_completo ?><br>
                    CEP: <?= $cep ?><br>
                    DNI: <?= $num_documento ?>
                </li>
                <li>
                    <hr>
                </li>
                <li class="mb-25"><b>Tramite:</b> <br><?= $nombre_concepto ?></li>
                <li class="mb-25"><b>Fecha registro:</b> <br><?= $fecha_creacion_hora_text ?></li>
                <li class="mb-25"><b>Correo :</b> <br><?= $Email1 ?></li>
                <li class="mb-25"><b>Celular:</b> <br><?= $celular1 ?></li>
            </ul>

        </div>
        <div class="col-sm-9 p-3">
            <div class="ratio ratio-16x9">
                <iframe src="<?= $ruta_documento ?>" title="Documentación" allowfullscreen></iframe>
            </div>
        </div>
    </div>
    <hr>
    <div class="row">

    </div>
</div>
<div class="modal-footer">
    <hr>
    <?= bt_cerrar(); ?>
</div>
<script>
    listarEstadosTramitado({
        cc_detalle: '<?= s_crypt($cc_detalle) ?>',
        cr: '<?= $c_local_text ?>',
    });
</script>