<div class="modal-header modal-header-custom">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">
    <div class="custom-card" style="padding-bottom: 0px;">
        <div class="row">
            <div class="col-md-12">
                <p class="text-warning">
                    <b>
                        Revise cuidadosamente esta información, si todo es correcto confirme su consentimiento para proceder con la operación, recuerde que una vez confirmada la operación no se puede cancelar, para cualquier información adicional le solicitamos contactar con nuestro servicio de atención al cliente.
                    </b>
                </p>
            </div>
        </div>
        <div class="row custom-padding-row">
            <div class="col col-md-6">
                <div class="form-group">
                    <label for="">Desde la cuenta administrativa:</label>
                    <input type="text" readonly class="form-control" value="{!! $cuentaAdministrativa->ccuenta !!}"/>
                </div>
            </div>
             <div class="col col-md-6">
                <div class="form-group">
                    <label for="">Moneda:</label>
                    <input type="text" readonly class="form-control" value="{!! $cuentaAdministrativa->moneda !!}"/>
                </div>
            </div>
        </div>
        <div class="row custom-padding-row">
            <div class="col-md-4">
                <div class="form-group">
                    <label for="">Fecha solicitud:</label>
                    <input type="text" readonly class="form-control" value="{!!  $data->rDate !!}" />
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label for="">Fecha valor:</label>
                    <input type="text" readonly class="form-control" value="{!!  $data->vDate !!}" />
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-group">
                    <label for="">Monto:</label>
                    <input type="text" readonly class="form-control" value="{!! number_format($amount,2) !!}">
                </div>
            </div>
        </div>
        <div class="row custom-padding-row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="">Cuenta del beneficiario:</label>
                    <input type="text" readonly class="form-control" value="{!! $cliente_beneficiario->ccuenta !!}"/>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="">Nombre del beneficiario:</label>
                    <input type="text" readonly class="form-control" value="{!! $cliente_beneficiario->nombrelegal !!}"/>
                </div>
            </div>
        </div>
        <div class="row custom-padding-row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="">Concepto:</label>
                    <input type="text" readonly class="form-control" value="{!! $concepto->cconcepto !!} - {!! $concepto->descripcion_concepto !!}"/>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="">Descripción de pago:</label>
                    <input type="text" readonly class="form-control" value="{!! $data->memo !!}"/>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="modal-footer">
    <div class="row">
        <div class="col col-md-12">
            <button type="button" class="btn btn-danger" id="cmdCancel">
                <i class="nc-icon nc-simple-remove"></i>
                Cancelar
            </button>
            <button type="button" class="btn btn-primary" id="cmdConfirm">
                <i class="nc-icon nc-check-2"></i>
                Confirmar transferencia interna de gasto administrativo
            </button>
        </div>
    </div>
    <hr/>
</div>
<form>
    <input type="hidden" name="cliente_beneficiario" value="{!! $cliente_beneficiario->ccuenta !!}" />
    <input type="hidden" name="cuentas" value="{!!  $cuentaAdministrativa->ccuenta !!}" />
    <input type="hidden" name="monto" value="{!!  $amount !!}">
    <input type="hidden" name="rDate" value="{!!  $data->rDate !!}">
    <input type="hidden" name="vDate" value="{!!  $data->vDate !!}">
    <input type="hidden" name="concepto" value="{!! $concepto->cconcepto !!}">
    <input type="hidden" name="memo" value="{!! $data->memo !!}">
</form>
<script>

    var pagefunction = function () {

        const dataTableApi = $('#datatable').DataTable();

        $("#cmdCancel").on('click', function (e) {

            e.preventDefault();

            Swal.fire({
                html: "¿Está seguro de cancelar la solicitud de transferencia interna de gasto administrativo?",
                icon: 'warning',
                showCancelButton: true,
                allowOutsideClick: false,
                allowEscapeKey: false,
                confirmButtonText: 'Si',
                cancelButtonText: 'No'
            }).then(function (result) {
                if (result.isConfirmed) {
                    // $('#remoteModal').modal('hide');
                    dataTableApi.ajax.reload(null, false);
                    mod.internal();
                }
            });
        })

        $("#cmdConfirm").on('click', function (e) {

            e.preventDefault();

            var data = $("form").serializeArray();

            $("#cmdConfirm").prop('disabled', true);

            $.post('{!! route('transferManual.saveInternalGastoAdmin') !!}', data, function (response) {

                if (response.ok == true) {

                    Swal.fire({
                        html: `Transferencia interna de gasto administrativo realizada con el número de referencia: ${response.id}`,
                        icon: 'success',
                        showCancelButton: false,
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        confirmButtonText: 'Ok',
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            //
                        }
                    });

                    $('#remoteModal').modal('hide');
                    dataTableApi.ajax.reload(null, false);

                } else {

                    $("#cmdConfirm").prop('disabled', false);

                    $.smallBox({
                        title: "Error en solicitud de transferencia interna de gasto administrativo",
                        content: response.msg,
                        color: "#C46A69",
                        iconSmall: "fa fa-times fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                }
            });
        })
    }

    // Load form valisation dependency
    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);

</script>
