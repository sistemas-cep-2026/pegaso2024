<?php
require_once dirname(__DIR__) . '/security/Parse.php';
class tram_conceptos_detalle_historial extends Parse
{
    private $id;
    private $usuario;
    private $fecha_registro;
    private $cc_persona;
    private $codigo;
    private $estado;
    private $detalle;
    private $cc_detalle;

    function __construct()
    {
        $this->id = 0;
        $this->usuario = '';
        $this->fecha_registro = '';
        $this->cc_persona = '';
        $this->codigo = '';
        $this->estado = '';
        $this->detalle = '';
        $this->cc_detalle = 0;
    }

    public function setId($id)
    {
        if(empty($id)) return;
        $this->id = self::Clean($id);
    }

    public function getId()
    {
        return $this->id;
    }

    public function setUsuario($usuario)
    {
        if(empty($usuario)) return;
        $this->usuario = self::Clean($usuario);
    }

    public function getUsuario()
    {
        return $this->usuario;
    }

    public function setFecha_registro($fecha_registro)
    {
        if(empty($fecha_registro)) return;
        $this->fecha_registro = self::Clean($fecha_registro);
    }

    public function getFecha_registro()
    {
        return $this->fecha_registro;
    }

    public function setCc_persona($cc_persona)
    {
        if(empty($cc_persona)) return;
        $this->cc_persona = self::Clean($cc_persona);
    }

    public function getCc_persona()
    {
        return $this->cc_persona;
    }

    public function setCodigo($codigo)
    {
        if(empty($codigo)) return;
        $this->codigo = self::Clean($codigo);
    }

    public function getCodigo()
    {
        return $this->codigo;
    }

    public function setEstado($estado)
    {
        if(empty($estado)) return;
        $this->estado = self::Clean($estado);
    }

    public function getEstado()
    {
        return $this->estado;
    }

    public function setDetalle($detalle)
    {
        if(empty($detalle)) return;
        $this->detalle = self::Clean($detalle);
    }

    public function getDetalle()
    {
        return $this->detalle;
    }

    public function setCc_detalle($cc_detalle)
    {
        if(empty($cc_detalle)) return;
        $this->cc_detalle = self::Clean($cc_detalle);
    }

    public function getCc_detalle()
    {
        return $this->cc_detalle;
    }

}