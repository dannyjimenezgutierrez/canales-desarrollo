<div class="modal-header modal-header-custom">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">
    <div class="custom-card" style="padding-bottom: 0px;">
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
            <div class="col col-md-6">
                <div class="form-group">
                    <label for="">País:</label>
                    @foreach($countries as $country)
                        @if($country->zpa_scodigo == $data->tran_benef_country )
                            <input type="text" readonly class="form-control " value="{!! $country->zpa_snombre !!}"/>
                            @break
                        @endif
                    @endforeach
                </div>
            </div>
        </div>
        <div class="row custom-padding-row">
            <div class="col-md-4">
                <div class="form-group">
                    <label for="">Fecha de solicitud:</label>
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
                    <label for="">Concepto:</label>
                    <input type="text" readonly class="form-control" value="{!! $concepto->cconcepto !!} - {!! $concepto->descripcion_concepto !!}"/>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-group">
                    <label for="">Cuenta Nostro:</label>
                    <input type="text" readonly class="form-control" value="{!! $cuentaNostro->ccuenta !!} - {!! $cuentaNostro->nombrecuenta !!}"/>
                </div>
            </div>
        </div>
        <div class="row custom-padding-row">
            <div class="col-md-12">
                <div class="form-group">
                    <label for="">Descripción de pago:</label>
                    <input type="text" readonly class="form-control" value="{!!  $data->memo !!}">
                </div>
            </div>
        </div>
        <div class="row custom-padding-row">
            <div class="col-md-4">
                <div class="form-group">
                    <label for="">Direccion del beneficiario:</label>
                    <input type="text" readonly class="form-control" value="{!! $data->benef_benef_dir !!}"/>
                </div>
            </div>

            <div class="col-md-4">
                <div class="form-group">
                    <label for="">Correo del beneficiario:</label>
                    <input type="text" readonly class="form-control" value="{!! $data->benef_benef_mail !!}"/>
                </div>
            </div>
        </div>
    </div>
    <div class="custom-card" style="padding-bottom: 0px;">
        <div class="card mb-3">
            <div class="card-body">
                <h5 class="card-title">Detalles de Banco Beneficiario</h5>
                <div class="row">

                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="">Banco Beneficiario:
                                <star class="star">*</star>
                            </label>
                            <input type="text" readonly class="form-control" value="{!! $data->benef_bco1_nomb !!}"/>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="">Dirección física:
                                <star class="star">*</star>
                            </label>
                            <input type="text" readonly class="form-control" value="{!! $data->benef_bco1_dir !!}"/>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="">Pais:</label>
                            @foreach($countries as $country)
                                @if($country->zpa_scodigo == $data->tran_bco1_country )
                                    <input type="text" readonly class="form-control" value="{!!$country->zpa_snombre !!}"/>
                                    @break
                                @endif
                            @endforeach
                        </div>
                    </div>
                    {{-- <div class="col-md-4">
                        <div class="form-group">
                            <label for="">Ciudad:</label>
                            <input type="text" readonly class="form-control" value="{!! $data->benef_bco1_ciudad !!}"/>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="">Código Zip:</label>
                            <input type="text" readonly class="form-control" value="{!! $data->benef_bco1_zipcode !!}"/>
                        </div>
                    </div> --}}
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="">Número ABA:</label>
                            <input type="text" readonly class="form-control" value="{!! $data->benef_bco1_aba !!}"/>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="">Número SWIFT:</label>
                            <input type="text" readonly class="form-control" value="{!! $data->benef_bco1_swift !!}"/>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="">Número de cuenta / Número IBAN:</label>
                            <input type="text" readonly class="form-control" value="{!! $data->benef_bco1_iban !!}"/>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="custom-card" style="padding-bottom: 0px;">
        <div class="card mb-3">
            <div class="card-body">
                <h5 class="card-title">Detalles Banco Intermediario</h5>
                <div class="row">
                    <div class="col-md-8">
                        <div class="form-group">
                            <label for="">Nombre Banco Intermediario:</label>
                            <input type="text" readonly class="form-control" value="{!! $data->benef_bco2_nomb !!}"/>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="">Dirección física:</label>
                            <input type="text" readonly class="form-control" value="{!! $data->benef_bco2_dir !!}"/>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="">País:</label>
                            @foreach($countries as $country)
                                @if($country->zpa_scodigo == $data->tran_bco2_country )
                                    <input type="text" readonly class="form-control" value="{!!$country->zpa_snombre !!}"/>
                                    @break
                                @endif
                            @endforeach
                            {{--                    <span class="form-control ">{!! $data->tran_bco2_country !!}</span>--}}
                        </div>
                    </div>

        {{--            <div class="col-md-4">--}}
        {{--                <div class="form-group">--}}
        {{--                    <label for="">{!! __('modAddressBook.formNew.labels.benef_bco2_pais') !!}</label>--}}
        {{--                    <span class="form-control">{!! $data->option_pais !!}</span>--}}
        {{--                </div>--}}
        {{--            </div>--}}
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="">Ciudad:</label>
                            <input type="text" readonly class="form-control" value="{!! $data->benef_bco2_ciudad !!}"/>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="">Código Zip:</label>
                            <input type="text" readonly class="form-control" value="{!! $data->benef_bco2_zipcode !!}"/>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="">Número ABA:</label>
                            <input type="text" readonly class="form-control" value="{!! $data->benef_bco2_aba !!}"/>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="">Número SWIFT:</label>
                            <input type="text" readonly class="form-control" value="{!! $data->benef_bco2_swift !!}"/>
                        </div>
                    </div>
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
                Confirmar transferencia externa de gasto administrativo
            </button>
        </div>
    </div>
    <hr/>
    <div class="row" style="background-color: #DBDDF2; border-radius: 15px; padding: 20px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); margin: 10px 0;">
        <div style="text-align: left; color: #324264;">
            <p>Esta opción le permite realizar transferencias a cuentas en otros bancos.</p>
            <p>Si las órdenes de transferencias internas se realizan de lunes a viernes antes de las 16:00 horas se procesarán el mismo día (según disponibilidad del banco receptor), si se realizan después de las 16:00 horas se procesarán el siguiente día hábil bancario.</p>
            <p>Las transacciones realizadas en fin de semana o días festivos bancarios se efectúan el primer día hábil bancario siguiente a la transferencia, independientemente de la hora en que se hayan realizado.</p>
        </div>
    </div>
</div>
<form>
    <input type="hidden" name="cliente" value="{!!  $data->cliente !!}">
    <input type="hidden" name="cuentas" value="{!!  $cuentaAdministrativa->ccuenta !!}" />
    <input type="hidden" name="monto" value="{!!  $amount !!}">
    <input type="hidden" name="concepto" value="{!! $concepto->cconcepto !!}">
    <input type="hidden" name="cuenta_nostro" value="{!! $cuentaNostro->ccuenta !!}">
    <input type="hidden" name="memo" value="{!!  $data->memo !!}">
    <input type="hidden" name="rDate" value="{!!  $data->rDate !!}">
    <input type="hidden" name="vDate" value="{!!  $data->vDate !!}">

    <input type="hidden" name="benef" value="{!!  $data->benef !!}">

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

</form>
<script>

    var pagefunction = function () {

        const dataTableApi = $('#datatable').DataTable();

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

            $.post('{!! route('transferManual.saveExternalGastoAdmin') !!}', data, function (response) {

                if (response.ok == true) {

                    Swal.fire({
                        html: `Transferencia externa de gasto administrativo realizada con el número de referencia: ${response.id}`,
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
                        title: "Error en solicitud de transferencia externa de gasto adminsitrativo",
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
