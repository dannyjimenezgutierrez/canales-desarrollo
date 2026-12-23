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
                    <label for="">Desde la cuenta:</label>
                    <input type="text" readonly class="form-control" value="{!! $producto->descripcion !!} ({!! $from->ccuenta !!})"/>
                </div>
            </div>
             <div class="col col-md-6">
                <div class="form-group">
                    <label for="">Moneda:</label>
                    <input type="text" readonly class="form-control" value="{!! $from->cmoneda !!}"/>
                </div>
            </div>
            <div class="col col-md-6">
                <div class="form-group">
                    <label for="">Balance:</label>
                    <input type="text" readonly class="form-control" value="{!! number_format($saldo->saldomonedacuenta,2) !!}"/>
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
                    <input type="text" readonly class="form-control" value="{!! $data->benef_benef_cta !!}"/>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="">Nombre del beneficiario:</label>
                    <input type="text" readonly class="form-control" value="{!! $data->benef_benef_nomb !!}"/>
                </div>
            </div>
        </div>
        <div class="row custom-padding-row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="">Dirección del beneficiario:</label>
                    <input type="text" readonly class="form-control" value="{!! $data->benef_benef_dir !!}"/>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="">Correo del beneficiario:</label>
                    <input type="text" readonly class="form-control" value="{!! $data->benef_benef_mail !!}"/>
                </div>
            </div>
        </div>
        <div class="row custom-padding-row">
            <div class="col-md-12">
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
                Confirmar transferencia interna
            </button>
        </div>
    </div>
    <hr/>
    <div class="text-primary" style="padding: 10px;">
        <div class="row" style="background-color: #DBDDF2; border-radius: 15px; padding: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); margin: 10px 0;">
            <div class="col col-md-12" style="text-align: left; color: #324264;">
                <p>Esta opción le permite realizar transferencias a cuentas en otros bancos.</p>
                <p>Si las órdenes de transferencias internas se realizan de lunes a viernes antes de las 04:00 p.m. se procesarán el mismo día (según la disponibilidad del banco receptor), si se realizan después de las 04:00 p.m. se procesarán el siguiente día hábil bancario.</p>
                <p>Las transacciones realizadas los fines de semana o días feriados bancarios se efectúan el primer día hábil bancario siguiente a la transferencia, independientemente de la hora en que se hayan realizado.</p>
            </div>
        </div>
    </div>
</div>
<form>
    <input type="hidden" name="cliente" value="{!!  $data->cliente !!}" />
    <input type="hidden" name="cuentas" value="{!! $data->cuentas !!}" />
    <input type="hidden" name="benef" value="{!!  $data->benef !!}" />
    <input type="hidden" name="benef_benef_nomb" value="{!! $data->benef_benef_nomb !!}" />
    <input type="hidden" name="benef_benef_dir" value="{!! $data->benef_benef_dir !!}"/>
    <input type="hidden" name="benef_benef_mail" value="{!! $data->benef_benef_mail !!}"/>
    <input type="hidden" name="benef_benef_cta" value="{!! $data->benef_benef_cta !!}"/>
    <input type="hidden" name="monto" value="{!!  $amount !!}">
    <input type="hidden" name="rDate" value="{!!  $data->rDate !!}">
    <input type="hidden" name="vDate" value="{!!  $data->vDate !!}">
    <input type="hidden" name="memo" value="{!!  $data->memo !!}">
</form>
<script>

    var pagefunction = function () {

        const dataTableApi = $('#datatable').DataTable();

        var comision ='{!! $cobro !!}';

        $("#cmdCancel").on('click', function (e) {

            e.preventDefault();

            Swal.fire({
                html: "¿Está seguro de cancelar la solicitud de transferencia?",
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

            $.post('{!! route('transferManual.saveInternal') !!}', data, function (response) {

                if (response.ok == true) {

                    Swal.fire({
                        html: `Transferencia interna realizada con el número de referencia: ${response.id}`,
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
                        title: "Error en solicitud de transferencia interna",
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
