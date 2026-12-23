<div class="modal-header">
    <h3 class="modal-title">Autorización de transferencias</h3>
</div>
<div class="modal-body">

    <form id="formulario" action="{!! route('transferencias.status_save2') !!}" method="post" class="smart-form"
          novalidate="novalidate">
        {{ csrf_field() }}

        <div id="statusLoader" class="alert alert-info text-center" style="display: none;">
            <i class="fa fa-spinner fa-spin"></i>
            Actualizando estatus, por favor espere...
        </div>

        <table class="table table-striped table-condensed">
            <thead>
            <tr>
                <th>Codigo</th>
                <th>Cliente</th>
                <th>Beneficiario</th>
                <th>Monto</th>
                <th>Banco</th>
                <th width="20%">Status</th>
                <th width="20%">Motivo</th>
                <th width="20%">Referencia</th>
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
                        <select data-id="{!! $row->tran_cod !!}" name="data[{!! $row->tran_cod !!}][status]"
                                class="form-control lstStatus estatuss"  required>
                            <option value="">Seleccione una opcion</option>
                            @foreach($data_status as $label => $value)
                                <option
                                    value="{!! $value !!}" {!! ($row->tran_status == $value)?"selected":"" !!}>{!! $label !!}
                                </option>
                            @endforeach
                        </select>
                    </td>

                    <td>
                        <input data-id="{!! $row->tran_cod !!}" type="text" class="form-control txtMotivo"
                               name="data[{!! $row->tran_cod !!}][motivo]" value="">
                    </td>

                    <td>
                        <input data-id="{!! $row->tran_cod !!}" id=""  type="text" class="form-control tran_refer"
                               name="data[{!! $row->tran_cod !!}][tran_refer]" value="{!! isset($row->tran_refer)?$row->tran_refer:'' !!}">
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>

    </form>

</div>
<div class="modal-footer botones">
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



        $(".lstStatus").on('change', function (e) {
            motivos();


        })

        var motivos = function () {
            $(".txtMotivo").hide();
            $(".tran_refer").hide();
            $(".lstStatus").each(function (e) {
                console.log($(this).val());
                if ($(this).val() == 'X') {
                    $("input.txtMotivo[data-id=" + $(this).data('id') + "]").show();
                }
                if (this.value == 'A') {
                    $("input.tran_refer[data-id=" + $(this).data('id') + "]").show();
                }

            });

        }

        motivos();

        $("#cmdExe").on('click', function () {
            $(".botones").hide();
            $("#statusLoader").show();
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
                        $("#statusLoader").hide();
                        $("#remoteModal").modal("hide");
                        $(".botones").show();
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
                        $("#statusLoader").hide();
                        $(".botones").show();
                        var message = data.responseJSON && data.responseJSON.message
                            ? data.responseJSON.message
                            : 'Ocurrió un error al actualizar el estatus.';
                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>" + message + "...</i>",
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
