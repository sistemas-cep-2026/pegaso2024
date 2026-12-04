<?php
require_once dirname(__DIR__) . '/entidad/tram_conceptos_detalle.php';
require_once __DIR__ . '/_conexa_.php';
class dao_tram_conceptos_detalle
{
    private $conecta;

    function __construct()
    {
        $this->conecta = new Conecta();
    }

    public function consulta($sql)
    {
        return $this->conecta->ArrayLista($sql);
    }

    public function errores()
    {
        return $this->conecta->errores();
    }

    /* Consulta con parámetros ? (para tramite/tram_col_*) */
    public function consultaParams($sql, $params)
    {
        return $this->conecta->ArrayListaParams($sql, $params);
    }

    /* Descarga del portal (PostgreSQL -> SQL Server). Devuelve las filas nuevas.
       A diferencia de Conecta (que hace die() con el SQL), aquí un error se lanza como
       Exception con un mensaje limpio, para que tram_col_descargar.php responda en JSON. */
    public function descargarPortal($usuario, $c_local)
    {
        $rs = sqlsrv_query($this->conecta->cn(), "EXEC dbo.sp_v1_tram_conceptos_detalle_descargar ?, ?", array($usuario, $c_local));
        if ($rs === false) {
            throw new Exception($this->mensajeError(sqlsrv_errors()));
        }
        $data = array();
        do {
            if (sqlsrv_num_fields($rs) > 0) {
                while ($row = sqlsrv_fetch_array($rs, SQLSRV_FETCH_ASSOC)) {
                    $data[] = $row;
                }
            }
            $siguiente = sqlsrv_next_result($rs);
            if ($siguiente === false) {
                $errores = sqlsrv_errors();
                sqlsrv_free_stmt($rs);
                throw new Exception($this->mensajeError($errores));
            }
        } while ($siguiente);
        sqlsrv_free_stmt($rs);
        return $data;
    }

    /* Aceptar (A) o rechazar (R) el control CR o CN de un trámite del portal.
       Ejecuta dbo.sp_v1_tram_conceptos_detalle_control con parámetros ?.
       Un error del SP (RAISERROR) se lanza como Exception con mensaje limpio. */
    public function controlPortal($cc_detalle, $codigo, $estado, $motivo, $usuario, $c_local)
    {
        $rs = sqlsrv_query(
            $this->conecta->cn(),
            "EXEC dbo.sp_v1_tram_conceptos_detalle_control ?, ?, ?, ?, ?, ?",
            array((int) $cc_detalle, (string) $codigo, (string) $estado, (string) $motivo, (string) $usuario, (string) $c_local)
        );
        if ($rs === false) {
            throw new Exception($this->mensajeError(sqlsrv_errors()));
        }
        $row = null;
        do {
            if (sqlsrv_num_fields($rs) > 0 && $row === null) {
                $row = sqlsrv_fetch_array($rs, SQLSRV_FETCH_ASSOC);
            }
            $siguiente = sqlsrv_next_result($rs);
            if ($siguiente === false) {
                $errores = sqlsrv_errors();
                sqlsrv_free_stmt($rs);
                throw new Exception($this->mensajeError($errores));
            }
        } while ($siguiente);
        sqlsrv_free_stmt($rs);
        return $row;
    }

    /* Último mensaje de SQL Server sin el prefijo del driver ([Microsoft][ODBC Driver ...]) */
    private function mensajeError($errores)
    {
        $texto = 'Error al ejecutar la descarga.';
        if (is_array($errores)) {
            foreach ($errores as $e) {
                if (!empty($e['message'])) {
                    $texto = (string) $e['message'];
                }
            }
        }
        $texto = trim(preg_replace('/^(\[[^\]]*\])+/', '', $texto));
        error_log('dao_tram_conceptos_detalle::descargarPortal: ' . $texto);
        return $texto;
    }

    public function insertar(tram_conceptos_detalle $obj)
    {
        $sql = "";
        return $this->conecta->sql_query($sql);
    }

    public function modificar(tram_conceptos_detalle $obj)
    {
        $sql = "";
        return $this->conecta->sql_query($sql);
    }

    public function eliminar(tram_conceptos_detalle $obj)
    {
        $sql = "";
        return $this->conecta->sql_query($sql);
    }

}