/* =====================================================================
   PEGASO2024 - Trámite: portal del colegiado
   Procedimiento: dbo.sp_v1_tram_conceptos_detalle_control  (versión 2)

   Qué hace:
     Después de revisar la documentación, un consejo ACEPTA (A) o
     RECHAZA (R) su parte del trámite. La descarga deja las dos en 'P':
       CR -> lo resuelve el Consejo Regional del colegiado
             (s_local() = personas.c_local del colegiado)
       CN -> lo resuelve el Consejo Nacional (s_local() = '28')
     - No modifica la fila anterior: inserta una fila nueva en
       dbo.tram_conceptos_detalle_control con el mismo codigo; así queda
       el historial. La pantalla toma siempre la última fila (MAX id).
     - Solo actúa si la última fila de ese codigo está en 'P'. Bloquea
       la fila con UPDLOCK: si dos personas pulsan a la vez, solo una graba.
     - Rechazar exige motivo.
     - No toca tram_conceptos_detalle ni PostgreSQL.

   Lo llama: src/dao/dao_tram_conceptos_detalle.php -> controlPortal()
   Compatible con SQL Server 2008 R2 y posteriores.
   ===================================================================== */

/* ---------------------------------------------------------------------
   PASO 0. DIAGNÓSTICO (solo lectura)
   --------------------------------------------------------------------- */
SELECT COLUMN_NAME, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH, IS_NULLABLE
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_NAME = 'tram_conceptos_detalle_control'
ORDER BY ORDINAL_POSITION;
GO

/* ---------------------------------------------------------------------
   PASO 1. CREAR / REEMPLAZAR EL PROCEDIMIENTO
   --------------------------------------------------------------------- */
IF OBJECT_ID('dbo.sp_v1_tram_conceptos_detalle_control', 'P') IS NULL
    EXEC ('CREATE PROCEDURE dbo.sp_v1_tram_conceptos_detalle_control AS RETURN 0');
GO

ALTER PROCEDURE dbo.sp_v1_tram_conceptos_detalle_control
    @cc_detalle INT,
    @codigo     CHAR(2),               -- 'CR' Consejo Regional, 'CN' Consejo Nacional
    @estado     CHAR(1),               -- 'A' aceptar, 'R' rechazar
    @motivo     VARCHAR(300) = '',     -- obligatorio al rechazar
    @usuario    VARCHAR(20)  = '',     -- s_usuario()
    @c_local    CHAR(2)      = ''      -- s_local() de quien evalúa
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;

    DECLARE @msg         NVARCHAR(2000),
            @actual      CHAR(1),
            @cc_persona  CHAR(6),
            @local_coleg CHAR(2),
            @consejo     VARCHAR(40),
            @texto       VARCHAR(500),
            @max         INT,
            @accion      VARCHAR(20);

    SET @codigo  = UPPER(LTRIM(RTRIM(ISNULL(@codigo, ''))));
    SET @estado  = UPPER(LTRIM(RTRIM(ISNULL(@estado, ''))));
    SET @motivo  = LTRIM(RTRIM(ISNULL(@motivo, '')));
    SET @usuario = LTRIM(RTRIM(ISNULL(@usuario, '')));
    SET @c_local = LTRIM(RTRIM(ISNULL(@c_local, '')));

    BEGIN TRY
        IF ISNULL(@cc_detalle, 0) <= 0        RAISERROR('Trámite no válido.', 16, 1);
        IF @codigo NOT IN ('CR', 'CN')        RAISERROR('Nivel de revisión no válido.', 16, 1);
        IF @estado NOT IN ('A', 'R')          RAISERROR('Acción no válida.', 16, 1);
        IF @usuario = ''                      RAISERROR('No se recibió el usuario.', 16, 1);
        IF @c_local = ''                      RAISERROR('No se recibió el consejo.', 16, 1);
        IF @estado = 'R' AND LEN(@motivo) < 5 RAISERROR('Escriba el motivo del rechazo (mínimo 5 caracteres).', 16, 1);

        /* ¿Quién puede resolver? */
        SELECT @local_coleg = RTRIM(p.c_local)
        FROM dbo.tram_conceptos_detalle d
        INNER JOIN dbo.personas p ON p.c_persona = d.cc_persona
        WHERE d.cc_detalle = @cc_detalle;

        IF @codigo = 'CN' AND @c_local <> '28'
            RAISERROR('Solo el Consejo Nacional puede evaluar esta parte del trámite.', 16, 1);
        IF @codigo = 'CR' AND (@local_coleg IS NULL OR @local_coleg <> @c_local)
            RAISERROR('Solo el Consejo Regional del colegiado puede evaluar esta parte del trámite.', 16, 1);

        SET @consejo = CASE WHEN @codigo = 'CN' THEN 'el Consejo Nacional'
                            ELSE 'el Consejo Regional ' + @c_local END;
        SET @texto = CASE WHEN @estado = 'A'
                          THEN 'Aceptado por ' + @consejo + ' (' + @usuario + ')'
                               + CASE WHEN @motivo <> '' THEN '. ' + @motivo ELSE '.' END
                          ELSE 'Rechazado por ' + @consejo + ' (' + @usuario + '). Motivo: ' + @motivo
                     END;

        /* Recortar al tamaño real de la columna detalle (evita "String or binary data would be truncated") */
        SELECT @max = CHARACTER_MAXIMUM_LENGTH
        FROM INFORMATION_SCHEMA.COLUMNS
        WHERE TABLE_SCHEMA = 'dbo' AND TABLE_NAME = 'tram_conceptos_detalle_control' AND COLUMN_NAME = 'detalle';
        IF @max > 0 SET @texto = LEFT(@texto, @max);

        BEGIN TRAN;

        SELECT TOP 1 @actual = c.estado, @cc_persona = c.cc_persona
        FROM dbo.tram_conceptos_detalle_control c WITH (UPDLOCK, HOLDLOCK)
        WHERE c.cc_detalle = @cc_detalle AND c.codigo = @codigo
        ORDER BY c.id DESC;

        IF @actual IS NULL
            RAISERROR('El trámite no tiene esa fila de control.', 16, 1);
        IF @actual <> 'P'
        BEGIN
            SET @accion = CASE WHEN @actual = 'A' THEN 'aceptado' WHEN @actual = 'R' THEN 'rechazado' ELSE 'procesado' END;
            RAISERROR('Esta parte del trámite ya fue %s.', 16, 1, @accion);
        END

        -- usuario es varchar(5): se guarda el nivel (CR/CN); el usuario real va en detalle
        INSERT INTO dbo.tram_conceptos_detalle_control
            (cc_detalle, usuario, fecha_registro, cc_persona, codigo, estado, detalle)
        VALUES
            (@cc_detalle, @codigo, GETDATE(), @cc_persona, @codigo, @estado, @texto);

        COMMIT;

        SELECT @cc_detalle AS cc_detalle, @codigo AS codigo, @estado AS estado;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0 ROLLBACK;
        SET @msg = ERROR_MESSAGE();
        RAISERROR('%s', 16, 1, @msg);
    END CATCH
END
GO

/* ---------------------------------------------------------------------
   PASO 2 (OPCIONAL, REVISAR ANTES). Trámites ya descargados con la versión 3
   del SP de descarga: su CR (y a veces su CN) quedó en 'A' sin que nadie
   lo evaluara. Esto NO modifica ni borra filas: agrega una fila 'P' nueva
   (pasa a ser la última) solo donde la última fila es la aceptación
   automática de la descarga. Ejecutar primero el SELECT y revisar.
   ---------------------------------------------------------------------
   SELECT c.cc_detalle, c.codigo, c.estado, c.detalle, c.fecha_registro
   FROM dbo.tram_conceptos_detalle_control c
   WHERE c.estado = 'A'
     AND c.detalle LIKE 'Descargado del portal por %'
     AND c.id = (SELECT MAX(x.id) FROM dbo.tram_conceptos_detalle_control x
                 WHERE x.cc_detalle = c.cc_detalle AND x.codigo = c.codigo);

   INSERT INTO dbo.tram_conceptos_detalle_control
       (cc_detalle, usuario, fecha_registro, cc_persona, codigo, estado, detalle)
   SELECT c.cc_detalle, NULL, GETDATE(), c.cc_persona, c.codigo, 'P',
          'Devuelto a pendiente: la descarga no equivale a aceptación.'
   FROM dbo.tram_conceptos_detalle_control c
   WHERE c.estado = 'A'
     AND c.detalle LIKE 'Descargado del portal por %'
     AND c.id = (SELECT MAX(x.id) FROM dbo.tram_conceptos_detalle_control x
                 WHERE x.cc_detalle = c.cc_detalle AND x.codigo = c.codigo);
   --------------------------------------------------------------------- */

/* ---------------------------------------------------------------------
   PASO 3. PRUEBA (es REAL: graba una fila; usar un trámite de prueba)
   ---------------------------------------------------------------------
   -- Última fila de control por trámite y nivel:
   SELECT c.cc_detalle, c.codigo, c.id, c.estado, c.detalle
   FROM dbo.tram_conceptos_detalle_control c
   WHERE c.id = (SELECT MAX(x.id) FROM dbo.tram_conceptos_detalle_control x
                 WHERE x.cc_detalle = c.cc_detalle AND x.codigo = c.codigo)
   ORDER BY c.cc_detalle DESC, c.codigo;

   EXEC dbo.sp_v1_tram_conceptos_detalle_control 123, 'CR', 'A', '', 'C15001', '15';      -- Regional del colegiado acepta
   EXEC dbo.sp_v1_tram_conceptos_detalle_control 123, 'CN', 'R', 'Falta DNI', 'C28001', '28'; -- Nacional rechaza
   EXEC dbo.sp_v1_tram_conceptos_detalle_control 123, 'CN', 'A', '', 'C28001', '28';      -- error: ya fue rechazado

   REVERSIÓN: DROP PROCEDURE dbo.sp_v1_tram_conceptos_detalle_control;
   --------------------------------------------------------------------- */
