<?php
require_once dirname(__DIR__) . '/dao/dao_tram_conceptos_detalle.php';
class bo_tram_conceptos_detalle
{
    private $dao;

    function __construct()
    {
        $this->dao = new dao_tram_conceptos_detalle();
    }

    public function control(tram_conceptos_detalle $obj, $opc)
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

    public function listar(tram_conceptos_detalle $obj = null)
    {
        $sql = "SELECT 
                p.c_persona,
                p.c_cmp cep,
                p.nombre as nombre_completo,
                p.c_local,
                l.nombre AS c_local_text,
                l.nombre_abv AS c_local_abv,
                p.num_documento,
                p.flag_activo,
                dbo.fc_v1_parametro_valor('personas','flag_activo',p.flag_activo) as flag_activo_text,
                p.Email1,
                p.celular1,
                ISNULL(dbo.fc_es_vacio(p.flag_habil),'I') flag_habil,
                dbo.fc_v1_parametro_valor('personas','flag_habil',ISNULL(dbo.fc_es_vacio(p.flag_habil),'I')) as flag_habil_text,
                p.abono_favor,
                wcd.cc_detalle,
                wc.tra_titulo as nombre_concepto,
                wc.tipo tipo_tramite,
                wc.cc_concepto,
                wcd.estado_pago,
                fecha_vencimiento,
                wcd.pago,
                wcd.denominacion,
                RTRIM(wcd.documento) AS documento,
                (SELECT MAX(h.fecha_registro) FROM tram_conceptos_detalle_historial h
                WHERE h.cc_detalle = wcd.cc_detalle AND h.estado = 'E') AS fecha_envio,
                dbo.fc_fecha_hora(wcd.fecha_creacion) fecha_creacion_hora_text, 
                dbo.fc_fecha_texto(wcd.fecha_creacion) fecha_creacion_text, 
                dbo.fc_parametro_valor('tram_conceptos_detalle','estado_pago',wcd.estado_pago) estado_pago_text
                FROM tram_conceptos_detalle wcd
                INNER JOIN personas p ON p.c_persona = wcd.cc_persona
                INNER JOIN gen_local l ON p.c_local = l.c_local
                LEFT JOIN tram_otrostramites wc ON wc.cc_concepto = wcd.cc_concepto";
        return $this->dao->consulta($sql);
    }

    public function listarID(tram_conceptos_detalle $obj = null)
    {
        $sql = "SELECT 
                p.c_persona,
                p.c_cmp cep,
                p.nombre as nombre_completo,
                p.c_local,
                l.nombre AS c_local_text,
                l.nombre_abv AS c_local_abv,
                p.num_documento,
                p.flag_activo,
                dbo.fc_v1_parametro_valor('personas','flag_activo',p.flag_activo) as flag_activo_text,
                p.Email1,
                p.celular1,
                ISNULL(dbo.fc_es_vacio(p.flag_habil),'I') flag_habil,
                dbo.fc_v1_parametro_valor('personas','flag_habil',ISNULL(dbo.fc_es_vacio(p.flag_habil),'I')) as flag_habil_text,
                p.abono_favor,
                wcd.cc_detalle,
                wc.tra_titulo as nombre_concepto,
                wc.tipo tipo_tramite,
                wc.cc_concepto,
                wcd.estado_pago,
                fecha_vencimiento,
                wcd.pago,
                wcd.denominacion,
                RTRIM(wcd.documento) AS documento,
                RTRIM(wcd.foto) AS foto,
                (SELECT MAX(h.fecha_registro) FROM tram_conceptos_detalle_historial h
                WHERE h.cc_detalle = wcd.cc_detalle AND h.estado = 'E') AS fecha_envio,
                dbo.fc_fecha_hora(wcd.fecha_creacion) fecha_creacion_hora_text, 
                dbo.fc_fecha_texto(wcd.fecha_creacion) fecha_creacion_text, 
                dbo.fc_parametro_valor('tram_conceptos_detalle','estado_pago',wcd.estado_pago) estado_pago_text
                FROM tram_conceptos_detalle wcd
                INNER JOIN personas p ON p.c_persona = wcd.cc_persona
                INNER JOIN gen_local l ON p.c_local = l.c_local
                INNER JOIN tram_otrostramites wc ON wc.cc_concepto = wcd.cc_concepto
                WHERE wcd.cc_detalle = {$obj->getCc_detalle()}";
        return $this->dao->consulta($sql);
    }

    /* ================= Portal del colegiado: tramite/tram_col_* ================= */

    /* Trae de PostgreSQL los trámites con estado_pago = 3 que aún no están en SQL Server.
       $c_local = s_local(): '28' descarga todo; un Regional solo los de su consejo. */
    public function descargarPortal($usuario, $c_local)
    {
        return $this->dao->descargarPortal((string) $usuario, (string) $c_local);
    }

    /* Lista de trámites descargados (filtro opcional por DNI, CEP o nombre).
       $c_local = s_local(): '28' ve todo; un Regional solo los de su consejo. */
    public function listarPortal($texto = '', $c_local = '')
    {
        $texto = trim((string) $texto);
        $c_local = trim((string) $c_local);
        $sql = "SELECT TOP 100
                p.c_persona,
                p.c_cmp AS cep,
                RTRIM(p.nombre) AS nombre_completo,
                l.nombre_abv AS c_local_abv,
                RTRIM(p.num_documento) AS num_documento,
                p.Email1,
                p.celular1,
                wcd.cc_detalle,
                wcd.cc_concepto,
                wc.tra_titulo AS nombre_concepto,
                wcd.estado_pago,
                dbo.fc_parametro_valor('tram_conceptos_detalle','estado_pago',wcd.estado_pago) AS estado_pago_text,
                RTRIM(wcd.documento) AS documento,
                RTRIM(wcd.foto) AS foto,
                dbo.fc_fecha_hora(wcd.fecha_creacion) AS fecha_creacion_hora_text,
                (SELECT TOP 1 c.estado FROM tram_conceptos_detalle_control c
                  WHERE c.cc_detalle = wcd.cc_detalle AND c.codigo = 'CR' ORDER BY c.id DESC) AS estado_cr,
                (SELECT TOP 1 c.estado FROM tram_conceptos_detalle_control c
                  WHERE c.cc_detalle = wcd.cc_detalle AND c.codigo = 'CN' ORDER BY c.id DESC) AS estado_cn
                FROM tram_conceptos_detalle wcd
                LEFT JOIN personas p ON p.c_persona = wcd.cc_persona
                LEFT JOIN gen_local l ON p.c_local = l.c_local
                LEFT JOIN tram_otrostramites wc ON wc.cc_concepto = wcd.cc_concepto";
        $where = array();
        $params = array();
        if ($c_local !== '' && $c_local !== '28') {
            $where[] = "p.c_local = ?";
            $params[] = $c_local;
        }
        if ($texto !== '') {
            $where[] = "(p.num_documento = ? OR p.c_cmp = ? OR p.nombre LIKE ?)";
            array_push($params, $texto, $texto, '%' . $texto . '%');
        }
        if ($where) {
            $sql .= " WHERE " . implode(' AND ', $where);
        }
        $sql .= " ORDER BY wcd.fecha_creacion DESC, wcd.cc_detalle DESC";
        return $this->dao->consultaParams($sql, $params);
    }

    /* Un trámite del portal para el modal (tramite/tram_col_lista_detalle.php).
       Igual que listarID() pero con LEFT JOIN: si el cc_concepto no está en
       tram_otrostramites o la persona no está en gen_local, el trámite igual se muestra. */
    public function listarPortalID($cc_detalle)
    {
        $sql = "SELECT
                p.c_persona,
                p.c_cmp AS cep,
                RTRIM(p.nombre) AS nombre_completo,
                p.c_local,
                l.nombre AS c_local_text,
                l.nombre_abv AS c_local_abv,
                RTRIM(p.num_documento) AS num_documento,
                p.Email1,
                p.celular1,
                wcd.cc_detalle,
                wcd.cc_concepto,
                wc.tra_titulo AS nombre_concepto,
                wcd.estado_pago,
                wcd.denominacion,
                RTRIM(wcd.documento) AS documento,
                RTRIM(wcd.foto) AS foto,
                dbo.fc_fecha_hora(wcd.fecha_creacion) AS fecha_creacion_hora_text,
                dbo.fc_parametro_valor('tram_conceptos_detalle','estado_pago',wcd.estado_pago) AS estado_pago_text
                FROM tram_conceptos_detalle wcd
                LEFT JOIN personas p ON p.c_persona = wcd.cc_persona
                LEFT JOIN gen_local l ON p.c_local = l.c_local
                LEFT JOIN tram_otrostramites wc ON wc.cc_concepto = wcd.cc_concepto
                WHERE wcd.cc_detalle = ?";
        return $this->dao->consultaParams($sql, array((int) $cc_detalle));
    }

    /* Nombre del trámite para mostrar; si el concepto no está en el catálogo, lo indica con su número. */
    public static function nombreTramite($nombre, $cc_concepto)
    {
        $t = self::textoPortal($nombre);
        if ($t !== '') {
            return $t;
        }
        $n = trim((string) ($cc_concepto ?? ''));
        return $n !== '' ? 'Concepto N° ' . $n . ' (no está en el catálogo)' : 'Sin concepto';
    }

    /* Última fila de control CR y CN de un trámite (estado, detalle y fecha). */
    public function listarControl($cc_detalle)
    {
        $sql = "SELECT RTRIM(c.codigo) AS codigo,
                RTRIM(c.estado) AS estado,
                RTRIM(c.detalle) AS detalle,
                dbo.fc_fecha_hora(c.fecha_registro) AS fecha_text
                FROM tram_conceptos_detalle_control c
                WHERE c.id IN (SELECT MAX(x.id) FROM tram_conceptos_detalle_control x
                               WHERE x.cc_detalle = ? GROUP BY x.codigo)";
        $data = $this->dao->consultaParams($sql, array((int) $cc_detalle));
        $out = array();
        foreach ((is_array($data) ? $data : array()) as $r) {
            $out[strtoupper(trim((string) $r['codigo']))] = $r;
        }
        return $out;
    }

    /* Tras revisar la documentación, el consejo acepta (A) o rechaza (R) su parte:
       CR = Consejo Regional del colegiado, CN = Consejo Nacional. Lanza Exception si el SP lo rechaza. */
    public function controlPortal($cc_detalle, $codigo, $estado, $motivo, $usuario, $c_local)
    {
        return $this->dao->controlPortal($cc_detalle, $codigo, $estado, $motivo, $usuario, $c_local);
    }

    /* ¿El consejo de la sesión puede evaluar ese nivel? (la decisión final la valida el SP)
       CN: solo el Consejo Nacional ('28'). CR: solo el consejo del colegiado. */
    public static function puedeEvaluar($codigo, $c_local_sesion, $c_local_colegiado)
    {
        $s = trim((string) $c_local_sesion);
        if ($codigo === 'CN') {
            return $s === '28';
        }
        if ($codigo === 'CR') {
            return $s !== '' && $s === trim((string) $c_local_colegiado);
        }
        return false;
    }

    /* Texto del catálogo listo para escapar con htmlspecialchars:
       - quita entidades HTML guardadas (&oacute; &amp; ...) y etiquetas (<p>, <br>);
       - repara el UTF-8 doble (TRÃMITE -> TRÁMITE) solo si el resultado es UTF-8 válido. */
    public static function textoPortal($texto)
    {
        $t = (string) ($texto ?? '');
        for ($i = 0; $i < 2; $i++) {
            $t = html_entity_decode($t, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        $t = strip_tags($t);
        if (preg_match('/[\x{00C2}\x{00C3}][^\x{0000}-\x{007F}]/u', $t)) {
            $fix = @mb_convert_encoding($t, 'Windows-1252', 'UTF-8');
            if ($fix !== '' && substr_count($fix, '?') === substr_count($t, '?') && mb_check_encoding($fix, 'UTF-8')) {
                $t = $fix;
            }
        }
        if (!mb_check_encoding($t, 'UTF-8')) {
            $t = mb_convert_encoding($t, 'UTF-8', 'Windows-1252');
        }
        return trim(preg_replace('/\s+/u', ' ', $t));
    }

    /* Trámites con pago procesado (estado 3 o 4) cuyos archivos se deben verificar o copiar.
       $c_local = s_local(): '28' revisa todos; un Regional solo los de su consejo. */
    public function listarPortalArchivos($limite = 200, $c_local = '')
    {
        $limite = max(1, min(500, (int) $limite));
        $c_local = trim((string) $c_local);
        $sql = "SELECT TOP {$limite} wcd.cc_detalle, RTRIM(wcd.documento) AS documento, RTRIM(wcd.foto) AS foto
                FROM tram_conceptos_detalle wcd
                LEFT JOIN personas p ON p.c_persona = wcd.cc_persona
                WHERE wcd.estado_pago IN ('3', '4')";
        $params = array();
        if ($c_local !== '' && $c_local !== '28') {
            $sql .= " AND p.c_local = ?";
            $params[] = $c_local;
        }
        $sql .= " ORDER BY wcd.cc_detalle DESC";
        return $this->dao->consultaParams($sql, $params);
    }

}
