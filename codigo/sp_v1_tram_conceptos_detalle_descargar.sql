/* =====================================================================
   PEGASO2024 - Trámite: descarga del portal del colegiado
   Procedimiento: dbo.sp_v1_tram_conceptos_detalle_descargar  (versión 5)

   Qué hace:
     1. Lee de PostgreSQL (servidor vinculado POSTGRES_CEP,
        cep.tram_conceptos_detalle) solo lo que tiene estado_pago = 3.
        En PostgreSQL NO modifica nada (el cambio 3 -> 4 lo hace otro proceso).
     2. Inserta en dbo.tram_conceptos_detalle los cc_detalle que aún no
        existen (no duplica). Un Consejo Regional solo trae los de su consejo.
     3. Crea 2 filas de control por trámite (dbo.tram_conceptos_detalle_control),
        las dos PENDIENTES: CR = 'P' y CN = 'P'. Descargar no es aceptar:
        luego cada consejo revisa la documentación y acepta o rechaza
        (dbo.sp_v1_tram_conceptos_detalle_control):
          CR -> el Consejo Regional del colegiado
          CN -> el Consejo Nacional
     4. Devuelve las filas nuevas (cc_detalle, cc_persona, documento, foto)
        para que PEGASO copie el PDF y la foto.

   Versión 5: creditos pasa a DECIMAL(6,2), igual que en PostgreSQL
              (numeric(6,2)). Con DECIMAL(4,2) un valor >= 100 daba
              "Error de desbordamiento aritmético al convertir varchar a numeric"
              y se cancelaba toda la descarga.
   Versión 4: la descarga ya no acepta nada; CR y CN quedan en 'P'.

   Mejoras de la versión 3 (errores 7399 / 7350 / 468 de las pruebas):
     - La lectura de PostgreSQL va en SQL dinámico: SQL Server pide la
       descripción de columnas en cada ejecución (no al compilar) y el error,
       si ocurre, se puede capturar.
     - Si la lectura falla, se reintenta una vez después de 2 segundos.
     - Cada columna de PostgreSQL se lee con un tipo que el driver ODBC
       entiende (fechas como texto ISO, numeric como texto).
     - La tabla temporal se crea con tipos y COLLATE DATABASE_DEFAULT:
       se acaba el conflicto Modern_Spanish_CI_AS / SQL_Latin1_General.
     - Fechas convertidas con estilo 120 (no depende del idioma de la sesión).

   Lo llama: src/dao/dao_tram_conceptos_detalle.php -> descargarPortal()
   Compatible con SQL Server 2008 R2 y posteriores.
   ===================================================================== */

/* ---------------------------------------------------------------------
   PASO 0. DIAGNÓSTICO (solo lectura)
   --------------------------------------------------------------------- */
-- 0.1 Configuración del servidor vinculado
SELECT s.name, s.provider, s.data_source, s.is_rpc_out_enabled, s.is_data_access_enabled,
       s.lazy_schema_validation, s.connect_timeout, s.query_timeout
FROM sys.servers s
WHERE s.name = 'POSTGRES_CEP';

-- 0.2 Lectura de prueba: la misma consulta que usa el procedimiento
SELECT * FROM OPENQUERY(POSTGRES_CEP,
   'SELECT cc_detalle::int AS cc_detalle, cc_concepto::int AS cc_concepto,
           cc_persona::varchar(6) AS cc_persona, estado_pago::int AS estado_pago,
           to_char(fecha_vencimiento,   ''YYYY-MM-DD HH24:MI:SS'')::varchar(19) AS fecha_vencimiento,
           to_char(fecha_creacion,      ''YYYY-MM-DD HH24:MI:SS'')::varchar(19) AS fecha_creacion,
           to_char(fecha_actualizacion, ''YYYY-MM-DD HH24:MI:SS'')::varchar(19) AS fecha_actualizacion,
           denominacion::varchar(120) AS denominacion, cc_universidad::varchar(6) AS cc_universidad,
           to_char(fech_diploma, ''YYYY-MM-DD'')::varchar(10) AS fech_diploma,
           creditos::varchar(10) AS creditos, residentado::varchar(1) AS residentado,
           pago::varchar(100) AS pago, documento::varchar(100) AS documento, foto::varchar(100) AS foto
      FROM cep.tram_conceptos_detalle
     WHERE estado_pago = 3');

-- 0.3 Columnas de las tablas de SQL Server
SELECT TABLE_NAME, ORDINAL_POSITION, COLUMN_NAME, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH, IS_NULLABLE
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_NAME IN ('tram_conceptos_detalle', 'tram_conceptos_detalle_control')
ORDER BY TABLE_NAME, ORDINAL_POSITION;
GO

/* ---------------------------------------------------------------------
   PASO 0.4 (OPCIONAL, lo hace el DBA) — solo si el error 7399/7350 sigue
   con esta versión. Cambian la configuración del SERVIDOR, no los datos.
   ---------------------------------------------------------------------
   -- a) Driver ODBC dentro del proceso de SQL Server (recomendado para psqlODBC):
   EXEC master.dbo.sp_MSset_oledb_prop N'MSDASQL', N'AllowInProcess', 1;

   -- b) No validar el esquema remoto al compilar:
   EXEC master.dbo.sp_serveroption @server = N'POSTGRES_CEP', @optname = N'lazy schema validation', @optvalue = N'true';

   -- c) Tiempo de espera de la consulta remota (segundos):
   EXEC master.dbo.sp_serveroption @server = N'POSTGRES_CEP', @optname = N'query timeout', @optvalue = N'120';
   --------------------------------------------------------------------- */

/* ---------------------------------------------------------------------
   PASO 1. RESPALDO de la versión actual (copiar el resultado a un .sql)
   --------------------------------------------------------------------- */
IF OBJECT_ID('dbo.sp_v1_tram_conceptos_detalle_descargar', 'P') IS NOT NULL
    EXEC sp_helptext 'dbo.sp_v1_tram_conceptos_detalle_descargar';
GO

/* ---------------------------------------------------------------------
   PASO 1B. AMPLIAR LA COLUMNA creditos A DECIMAL(6,2)  (versión 5)
   Solo si hoy es más chica. No borra datos: amplía el rango y todos los
   valores actuales caben. Ejecutar primero el SELECT para ver el tipo actual.
   --------------------------------------------------------------------- */
SELECT DATA_TYPE, NUMERIC_PRECISION, NUMERIC_SCALE, IS_NULLABLE
FROM INFORMATION_SCHEMA.COLUMNS
WHERE TABLE_SCHEMA = 'dbo' AND TABLE_NAME = 'tram_conceptos_detalle' AND COLUMN_NAME = 'creditos';

-- Los créditos que llegan del portal se ven en la columna creditos del PASO 0.2.
GO

IF EXISTS (SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS
           WHERE TABLE_SCHEMA = 'dbo' AND TABLE_NAME = 'tram_conceptos_detalle' AND COLUMN_NAME = 'creditos'
             AND DATA_TYPE IN ('decimal', 'numeric')
             AND (NUMERIC_PRECISION - NUMERIC_SCALE) < 4)
    ALTER TABLE dbo.tram_conceptos_detalle ALTER COLUMN creditos DECIMAL(6, 2) NULL;
GO

/* ---------------------------------------------------------------------
   PASO 2. CREAR / REEMPLAZAR EL PROCEDIMIENTO
   --------------------------------------------------------------------- */
IF OBJECT_ID('dbo.sp_v1_tram_conceptos_detalle_descargar', 'P') IS NULL
    EXEC ('CREATE PROCEDURE dbo.sp_v1_tram_conceptos_detalle_descargar AS RETURN 0');
GO

ALTER PROCEDURE dbo.sp_v1_tram_conceptos_detalle_descargar
    @usuario VARCHAR(20) = '',   -- s_usuario(): quién descarga (se guarda en el detalle)
    @c_local CHAR(2)     = ''    -- s_local(): '28' = Consejo Nacional, otro = Consejo Regional
AS
BEGIN
    SET NOCOUNT ON;
    SET XACT_ABORT ON;

    DECLARE @msg       NVARCHAR(2000),
            @es_cn     BIT,
            @texto     VARCHAR(200),
            @sql       NVARCHAR(MAX),
            @intento   INT;

    SET @usuario = LTRIM(RTRIM(ISNULL(@usuario, '')));
    SET @c_local = LTRIM(RTRIM(ISNULL(@c_local, '')));

    BEGIN TRY
        IF @usuario = '' RAISERROR('No se recibió el usuario.', 16, 1);
        IF @c_local = '' RAISERROR('No se recibió el consejo.', 16, 1);

        SET @es_cn     = CASE WHEN @c_local = '28' THEN 1 ELSE 0 END;
        SET @texto     = 'Descargado del portal por ' + @usuario
                       + CASE WHEN @es_cn = 1 THEN ' (Consejo Nacional)'
                              ELSE ' (Consejo Regional ' + @c_local + ')' END;

        /* 1. Tabla temporal con tipos fijos y la intercalación de esta base */
        CREATE TABLE #pg (
            cc_detalle          INT          NOT NULL,
            cc_concepto         INT          NULL,
            cc_persona          CHAR(6)      COLLATE DATABASE_DEFAULT NULL,
            estado_pago         INT          NULL,
            fecha_vencimiento   VARCHAR(19)  COLLATE DATABASE_DEFAULT NULL,
            fecha_creacion      VARCHAR(19)  COLLATE DATABASE_DEFAULT NULL,
            fecha_actualizacion VARCHAR(19)  COLLATE DATABASE_DEFAULT NULL,
            denominacion        VARCHAR(120) COLLATE DATABASE_DEFAULT NULL,
            cc_universidad      CHAR(6)      COLLATE DATABASE_DEFAULT NULL,
            fech_diploma        VARCHAR(10)  COLLATE DATABASE_DEFAULT NULL,
            creditos            VARCHAR(10)  COLLATE DATABASE_DEFAULT NULL,
            residentado         CHAR(1)      COLLATE DATABASE_DEFAULT NULL,
            pago                VARCHAR(100) COLLATE DATABASE_DEFAULT NULL,
            documento           VARCHAR(100) COLLATE DATABASE_DEFAULT NULL,
            foto                VARCHAR(100) COLLATE DATABASE_DEFAULT NULL
        );

        /* 2. Leer PostgreSQL (SQL dinámico, fuera de transacción, con 1 reintento) */
        SET @sql = N'INSERT INTO #pg (cc_detalle, cc_concepto, cc_persona, estado_pago,
                         fecha_vencimiento, fecha_creacion, fecha_actualizacion, denominacion,
                         cc_universidad, fech_diploma, creditos, residentado, pago, documento, foto)
            SELECT cc_detalle, cc_concepto, cc_persona, estado_pago,
                   fecha_vencimiento, fecha_creacion, fecha_actualizacion, denominacion,
                   cc_universidad, fech_diploma, creditos, residentado, pago, documento, foto
            FROM OPENQUERY(POSTGRES_CEP,
               ''SELECT cc_detalle::int AS cc_detalle, cc_concepto::int AS cc_concepto,
                        cc_persona::varchar(6) AS cc_persona, estado_pago::int AS estado_pago,
                        to_char(fecha_vencimiento,   ''''YYYY-MM-DD HH24:MI:SS'''')::varchar(19) AS fecha_vencimiento,
                        to_char(fecha_creacion,      ''''YYYY-MM-DD HH24:MI:SS'''')::varchar(19) AS fecha_creacion,
                        to_char(fecha_actualizacion, ''''YYYY-MM-DD HH24:MI:SS'''')::varchar(19) AS fecha_actualizacion,
                        denominacion::varchar(120) AS denominacion, cc_universidad::varchar(6) AS cc_universidad,
                        to_char(fech_diploma, ''''YYYY-MM-DD'''')::varchar(10) AS fech_diploma,
                        creditos::varchar(10) AS creditos, residentado::varchar(1) AS residentado,
                        pago::varchar(100) AS pago, documento::varchar(100) AS documento, foto::varchar(100) AS foto
                   FROM cep.tram_conceptos_detalle
                  WHERE estado_pago = 3'');';

        SET @intento = 1;
        WHILE @intento <= 2
        BEGIN
            BEGIN TRY
                DELETE FROM #pg;
                EXEC (@sql);
                BREAK;
            END TRY
            BEGIN CATCH
                IF @intento >= 2
                BEGIN
                    SET @msg = N'No se pudo leer el portal del colegiado (PostgreSQL). Intente nuevamente en unos minutos. Detalle: '
                             + ERROR_MESSAGE();
                    RAISERROR('%s', 16, 1, @msg);   -- '%s': el mensaje puede traer % sin romper RAISERROR
                END
                WAITFOR DELAY '00:00:02';
                SET @intento = @intento + 1;
            END CATCH
        END

        /* 3. Solo los que faltan en SQL Server; el Regional solo los de su consejo */
        SELECT pg.*
        INTO #nuevos
        FROM #pg pg
        WHERE NOT EXISTS (SELECT 1 FROM dbo.tram_conceptos_detalle d WHERE d.cc_detalle = pg.cc_detalle)
          AND (@es_cn = 1
               OR EXISTS (SELECT 1 FROM dbo.personas p
                          WHERE p.c_persona = pg.cc_persona
                            AND p.c_local = @c_local));

        /* 4. Grabar (todo o nada) */
        BEGIN TRAN;

        INSERT INTO dbo.tram_conceptos_detalle
            (cc_detalle, cc_concepto, cc_persona, estado_pago, fecha_vencimiento,
             fecha_creacion, fecha_actualizacion, denominacion, cc_universidad,
             fech_diploma, creditos, residentado, pago, documento, foto)
        SELECT n.cc_detalle,
               n.cc_concepto,
               n.cc_persona,
               n.estado_pago,
               CONVERT(DATETIME, NULLIF(n.fecha_vencimiento, ''), 120),
               CONVERT(DATETIME, NULLIF(n.fecha_creacion, ''), 120),
               CONVERT(DATETIME, NULLIF(n.fecha_actualizacion, ''), 120),
               n.denominacion,
               n.cc_universidad,
               CONVERT(DATETIME, NULLIF(n.fech_diploma, ''), 120),
               CAST(NULLIF(n.creditos, '') AS DECIMAL(6, 2)),   -- v5: igual que PostgreSQL numeric(6,2)
               n.residentado,
               n.pago,
               n.documento,
               n.foto
        FROM #nuevos n;

        -- Control: fila CR pendiente (la evalúa el Consejo Regional del colegiado)
        INSERT INTO dbo.tram_conceptos_detalle_control
            (cc_detalle, usuario, fecha_registro, cc_persona, codigo, estado, detalle)
        SELECT n.cc_detalle, NULL, GETDATE(), n.cc_persona, 'CR', 'P',
               @texto + '. Pendiente de revisión del Consejo Regional.'
        FROM #nuevos n;

        -- Control: fila CN pendiente (la evalúa el Consejo Nacional)
        INSERT INTO dbo.tram_conceptos_detalle_control
            (cc_detalle, usuario, fecha_registro, cc_persona, codigo, estado, detalle)
        SELECT n.cc_detalle, NULL, GETDATE(), n.cc_persona, 'CN', 'P',
               'Pendiente de revisión del Consejo Nacional.'
        FROM #nuevos n;

        COMMIT;

        /* 5. Respuesta para PHP: las filas nuevas */
        SELECT n.cc_detalle, n.cc_persona, n.documento, n.foto
        FROM #nuevos n
        ORDER BY n.cc_detalle;
    END TRY
    BEGIN CATCH
        IF @@TRANCOUNT > 0 ROLLBACK;
        SET @msg = ERROR_MESSAGE();
        RAISERROR('%s', 16, 1, @msg);   -- '%s': el mensaje puede traer % sin romper RAISERROR
    END CATCH
END
GO

/* ---------------------------------------------------------------------
   PASO 3. PRUEBA
   No usar BEGIN TRAN ... ROLLBACK alrededor: leer el servidor vinculado
   con una transacción abierta exige MSDTC. Esta ejecución es REAL.
   ---------------------------------------------------------------------
   EXEC dbo.sp_v1_tram_conceptos_detalle_descargar 'C28001', '28';   -- 1ra vez: devuelve las filas nuevas
   EXEC dbo.sp_v1_tram_conceptos_detalle_descargar 'C28001', '28';   -- 2da vez: 0 filas (no duplica)

   SELECT TOP 20 * FROM dbo.tram_conceptos_detalle ORDER BY cc_detalle DESC;
   SELECT TOP 20 * FROM dbo.tram_conceptos_detalle_control ORDER BY id DESC;     -- 2 filas (CR y CN) por trámite

   REVERSIÓN: ejecutar el código guardado en el PASO 1, o
              DROP PROCEDURE dbo.sp_v1_tram_conceptos_detalle_descargar;
   --------------------------------------------------------------------- */
