<?php
require_once dirname(__DIR__) . "/util/seguridad.php";
require_once dirname(__DIR__) . "/util/util.php";
s_validar_pagina();
require_once(u_src() . "bo/bo_tram_conceptos_detalle.php");

$bo_conceptos_det  = new bo_tram_conceptos_detalle();
$ent_conceptos_det  = new tram_conceptos_detalle();

//$c_local     = $_REQUEST["c_local"];
$c_local     = s_local();
$varbuscar = $_REQUEST["varbuscar"];

/* if (is_numeric($varbuscar)) {
    $ent_conceptos_det->setNum_documento($varbuscar);
} else {
    $ent_conceptos_det->setNombre1($varbuscar);
}

$ent_conceptos_det->setC_region($c_local); */
$data_personas_grados = $bo_conceptos_det->listar($ent_conceptos_det);
$dir_foto = "https://www.cep.org.pe/colegiacion/imag/fotos/";
if (empty($data_personas_grados)) {
    die(errors());
}
?>
<div class="table-responsive">
    <table class="table align-middle mb-0 table-hover">
        <thead class="table-light">
            <tr>
                <th scope="col">NOMBRE</th>
                <th scope="col">CR</th>
                <th scope="col">FECHA REGISTRO</th>
                <th scope="col">TRAMITE</th>
                <th scope="col">ESTADO</th>
            </tr>
        </thead>
        <tbody>
            <?php

            $i = 1;
            foreach ($data_personas_grados as $row) {
            ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center">
                            <div class="avatar text-white bg-primary rounded-2 d-flex justify-content-center align-items-center" style="width: 35px; height: 35px;">
                                <?= obtener_iniciales($row["nombre_completo"]); ?>
                            </div>
                            <div class="ms-3">
                                <a onclick="fn_buscarRegistroDetalle({cc_detalle:'<?= s_crypt($row['cc_detalle']) ?>'})" href="javascript:void(0);">
                                    <h5 class="mb-0">[<?= $row["cep"] ?>] <?= $row["nombre_completo"] ?></h5>
                                </a>
                                <small class="text-muted">DNI: <?= $row["num_documento"] ?>/ Correo: <?= $row["Email1"] ?> / Celular: <?= $row["celular1"] ?></small>
                            </div>
                        </div>

                    </td>
                    <td><?= $row["c_local_abv"] ?></td>
                    <td><?= $row["fecha_creacion_hora_text"] ?></td>
                    <td><?= $row["nombre_concepto"] ?></td>
                    <td>
                        <span class="badge rounded-pill <?= $color_flag_estado[$row["flag_activo"]]; ?>">
                            <?= $row["flag_activo_text"]; ?></span>
                    </td>
                </tr>
            <?php $i++;
            } ?>
        </tbody>
    </table>
    <!-- end table -->
</div>