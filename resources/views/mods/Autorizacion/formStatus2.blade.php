<div class="modal-header">
    <h3 class="modal-title text-center">Autorización de transferencias</h3>
</div>
<div class="modal-body">
    <h3 class="text-center text-capitalize" style="color: #00a300; font-weight: bold;"> ¿ Esta Seguro de que desea
        Autorizar estas transferencias ?</h3>

    <form id="formulario" action="{!! route('Autorizacion.status_save2') !!}" method="post" class="smart-form"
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
                <th width="20%">Status</th>
                <th width="20%"><strong class="text-danger">(*)</strong>Referencia del core</th>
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
                        @switch($row->tran_status)
                            @case(5)
                            <span class='label bg-color-orange' style="color: white; font-size: 12px;"><strong>Pendiente por autorizar</strong></span>
                            @break

                        @endswitch
                        <input type="hidden" name="data[{!! $row->tran_cod !!}][status]"
                               value="{!! $row->tran_status !!}">
                    </td>
                    <td>
                        <div class="form-group">
                            <input class="form-control tran_refer_core" type="text"
                                   name="data[{!! $row->tran_cod !!}][tran_refer_core]" placeholder="referencia" required>

                        </div>
                    </td>


                </tr>

            @endforeach
            </tbody>
        </table>

    </form>

</div>
<div class="modal-footer">
    <button type="button" class="btn btn-danger btn'lg" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-success btn'lg" id="cmdExe">
        <i class="fa fa-save"></i>
        Autorizar
    </button>
</div>


<script>
    // Load form valisation dependency

    pageSetUp();

    var pagefunction = function () {

            $("#cmdExe").on('click', function () {
                $("form#formulario").submit();
            });

            $('.tran_refer_core').on('input', function () {
                this.value = this.value.replace(/[^0-9]/g, '');
            });



            // Registration validation script
            $("form#formulario").validate({
                // Rules for form validation
                rules: {
                    {{--'data[{!! $row->tran_cod !!}][tran_refer_core]': {--}}
                    {{--    required: true,--}}
                    {{--},--}}

                },
                messages: {
                    {{--'data[{!! $row->tran_cod !!}][tran_refer_core]': {--}}
                    {{--    required: '<label class="text-danger">Este campo es obligatorio</label>',--}}
                    {{--},--}}
                },
                // Ajax form submition
                submitHandler: function (form) {
                    console.log(form)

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
        }
    ;

    // Load form valisation dependency
    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);


</script>
