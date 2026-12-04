/* Trámites del portal del colegiado (tramite/tram_col_*) */

fn_buscarRegistro();

function fn_buscarRegistro() {
  var str = $("#frmBuscarRegistro").serialize();
  obtenerDatos("divListarRegistros", "tramite/tram_col_lista", str);
}

function fn_buscarRegistroDetalle(str) {
  obtenerDatos(modalContainerXl, "tramite/tram_col_lista_detalle", str, () =>
    modalRegistroXl.show(),
  );
}

/* Descarga los registros de PostgreSQL (estado_pago = 3) a SQL Server */
function fn_descargarPortal() {
  alertaMensaje([
    "¿Descargar los registros del portal?",
    "Se traerán los trámites con pago confirmado (estado 3) que aún no están en PEGASO, con su PDF (ficha + documento) y su foto.",
  ]).then(function (r) {
    if (!r.isConfirmed) return;
    swalProcesando("Descargando", "Consultando el portal del colegiado y copiando archivos. Puede tardar unos minutos...");
    ajax("tramite/tram_col_descargar")
      .then(function (d) {
        if (typeof d !== "object" || d === null) throw d;
        if (d.error) throw d.message;
        var avisos = Array.isArray(d.detalle) ? d.detalle : [];
        var html = $("<div>").text(d.message).html();
        if (avisos.length) {
          html +=
            '<ul class="text-start small mt-3 mb-0">' +
            avisos.map(function (a) { return "<li>" + $("<div>").text(a).html() + "</li>"; }).join("") +
            "</ul>";
        }
        var errores = d.archivos && d.archivos.errores > 0;
        Swal.fire({
          icon: errores || avisos.length ? "warning" : d.nuevos > 0 ? "success" : "info",
          title: "Descarga terminada",
          html: html,
          customClass: { confirmButton: "btn btn-primary" },
          buttonsStyling: false,
        });
        fn_buscarRegistro();
      })
      .catch(function (e) {
        swalError(e && e.responseText ? e.responseText : e);
      });
  });
}
/* Botones Aceptar / Rechazar del modal: el consejo evalúa la documentación (CR Regional, CN Nacional) */
function fn_controlTramite(btn) {
  var cc = $(btn).data("cc");
  var codigo = $(btn).data("codigo");
  var opc = $(btn).data("opc");
  var consejo = codigo === "CN" ? "el Consejo Nacional" : "el Consejo Regional";
  var pregunta;

  if (opc === "A") {
    pregunta = alertaMensaje(["¿Aceptar el trámite?", "La documentación quedará aceptada por " + consejo + "."]).then(function (r) {
      return r.isConfirmed ? "" : null;
    });
  } else {
    pregunta = Swal.fire({
      title: "Rechazar trámite",
      input: "textarea",
      inputLabel: "Motivo del rechazo",
      inputPlaceholder: "Escriba el motivo...",
      inputAttributes: { maxlength: 300 },
      icon: "warning",
      showCancelButton: true,
      confirmButtonText: "Rechazar",
      cancelButtonText: "Cancelar",
      customClass: { confirmButton: "btn btn-danger me-2", cancelButton: "btn btn-light" },
      buttonsStyling: false,
      inputValidator: function (v) {
        if (!v || v.trim().length < 5) return "Escriba el motivo (mínimo 5 caracteres).";
      },
    }).then(function (r) {
      return r.isConfirmed ? r.value.trim() : null;
    });
  }

  pregunta.then(function (motivo) {
    if (motivo === null) return;
    swalProcesando("Guardando", "Registrando la decisión de " + consejo + "...");
    ajax("tramite/tram_col_control_update", { cc_detalle: cc, codigo: codigo, estado: opc, motivo: motivo })
      .then(function (d) {
        if (typeof d !== "object" || d === null) throw d;
        if (d.error) throw d.message;
        /* Recarga el modal abierto y la lista */
        obtenerDatos(modalContainerXl, "tramite/tram_col_lista_detalle", { cc_detalle: cc }, function () {
          Swal.fire({ icon: "success", title: d.message, timer: 1800, showConfirmButton: false });
        });
        fn_buscarRegistro();
      })
      .catch(function (e) {
        swalError(e && e.responseText ? e.responseText : e);
      });
  });
}
