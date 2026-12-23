<div class="modal-header">
    <h3 class="modal-title">Autorización de transferencias</h3>
</div>
<div class="modal-body">

    <form id="formulario" action="{!! route('transferencias.corresponsal_save2') !!}" method="post" class="smart-form"
          novalidate="novalidate">
        {{ csrf_field() }}
        <table class="table table-striped table-condensed">
            <thead>
            <tr>
                <th>Codigo</th>
                <th>Cliente</th>
                <th>Beneficiario</th>
                <th>Monto</th>
                <th>Banco</th>
                <th width="20%">Corresponsal</th>
            </tr>
            </thead>
            <tbody>
            @foreach($item as $row)
                <tr>
                    <td><span class="txt-color-greenDark"><strong>CBPSD{!! $row->tran_cod !!}</strong></span></td>
                    <td>{!! $row->per_sncorto !!}</td>
                    <td>{!! $row->tran_benef_nomb !!}</td>
                    <td>{!! number_format($row->tran_monto, 2)." ".$row->tran_moneda !!}</td>
                    <td>{!! $row->tran_bco1_nomb !!}</td>


                    <td>
                        <input type="text" name="data[{!! $row->tran_cod !!}][codigo]" value="{!! $row->tran_cod !!}" hidden>
                        <select data-id="{!! $row->cus_icustodio !!}"
                                name="data[{!! $row->tran_cod !!}][corresponsal]"
                                class="form-control lstStatus" required>
                            <option value="">Seleccione una opcion</option>
                            @foreach($corresponsales as $corresponsal)
                                <option
                                    value="{!! $corresponsal->cus_icustodio !!}" {!! ($row->tran_icustodio == $corresponsal->cus_icustodio)?"selected":"" !!} >{!! $corresponsal->cliente->per_sncorto !!}</option>
                            @endforeach
                        </select>
                    </td>

                </tr>
            @endforeach
            </tbody>
        </table>

    </form>

</div>
<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-primary" id="cmdExe">
        <i class="fa fa-save"></i>
        Guardar cambios
    </button>
</div>

<script>
    // Load form valisation dependency

    pageSetUp();

    var pagefunction = function () {


        $("#cmdExe").on('click', function () {
            $("form#formulario").submit();
        });

        // Registration validation script
        $("form#formulario").validate({
            // Rules for form validation
            rules: {},
            // Ajax form submition
            submitHandler: function (form) {

                $(form).ajaxSubmit({
                    success: function () {
                        $("#remoteModal").modal("hide");
                        $.smallBox({
                            title: "Mensaje",
                            content: "<i class='fa fa-clock-o'></i> <i> Transferencia autorizada</i>",
                            color: "#37c441",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        mod.table.ajax.reload();
                    },
                    error: function (data) {

                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>" + data.responseJSON.message + "...</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });

                    }
                });

            },
            // Do not change code below
            errorPlacement: function (error, element) {
                error.insertAfter(element.parent());
            }
        });
    };

    // Load form valisation dependency
    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);


</script>
