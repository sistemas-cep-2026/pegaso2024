<?php
require_once dirname(__DIR__) . '/security/Parse.php';
class tram_conceptos_detalle extends Parse
{
    private $cc_detalle;
    private $cc_concepto;
    private $cc_persona;
    private $estado_pago;
    private $fecha_vencimiento;
    private $fecha_creacion;
    private $fecha_actualizacion;
    private $denominacion;
    private $cc_universidad;
    private $fech_diploma;
    private $creditos;
    private $residentado;
    private $pago;
    private $documento;
    private $foto;

    function __construct()
    {
        $this->cc_detalle = 0;
        $this->cc_concepto = 0;
        $this->cc_persona = '';
        $this->estado_pago = 0;
        $this->fecha_vencimiento = '';
        $this->fecha_creacion = '';
        $this->fecha_actualizacion = '';
        $this->denominacion = '';
        $this->cc_universidad = '';
        $this->fech_diploma = '';
        $this->creditos = '';
        $this->residentado = '';
        $this->pago = '';
        $this->documento = '';
        $this->foto = '';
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

    public function setCc_concepto($cc_concepto)
    {
        if(empty($cc_concepto)) return;
        $this->cc_concepto = self::Clean($cc_concepto);
    }

    public function getCc_concepto()
    {
        return $this->cc_concepto;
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

    public function setEstado_pago($estado_pago)
    {
        if(empty($estado_pago)) return;
        $this->estado_pago = self::Clean($estado_pago);
    }

    public function getEstado_pago()
    {
        return $this->estado_pago;
    }

    public function setFecha_vencimiento($fecha_vencimiento)
    {
        if(empty($fecha_vencimiento)) return;
        $this->fecha_vencimiento = self::Clean($fecha_vencimiento);
    }

    public function getFecha_vencimiento()
    {
        return $this->fecha_vencimiento;
    }

    public function setFecha_creacion($fecha_creacion)
    {
        if(empty($fecha_creacion)) return;
        $this->fecha_creacion = self::Clean($fecha_creacion);
    }

    public function getFecha_creacion()
    {
        return $this->fecha_creacion;
    }

    public function setFecha_actualizacion($fecha_actualizacion)
    {
        if(empty($fecha_actualizacion)) return;
        $this->fecha_actualizacion = self::Clean($fecha_actualizacion);
    }

    public function getFecha_actualizacion()
    {
        return $this->fecha_actualizacion;
    }

    public function setDenominacion($denominacion)
    {
        if(empty($denominacion)) return;
        $this->denominacion = self::Clean($denominacion);
    }

    public function getDenominacion()
    {
        return $this->denominacion;
    }

    public function setCc_universidad($cc_universidad)
    {
        if(empty($cc_universidad)) return;
        $this->cc_universidad = self::Clean($cc_universidad);
    }

    public function getCc_universidad()
    {
        return $this->cc_universidad;
    }

    public function setFech_diploma($fech_diploma)
    {
        if(empty($fech_diploma)) return;
        $this->fech_diploma = self::Clean($fech_diploma);
    }

    public function getFech_diploma()
    {
        return $this->fech_diploma;
    }

    public function setCreditos($creditos)
    {
        if(empty($creditos)) return;
        $this->creditos = self::Clean($creditos);
    }

    public function getCreditos()
    {
        return $this->creditos;
    }

    public function setResidentado($residentado)
    {
        if(empty($residentado)) return;
        $this->residentado = self::Clean($residentado);
    }

    public function getResidentado()
    {
        return $this->residentado;
    }

    public function setPago($pago)
    {
        if(empty($pago)) return;
        $this->pago = self::Clean($pago);
    }

    public function getPago()
    {
        return $this->pago;
    }

    public function setDocumento($documento)
    {
        if(empty($documento)) return;
        $this->documento = self::Clean($documento);
    }

    public function getDocumento()
    {
        return $this->documento;
    }

    public function setFoto($foto)
    {
        if(empty($foto)) return;
        $this->foto = self::Clean($foto);
    }

    public function getFoto()
    {
        return $this->foto;
    }

}