<?php
require_once(dirname(__DIR__) . "/util/seguridad.php");
require_once(dirname(__DIR__) . "/util/util.php");
s_validar_pagina();
?>
<div class="row">
    <div class="col-lg-12">
        <div class="card">
            <div class="card-header align-items-center d-flex">
                <h4 class="card-title mb-0 flex-grow-1">TRÁMITES DEL PORTAL DEL COLEGIADO</h4>
                <div class="flex-shrink-0">
                    <button type="button" class="btn btn-success add-btn" onclick="fn_descargarPortal()">
                        <i class="ri-download-cloud-2-line align-bottom me-1"></i> Descargar registros del portal
                    </button>
                </div>
            </div>
            <div class="card-body">
                <form id="frmBuscarRegistro" action="javascript:fn_buscarRegistro()" class="needs-validation" novalidate>
                    <div class="row g-2 align-items-center mb-2">
                        <div class="col-lg-7">
                            <div class="search-box">
                                <input type="text" class="form-control search" name="varbuscar" id="varbuscar" maxlength="60"
                                    placeholder="Buscar por DNI, CEP o apellidos y nombres" autocomplete="off">
                                <i class="ri-search-line search-icon"></i>
                            </div>
                        </div>
                        <div class="col-lg-3 text-start">
                            <?php bt_buscar(); ?>
                            <?php bt_cancelar('Limpiar', 'onclick="$(\'#varbuscar\').val(\'\'); fn_buscarRegistro();"'); ?>
                        </div>
                    </div>
                </form>
                <div id="divListarRegistros"><?= cargador(); ?></div>
            </div>
        </div>
    </div>
</div>
