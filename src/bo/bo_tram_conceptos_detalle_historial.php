<?php
require_once dirname(__DIR__) . '/dao/dao_tram_conceptos_detalle_historial.php';
class bo_tram_conceptos_detalle_historial
{
    private $dao;

    function __construct()
    {
        $this->dao = new dao_tram_conceptos_detalle_historial();
    }

    public function control(tram_conceptos_detalle_historial $obj, $opc)
    {
        switch($opc){
        case "I":
            return $this->dao->insertar($obj);
            break;
        case "U":
            return $this->dao->modificar($obj);
            break;
        case "E":
            return $this->dao->eliminar($obj);
            break;
        }
    }

    public function errores()
    {
        return $this->dao->errores();
    }

    public function listar(tram_conceptos_detalle_historial $obj = null)
    {
        $sql = "";
        return $this->dao->consulta($sql);
    }

    public function listarID(tram_conceptos_detalle_historial $obj = null)
    {
        $sql = "";
        return $this->dao->consulta($sql);
    }

}