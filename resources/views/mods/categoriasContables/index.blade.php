<style>
    .cc-step {
        border-left: 3px solid #3276b1;
        padding-left: 12px;
        margin-bottom: 20px;
    }
    .cc-step-title {
        font-size: 15px;
        font-weight: 600;
        color: #3276b1;
        margin: 0 0 12px 0;
    }
    .cc-step-num {
        display: inline-block;
        width: 22px;
        height: 22px;
        line-height: 22px;
        text-align: center;
        border-radius: 50%;
        background: #3276b1;
        color: #fff;
        font-size: 12px;
        margin-right: 6px;
    }
    .cc-stat-card {
        text-align: center;
        padding: 14px 10px;
        border-radius: 4px;
        border: 1px solid #ddd;
        background: #fafafa;
    }
    .cc-stat-card .cc-stat-value {
        font-size: 28px;
        font-weight: 700;
        line-height: 1.1;
    }
    .cc-stat-card .cc-stat-label {
        font-size: 12px;
        color: #777;
        text-transform: uppercase;
        margin-top: 4px;
    }
    .cc-stat-total .cc-stat-value { color: #3276b1; }
    .cc-stat-ok .cc-stat-value { color: #739e73; }
    .cc-stat-pending .cc-stat-value { color: #c79121; }
    .cc-codigo-anterior {
        color: #999;
        font-family: monospace;
    }
    .cc-codigo-mm {
        color: #739e73;
        font-weight: 700;
        font-family: monospace;
    }
    .cc-codigo-flecha {
        color: #bbb;
        margin: 0 6px;
    }
    .cc-row-completo { background-color: #f0f7f0 !important; }
    .cc-row-pendiente { background-color: #fdf8ee !important; }
    .cc-empty-state {
        text-align: center;
        padding: 30px 15px;
        color: #888;
    }
    .cc-empty-state i {
        font-size: 36px;
        display: block;
        margin-bottom: 10px;
        color: #ccc;
    }
    .cc-detalle-tecnico {
        font-size: 12px;
        color: #666;
    }
    .cc-detalle-tecnico span {
        display: inline-block;
        margin-right: 12px;
    }
    .cc-help-text {
        font-size: 12px;
        color: #888;
        margin-top: 6px;
    }
    .cc-verificacion-rapida {
        margin-top: 12px;
    }
    .cc-input-sm {
        height: 28px;
        padding: 2px 6px;
        font-size: 12px;
    }
    .cc-select-sm {
        height: 28px;
        padding: 2px 4px;
        font-size: 12px;
        max-width: 100%;
    }
    .cc-col-accion { min-width: 150px; }
    .cc-col-cuenta { min-width: 110px; }
</style>

<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-18">
        <h1 class="page-title txt-color-blueDark">
            <i class="fa fa-globe fa-fw "></i>
            {!! ucfirst($title) !!} @if(isset($description)) <span> > {!! $description !!}</span>@endif
        </h1>
    </div>
</div>

<section id="widget-grid" class="">
    <div class="row">
        <article class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
            <div class="jarviswidget jarviswidget-color-blueDark" id="wid-id-0" data-widget-editbutton="false">
                <header>
                    <span class="widget-icon"> <i class="fa fa-globe"></i> </span>
                    <h2>Habilitación multimoneda en categorías contables</h2>
                </header>
                <div>
                    <div class="jarviswidget-editbox"></div>
                    <div class="widget-body">

                        <div class="cc-step">
                            <h3 class="cc-step-title">
                                <span class="cc-step-num">1</span> Consultar código contable
                            </h3>
                            <form id="formVerificarCodigoContable" class="smart-form" novalidate="novalidate">
                                {{ csrf_field() }}
                                <fieldset>
                                    <div class="row">
                                        <section class="col col-4">
                                            <label class="label" for="codigo_contable">Código contable</label>
                                            <label class="input">
                                                <input type="text" name="codigo_contable" id="codigo_contable" maxlength="50" placeholder="Ej. 55101103" required />
                                            </label>
                                            <div class="form-invalid-msg text-danger" id="validation-codigo_contable"></div>
                                            <p class="cc-help-text">
                                                Ingrese la cuenta contable existente en FitBank. El sistema localizará las categorías vinculadas en 12-3001 para reemplazar la cuenta, parametrizar MM o ambas acciones.
                                            </p>
                                        </section>
                                        <section class="col col-8">
                                            <label class="label">&nbsp;</label>
                                            <div>
                                                <button type="button" class="btn btn-success" id="btnDiagnosticarMultimoneda">
                                                    <i class="fa fa-stethoscope" aria-hidden="true"></i>
                                                    Diagnosticar
                                                </button>
                                                <a href="javascript:void(0);" id="toggleVerificacionRapida" class="btn btn-link btn-sm">
                                                    <i class="fa fa-search"></i> Verificación rápida
                                                </a>
                                            </div>
                                        </section>
                                    </div>
                                </fieldset>
                            </form>
                            <div id="panelVerificacionRapida" class="cc-verificacion-rapida" style="display: none;">
                                <button type="button" class="btn btn-default btn-sm" id="btnVerificarCodigoContable">
                                    <i class="fa fa-search" aria-hidden="true"></i>
                                    Verificar existencia en core
                                </button>
                                <div id="resultadoCodigoContable" style="display: none; margin-top: 1em;">
                                    <div class="alert" id="alertCodigoContable"></div>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-striped table-condensed" id="tablaCodigoContable" style="display: none;">
                                            <thead>
                                                <tr>
                                                    <th>Código contable</th>
                                                    <th>Categoría</th>
                                                    <th>Descripción</th>
                                                    <th>Grupo balance</th>
                                                </tr>
                                            </thead>
                                            <tbody id="bodyVerificacion"></tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr class="simple" />

                        <div class="cc-step">
                            <h3 class="cc-step-title">
                                <span class="cc-step-num">2</span> Resultado del diagnóstico
                            </h3>

                            <div id="emptyStateDiagnostico" class="cc-empty-state">
                                <i class="fa fa-table"></i>
                                Ingrese un código contable y pulse <strong>Diagnosticar</strong> para ver las categorías vinculadas y su estado multimoneda.
                            </div>

                            <div id="resultadoDiagnostico" style="display: none;">
                                <div class="alert" id="alertDiagnostico"></div>

                                <div id="resumenDiagnostico" class="row" style="display: none; margin-bottom: 15px;">
                                    <div class="col-sm-4">
                                        <div class="cc-stat-card cc-stat-total">
                                            <div class="cc-stat-value" id="stat-total">0</div>
                                            <div class="cc-stat-label">Total categorías</div>
                                        </div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="cc-stat-card cc-stat-ok">
                                            <div class="cc-stat-value" id="stat-completos">0</div>
                                            <div class="cc-stat-label">Completas</div>
                                        </div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="cc-stat-card cc-stat-pending">
                                            <div class="cc-stat-value" id="stat-pendientes">0</div>
                                            <div class="cc-stat-label">Pendientes</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped" id="tablaDiagnostico" style="display: none;">
                                        <thead>
                                            <tr>
                                                <th style="width: 36px;">
                                                    <input type="checkbox" id="checkAllDiagnostico" title="Seleccionar pendientes" />
                                                </th>
                                                <th>Categoría</th>
                                                <th>Cuenta existente</th>
                                                <th class="cc-col-accion">Acción</th>
                                                <th class="cc-col-cuenta">Cuenta nueva</th>
                                                <th>Estado</th>
                                                <th style="width: 50px;"></th>
                                            </tr>
                                        </thead>
                                        <tbody id="bodyDiagnostico"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <hr class="simple" />

                        <div class="cc-step">
                            <h3 class="cc-step-title">
                                <span class="cc-step-num">3</span> Habilitar multimoneda
                            </h3>
                            <p class="cc-help-text" style="margin-bottom: 12px;">
                                Seleccione las categorías, defina la acción por fila y confirme. Las filas ya habilitadas también pueden modificarse (reemplazo, MM o ambas). La variable <strong>mm</strong> resuelve la moneda en runtime: 12-3001 (cuenta/comando) y 00-0307 (tipo saldo y código MM).
                            </p>
                            <button type="button" class="btn btn-warning" id="btnHabilitarMultimoneda" disabled="disabled">
                                <i class="fa fa-check-circle" aria-hidden="true"></i>
                                Aplicar cambios seleccionados
                            </button>
                        </div>

                    </div>
                </div>
            </div>
        </article>
    </div>
</section>

<div class="modal fade modal-primary" id="modalEstatusHabilitacion" tabindex="-1" role="dialog"
     aria-labelledby="modalEstatusHabilitacionLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
                <h4 class="modal-title" id="modalEstatusHabilitacionLabel">
                    <i class="fa fa-cog fa-spin" id="iconoEstatusHabilitacion"></i>
                    Habilitación multimoneda
                </h4>
            </div>
            <div class="modal-body">
                <div id="estatusProcesando" class="alert alert-info text-center">
                    <i class="fa fa-spinner fa-spin"></i>
                    Procesando categorías en FitBank, por favor espere...
                </div>
                <div id="estatusResultado" style="display: none;"></div>
            </div>
            <div class="modal-footer" id="footerEstatusHabilitacion" style="display: none;">
                <button type="button" class="btn btn-primary" data-dismiss="modal">
                    <i class="fa fa-check"></i> Cerrar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    pageSetUp();

    var pagefunction = function () {
        var ultimoDiagnostico = null;

        function getCodigoContable() {
            return $("#codigo_contable").val().trim();
        }

        function escapeHtml(text) {
            if (!text) {
                return "";
            }
            return String(text)
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;");
        }

        function resetResultadoVerificacion() {
            $("#resultadoCodigoContable").hide();
            $("#tablaCodigoContable").hide();
            $("#bodyVerificacion").empty();
            $("#alertCodigoContable").removeClass("alert-success alert-danger alert-warning").empty();
        }

        function actualizarBotonHabilitarMultimoneda() {
            var hayFilas = $("#bodyDiagnostico tr.cc-fila-operacion").length > 0;
            $("#btnHabilitarMultimoneda").prop("disabled", !hayFilas);
        }

        function resetResultadoDiagnostico() {
            ultimoDiagnostico = null;
            $("#btnHabilitarMultimoneda").prop("disabled", true);
            $("#checkAllDiagnostico").prop("checked", false);
            $("#resultadoDiagnostico").hide();
            $("#emptyStateDiagnostico").show();
            $("#tablaDiagnostico").hide();
            $("#resumenDiagnostico").hide();
            $("#alertDiagnostico").removeClass("alert-success alert-danger alert-warning alert-info").empty();
            $("#bodyDiagnostico").empty();
        }

        function estadoLabel(estado, incluirAyudaCompleto) {
            if (estado === "COMPLETO") {
                var html = "<span class='label label-success'><i class='fa fa-check'></i> COMPLETO</span>";
                if (incluirAyudaCompleto) {
                    html += "<br/><small class='text-muted cc-estado-ayuda'>Seleccione para modificar</small>";
                }
                return html;
            }
            if (estado === "PENDIENTE" || estado === "PENDIENTE_0307") {
                return "<span class='label label-warning'><i class='fa fa-clock-o'></i> PENDIENTE</span>";
            }
            return "<span class='label label-default'>" + escapeHtml(estado) + "</span>";
        }

        function accionSelectHtml(fila, index) {
            var accion = fila.accion_sugerida || "solo_mm";
            var options = [
                { value: "solo_mm", label: "Solo MM" },
                { value: "solo_reemplazo", label: "Solo reemplazo" },
                { value: "reemplazo_mm", label: "Reemplazo + MM" }
            ];
            var html = "<select class='form-control cc-select-sm cc-accion' data-index='" + index + "'>";
            $.each(options, function (_, opt) {
                var selected = opt.value === accion ? " selected='selected'" : "";
                html += "<option value='" + opt.value + "'" + selected + ">" + opt.label + "</option>";
            });
            html += "</select>";
            return html;
        }

        function toggleCamposAccion($row) {
            var accion = $row.find(".cc-accion").val();
            var $cuentaNueva = $row.find(".cc-cuenta-nueva");

            $cuentaNueva.prop("disabled", accion === "solo_mm");
        }

        function codigoMmHtml(codigoActual, codigoMm) {
            if (!codigoActual && !codigoMm) {
                return "-";
            }
            return (
                "<span class='cc-codigo-anterior'>" + escapeHtml(codigoActual || "-") + "</span>" +
                "<i class='fa fa-long-arrow-right cc-codigo-flecha'></i>" +
                "<span class='cc-codigo-mm'>" + escapeHtml(codigoMm || "-") + "</span>"
            );
        }

        function filaClaseEstado(estado) {
            if (estado === "COMPLETO") {
                return "cc-row-completo";
            }
            if (estado === "PENDIENTE" || estado === "PENDIENTE_0307") {
                return "cc-row-pendiente";
            }
            return "";
        }

        function detalleTecnicoHtml(fila) {
            var pendientesTexto = (fila.pendientes && fila.pendientes.length)
                ? fila.pendientes.join(", ")
                : "-";

            return (
                "<div class='cc-detalle-tecnico'>" +
                "<span><strong>Descripción:</strong> " + escapeHtml(fila.descripcion || "-") + "</span>" +
                "<span><strong>Grupo:</strong> " + escapeHtml(fila.grupo_balance || "-") + "</span>" +
                "<span><strong>Comando MM:</strong> " + escapeHtml(fila.comando_cuenta_automatica || "-") + "</span>" +
                "<span><strong>Código MM propuesto:</strong> " + escapeHtml(fila.codigo_mm_propuesto || "-") + "</span>" +
                "<span><strong>Subsistema:</strong> " + escapeHtml(fila.subsistema || "-") + "</span>" +
                "<span><strong>Tipo saldo:</strong> " + escapeHtml(fila.tipo_saldo || "-") + "</span>" +
                "<span><strong>Estructura:</strong> " + escapeHtml(fila.estructura_cuenta || fila.estructura_cuenta_3001 || "-") + "</span>" +
                "<span><strong>Pendientes:</strong> " + escapeHtml(pendientesTexto) + "</span>" +
                "</div>"
            );
        }

        function mostrarExitoVerificacion(res) {
            resetResultadoVerificacion();
            var categorias = res.categorias || (res.data ? [res.data] : []);
            var total = res.total || categorias.length;

            $("#resultadoCodigoContable").show();
            $("#alertCodigoContable")
                .addClass("alert-success")
                .html(
                    "<i class='fa fa-check'></i> El código contable existe en el core. " +
                    "<strong>" + total + "</strong> categoría(s) vinculada(s)."
                );

            $.each(categorias, function (_, item) {
                $("#bodyVerificacion").append(
                    "<tr>" +
                    "<td>" + escapeHtml(item.CODIGOCONTABLE || "-") + "</td>" +
                    "<td><strong>" + escapeHtml(item.CATEGORIA || "-") + "</strong></td>" +
                    "<td>" + escapeHtml(item.DESCRIPCION || "-") + "</td>" +
                    "<td>" + escapeHtml(item.CGRUPOBALANCE || "-") + "</td>" +
                    "</tr>"
                );
            });

            $("#tablaCodigoContable").show();
        }

        function mostrarNoExisteVerificacion(message) {
            resetResultadoVerificacion();
            $("#resultadoCodigoContable").show();
            $("#alertCodigoContable")
                .addClass("alert-warning")
                .html("<i class='fa fa-exclamation-triangle'></i> " + message);
        }

        function mostrarErrorVerificacion(message) {
            resetResultadoVerificacion();
            $("#resultadoCodigoContable").show();
            $("#alertCodigoContable")
                .addClass("alert-danger")
                .html("<i class='fa fa-times'></i> " + message);
        }

        function mostrarDiagnostico(res) {
            resetResultadoDiagnostico();
            ultimoDiagnostico = res;
            $("#emptyStateDiagnostico").hide();
            $("#resultadoDiagnostico").show();

            if (!res.filas || res.filas.length === 0) {
                $("#alertDiagnostico")
                    .addClass("alert-warning")
                    .html("<i class='fa fa-exclamation-triangle'></i> " + (res.message || "No se encontraron registros para el código contable."));
                return;
            }

            var resumen = res.resumen || {};
            var pendientes = resumen.pendientes || 0;
            var alertClass = pendientes === 0 ? "alert-success" : "alert-info";
            var alertMsg = pendientes === 0
                ? "<i class='fa fa-check-circle'></i> Todas las categorías están habilitadas para multimoneda. Seleccione las filas que desee modificar."
                : "<i class='fa fa-info-circle'></i> Se encontraron <strong>" + pendientes + "</strong> categoría(s) pendiente(s) de habilitación.";

            $("#alertDiagnostico")
                .addClass(alertClass)
                .html(alertMsg + " Código consultado: <strong>" + escapeHtml(res.codigo_contable || "") + "</strong>.");

            $("#stat-total").text(resumen.total || 0);
            $("#stat-completos").text(resumen.completos || 0);
            $("#stat-pendientes").text(pendientes);
            $("#resumenDiagnostico").show();

            $.each(res.filas, function (index, fila) {
                var esPendiente = fila.estado !== "COMPLETO";
                var checkboxChecked = esPendiente ? " checked='checked'" : "";
                var checkbox = "<input type='checkbox' class='chk-categoria' value='" +
                    escapeHtml(fila.categoria || "") + "'" + checkboxChecked + " />";
                var detalleId = "detalle-panel-" + index;
                var cuentaPropuesta = fila.codigo_mm_propuesto || "";

                $("#bodyDiagnostico").append(
                    "<tr class='cc-fila-operacion " + filaClaseEstado(fila.estado) + "' data-estado='" + escapeHtml(fila.estado || "") + "' " +
                    "data-categoria='" + escapeHtml(fila.categoria || "") + "' " +
                    "data-grupo='" + escapeHtml(fila.grupo_balance || "") + "' " +
                    "data-codigo='" + escapeHtml(fila.codigo_contable || "") + "'>" +
                    "<td>" + checkbox + "</td>" +
                    "<td><strong>" + escapeHtml(fila.categoria || "-") + "</strong></td>" +
                    "<td><span class='cc-codigo-anterior'>" + escapeHtml(fila.codigo_contable || "-") + "</span></td>" +
                    "<td>" + accionSelectHtml(fila, index) + "</td>" +
                    "<td><input type='text' class='form-control cc-input-sm cc-cuenta-nueva' data-index='" + index + "' " +
                    "placeholder='" + escapeHtml(cuentaPropuesta) + "' maxlength='50' /></td>" +
                    "<td>" + estadoLabel(fila.estado, fila.estado === "COMPLETO") + "</td>" +
                    "<td class='text-center'>" +
                    "<a href='javascript:void(0);' class='btn-toggle-detalle' data-target='" + detalleId + "' title='Ver detalle'>" +
                    "<i class='fa fa-chevron-down'></i></a></td>" +
                    "</tr>" +
                    "<tr id='" + detalleId + "' class='cc-detalle-row' style='display: none;'>" +
                    "<td colspan='7'>" + detalleTecnicoHtml(fila) + "</td>" +
                    "</tr>"
                );

                toggleCamposAccion($("#bodyDiagnostico tr.cc-fila-operacion").last());
            });

            actualizarBotonHabilitarMultimoneda();

            $("#tablaDiagnostico").show();
        }

        function mostrarErrorDiagnostico(message) {
            resetResultadoDiagnostico();
            $("#emptyStateDiagnostico").hide();
            $("#resultadoDiagnostico").show();
            $("#alertDiagnostico")
                .addClass("alert-danger")
                .html("<i class='fa fa-times'></i> " + message);
        }

        function validarCodigoContable() {
            $(".form-invalid-msg").empty();
            if (!getCodigoContable()) {
                $("#validation-codigo_contable").text("El código contable es requerido");
                return false;
            }
            return true;
        }

        function verificarCodigoContable() {
            if (!validarCodigoContable()) {
                return;
            }

            resetResultadoVerificacion();
            $("#btnVerificarCodigoContable").prop("disabled", true);

            $.post("{!! route('categoriasContables.verificarCodigoContable') !!}", {
                _token: "{{ csrf_token() }}",
                codigo_contable: getCodigoContable()
            }).done(function (res) {
                if (res.ok && res.existe) {
                    mostrarExitoVerificacion(res);
                } else if (res.ok && !res.existe) {
                    mostrarNoExisteVerificacion(res.message || "El código contable no existe en el core");
                } else {
                    mostrarErrorVerificacion(res.message || "Error al consultar el core");
                }
            }).fail(function (xhr) {
                var message = "Error al consultar el core";
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                if (xhr.responseJSON && xhr.responseJSON.validationErrors && xhr.responseJSON.validationErrors.codigo_contable) {
                    $("#validation-codigo_contable").text(xhr.responseJSON.validationErrors.codigo_contable[0]);
                    return;
                }
                mostrarErrorVerificacion(message);
            }).always(function () {
                $("#btnVerificarCodigoContable").prop("disabled", false);
            });
        }

        function diagnosticarMultimoneda() {
            if (!validarCodigoContable()) {
                return;
            }

            resetResultadoDiagnostico();
            $("#btnDiagnosticarMultimoneda").prop("disabled", true);

            $.post("{!! route('categoriasContables.diagnosticarMultimoneda') !!}", {
                _token: "{{ csrf_token() }}",
                codigo_contable: getCodigoContable()
            }).done(function (res) {
                if (res.ok) {
                    mostrarDiagnostico(res);
                } else {
                    mostrarErrorDiagnostico(res.message || "Error al diagnosticar en el core");
                }
            }).fail(function (xhr) {
                var message = "Error al diagnosticar en el core";
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                if (xhr.responseJSON && xhr.responseJSON.validationErrors && xhr.responseJSON.validationErrors.codigo_contable) {
                    $("#validation-codigo_contable").text(xhr.responseJSON.validationErrors.codigo_contable[0]);
                    return;
                }
                mostrarErrorDiagnostico(message);
            }).always(function () {
                $("#btnDiagnosticarMultimoneda").prop("disabled", false);
            });
        }

        function obtenerCategoriasSeleccionadas() {
            var categorias = [];
            $(".chk-categoria:checked").each(function () {
                categorias.push($(this).val());
            });
            return categorias;
        }

        function obtenerOperacionesSeleccionadas() {
            var operaciones = [];

            $(".chk-categoria:checked").each(function () {
                var $row = $(this).closest("tr.cc-fila-operacion");
                operaciones.push({
                    categoria: $row.data("categoria"),
                    grupo_balance: String($row.data("grupo") || ""),
                    accion: $row.find(".cc-accion").val(),
                    codigo_contable_nuevo: $.trim($row.find(".cc-cuenta-nueva").val())
                });
            });

            return operaciones;
        }

        function validarOperaciones(operaciones) {
            var errores = [];

            $.each(operaciones, function (_, op) {
                if (op.accion === "solo_reemplazo" || op.accion === "reemplazo_mm") {
                    if (!op.codigo_contable_nuevo) {
                        errores.push("Categoría " + op.categoria + ": indique la cuenta nueva.");
                    }
                }
            });

            return errores;
        }

        function buildResultadoEstatusHtml(res) {
            var html = "";
            if (res.resultados && res.resultados.length) {
                $.each(res.resultados, function (_, item) {
                    var clase = "danger";
                    var icono = "times";
                    var texto = "Categoría " + escapeHtml(item.categoria || "?") + ": " + escapeHtml(item.message || "Error");

                    if (item.skipped) {
                        clase = "info";
                        icono = "info-circle";
                        texto = "Categoría " + escapeHtml(item.categoria || "?") + ": ya estaba completa.";
                    } else if (item.ok) {
                        clase = "success";
                        icono = "check";
                        texto = "Categoría " + escapeHtml(item.categoria || "?") + ": " +
                            escapeHtml(item.message || "procesada correctamente");
                        if (item.codigo_contable_anterior && item.codigo_contable_nuevo) {
                            texto += " (" + escapeHtml(item.codigo_contable_anterior) + " → " +
                                escapeHtml(item.codigo_contable_nuevo) + ")";
                        }
                    }

                    html += "<div class='alert alert-" + clase + "' style='margin-bottom: 8px;'>" +
                        "<i class='fa fa-" + icono + "'></i> " + texto + "</div>";
                });
            } else if (res.message) {
                html = "<div class='alert alert-danger'><i class='fa fa-times'></i> " + escapeHtml(res.message) + "</div>";
            }

            return html;
        }

        function mostrarModalEstatus(fase, data) {
            var $modal = $("#modalEstatusHabilitacion");
            var $icono = $("#iconoEstatusHabilitacion");

            if (fase === "procesando") {
                $("#estatusProcesando").show();
                $("#estatusResultado").hide().empty();
                $("#footerEstatusHabilitacion").hide();
                $icono.addClass("fa-spin fa-cog").removeClass("fa-check fa-times");
                $modal.modal({ backdrop: "static", keyboard: false });
                $modal.modal("show");
                return;
            }

            $("#estatusProcesando").hide();
            $icono.removeClass("fa-spin fa-cog");
            $("#footerEstatusHabilitacion").show();

            if (fase === "error") {
                $icono.removeClass("fa-check").addClass("fa-times");
                $("#estatusResultado")
                    .show()
                    .html("<div class='alert alert-danger'><i class='fa fa-times'></i> " + escapeHtml(data.message || "Error desconocido") + "</div>");
                return;
            }

            if (data && data.ok) {
                $icono.removeClass("fa-times").addClass("fa-check");
            } else {
                $icono.removeClass("fa-check").addClass("fa-times");
            }

            $("#estatusResultado").show().html(buildResultadoEstatusHtml(data || {}));
        }

        function mostrarResultadoHabilitacion(res) {
            if (res.diagnostico) {
                mostrarDiagnostico(res.diagnostico);
            }

            var mensajes = [];
            if (res.resultados && res.resultados.length) {
                $.each(res.resultados, function (_, item) {
                    if (item.skipped) {
                        mensajes.push("Categoría " + item.categoria + ": ya estaba completa.");
                    } else if (item.ok) {
                        var msg = "Categoría " + item.categoria + ": " + (item.message || "procesada correctamente");
                        if (item.codigo_contable_anterior && item.codigo_contable_nuevo &&
                            item.codigo_contable_anterior !== item.codigo_contable_nuevo) {
                            msg += " (" + item.codigo_contable_anterior + " → " + item.codigo_contable_nuevo + ")";
                        }
                        mensajes.push(msg);
                    } else {
                        mensajes.push("Categoría " + (item.categoria || "?") + ": " + (item.message || "Error"));
                    }
                });
            }

            var alertClass = res.ok ? "alert-success" : "alert-danger";
            $("#alertDiagnostico")
                .removeClass("alert-info alert-success alert-danger")
                .addClass(alertClass)
                .html("<i class='fa fa-info-circle'></i> " + mensajes.join("<br/>"));
        }

        function ejecutarHabilitacion(categorias, operaciones) {
            mostrarModalEstatus("procesando");
            $("#btnHabilitarMultimoneda").prop("disabled", true);

            $.post("{!! route('categoriasContables.habilitarMultimoneda') !!}", {
                _token: "{{ csrf_token() }}",
                codigo_contable: getCodigoContable(),
                categorias: categorias,
                operaciones: operaciones
            }).done(function (res) {
                mostrarResultadoHabilitacion(res);
                mostrarModalEstatus("resultado", res);
            }).fail(function (xhr) {
                var message = "Error al habilitar multimoneda en el core";
                if (xhr.responseJSON && xhr.responseJSON.message) {
                    message = xhr.responseJSON.message;
                }
                mostrarModalEstatus("error", { message: message });
                mostrarErrorDiagnostico(message);
            }).always(function () {
                actualizarBotonHabilitarMultimoneda();
            });
        }

        function habilitarMultimoneda() {
            if (!validarCodigoContable()) {
                return;
            }

            var categorias = obtenerCategoriasSeleccionadas();
            var operaciones = obtenerOperacionesSeleccionadas();

            if (!categorias.length) {
                $.SmartMessageBox({
                    title: "Aplicar cambios multimoneda",
                    content: "Seleccione al menos una categoría.",
                    buttons: "[Cerrar]"
                });
                return;
            }

            var errores = validarOperaciones(operaciones);
            if (errores.length) {
                $.SmartMessageBox({
                    title: "Validación",
                    content: errores.join("<br/>"),
                    buttons: "[Cerrar]"
                });
                return;
            }

            $.SmartMessageBox({
                title: "Aplicar cambios multimoneda",
                content: "¿Confirma aplicar los cambios para <strong>" + categorias.length + "</strong> categoría(s)?<br/><br/>" +
                    "<small>Categorías: " + escapeHtml(categorias.join(", ")) + "</small>",
                buttons: "[Cancelar][Confirmar]"
            }, function (ButtonPressed) {
                if (ButtonPressed !== "Confirmar") {
                    return;
                }
                ejecutarHabilitacion(categorias, operaciones);
            });
        }

        $("#btnVerificarCodigoContable").on("click", verificarCodigoContable);
        $("#btnDiagnosticarMultimoneda").on("click", diagnosticarMultimoneda);
        $("#btnHabilitarMultimoneda").on("click", habilitarMultimoneda);

        $("#toggleVerificacionRapida").on("click", function () {
            $("#panelVerificacionRapida").slideToggle(200);
        });

        $("#checkAllDiagnostico").on("change", function () {
            var checked = $(this).is(":checked");
            $(".chk-categoria").prop("checked", checked);
        });

        $(document).on("change", ".chk-categoria", function () {
            var total = $(".chk-categoria").length;
            var seleccionados = $(".chk-categoria:checked").length;
            $("#checkAllDiagnostico").prop("checked", total > 0 && seleccionados === total);
        });

        $(document).on("change", ".cc-accion", function () {
            toggleCamposAccion($(this).closest("tr.cc-fila-operacion"));
        });

        $(document).on("click", ".btn-toggle-detalle", function () {
            var target = $(this).data("target");
            var $panel = $("#" + target);
            var $icon = $(this).find("i");
            $panel.toggle();
            $icon.toggleClass("fa-chevron-down fa-chevron-up");
        });

        $("#formVerificarCodigoContable").on("submit", function (e) {
            e.preventDefault();
            diagnosticarMultimoneda();
        });
    };

    pagefunction();
</script>
