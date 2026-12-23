<div class="modal-header modal-header-custom">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">
    <div class="custom-card" style="padding-bottom: 0px;">
        <div class="row custom-padding-row">
            <div class="col col-md-6">
                <div class="form-group">
                    <label for="">Desde la cuenta:</label>
                    <input type="text" readonly class="form-control" value="{!! $producto->descripcion !!} ({!! $from->ccuenta !!})"/>
                </div>
            </div>
            <div class="col col-md-6">
                <div class="form-group">
                    <label for="">Nombre del cliente generador:</label>
                    <input type="text" readonly class="form-control" value="{!! $data->generatorClient !!}"/>
                </div>
            </div>
            <div class="col col-md-6">
                <div class="form-group">
                    <label for="">Nro cuenta Bancamiga:</label>
                    <input type="text" readonly class="form-control" value="{!! $data->cli_bncmiga_account !!}"/>
                </div>
            </div>
            <div class="col col-md-6">
                <div class="form-group">
                    <label for="">Dirección del pagador:</label>
                    <input type="text" readonly class="form-control" value="{!! $data->cli_bncmiga_adress !!}"/>
                </div>
            </div>
            <div class="col col-md-6">
                <div class="form-group">
                    <label for="">ID usuario:</label>
                    <input type="text" readonly class="form-control" value="{!! $data->bancamigaAccount !!}"/>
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
            <div class="col col-md-6">
                <div class="form-group">
                    <label for="">País:</label>
                    @php
                        $tmpPais = "Ninguno";
                        foreach($countries as $country){
                            if($country->zpa_scodigo == $data->tran_benef_country ){
                                $tmpPais = $country->zpa_snombre;
                                break;
                            }
                        }
                    @endphp
                    <input type="text" readonly class="form-control " value="{!! $tmpPais !!}"/>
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
    </div>
    
    <div class="custom-card" style="padding-bottom: 0px;">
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
                Confirmar transferencia externa
            </button>
        </div>
    </div>
</div>

<form>

    <input type="hidden" name="cliente" value="{!!  $data->cliente !!}">

    <input type="hidden" name="monto" value="{!!  $amount !!}">
    <input type="hidden" name="from" value="{!! $data->cuentas !!}">
    <input type="hidden" name="benef" value="{!!  $data->benef !!}">
    <input type="hidden" name="memo" value="{!!  $data->memo !!}">
    <input type="hidden" name="rDate" value="{!!  $data->rDate !!}">
    <input type="hidden" name="vDate" value="{!!  $data->vDate !!}">

    <input type="hidden" name="benef_benef_nomb" value="{!! $data->benef_benef_nomb !!}"/>
    <input type="hidden" name="benef_benef_cta" value="{!! $data->benef_benef_cta !!}"/>
    <input type="hidden" name="benef_benef_rif" value="{!! $data->benef_benef_rif !!}"/>
    <input type="hidden" name="benef_benef_mail" value="{!! $data->benef_benef_mail !!}"/>
    <input type="hidden" name="benef_benef_dir" value="{!! $data->benef_benef_dir !!}"/>
    <input type="hidden" name="benef_bco1_nomb" value="{!! $data->benef_bco1_nomb !!}"/>
    <input type="hidden" name="tran_benef_country" value="{!! $data->tran_benef_country !!}"/>

    <input type="hidden" name="benef_bco1_dir" value="{!! $data->benef_bco1_dir !!}"/>
    <input type="hidden" name="benef_bco1_pais" value="{!! $data->benef_bco1_pais !!}"/>
    <input type="hidden" name="benef_bco1_ciudad" value="{!! $data->benef_bco1_ciudad !!}"/>
    <input type="hidden" name="benef_bco1_zipcode" value="{!! $data->benef_bco1_zipcode !!}"/>
    <input type="hidden" name="benef_bco1_cta" value="{!! $data->benef_benef_cta !!}"/>
    <input type="hidden" name="benef_bco1_aba" value="{!! $data->benef_bco1_aba !!}"/>
    <input type="hidden" name="benef_bco1_swift" value="{!! $data->benef_bco1_swift !!}"/>
    <input type="hidden" name="benef_bco1_iban" value="{!! $data->benef_bco1_iban !!}"/>
    <input type="hidden" name="tran_bco1_country" value="{!! $data->tran_bco1_country !!}"/>

    <input type="hidden" name="benef_bco2_nomb" value="{!! $data->benef_bco2_nomb !!}"/>
    <input type="hidden" name="benef_bco2_dir" value="{!! $data->benef_bco2_dir !!}"/>
    <input type="hidden" name="benef_bco2_pais" value="{!! $data->benef_bco2_pais !!}"/>
    <input type="hidden" name="benef_bco2_ciudad" value="{!! $data->benef_bco2_ciudad !!}"/>
    <input type="hidden" name="benef_bco2_zipcode" value="{!! $data->benef_bco2_zipcode !!}"/>
    <input type="hidden" name="benef_bco2_aba" value="{!! $data->benef_bco2_aba !!}"/>
    <input type="hidden" name="benef_bco2_swift" value="{!! $data->benef_bco2_swift !!}"/>
    <input type="hidden" name="tran_bco2_country" value="{!! $data->tran_bco2_country !!}"/>

    <input type="hidden" name="generatorClient" value="{!! $data->generatorClient !!}"/>
    <input type="hidden" name="bancamigaAccount" value="{!! $data->bancamigaAccount !!}"/>
    <input type="hidden" name="cli_bncmiga_adress" value="{!! $data->cli_bncmiga_adress !!}"/>
    <input type="hidden" name="cli_bncmiga_account" value="{!! $data->cli_bncmiga_account !!}"/>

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
                    mod.external();
                }
            });

        })

        $("#cmdConfirm").on('click', function (e) {

            e.preventDefault();

            var data = $("form").serializeArray();

            $("#cmdConfirm").prop('disabled', true);

            $.post('{!! route('transferManual.saveBancamigaExternal') !!}', data, function (response) {

                if (response.ok == true) {

                    Swal.fire({
                        html: `Transferencia externa Bancamiga realizada con el número de referencia: ${response.id}`,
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
                        title: "Error en solicitud de transferencia externa Bancamiga",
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
