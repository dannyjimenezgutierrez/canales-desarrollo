<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">

    <div class="row">
        <div class="col-md-12">
            <p class="text-warning text-center">
                <strong>
                    Si ha ocurrido algun error en su carga de lote, debe corregirlo y volver a cargar el lote.
                </strong>
            </p>
        </div>
    </div>
    <br>

    <br>
    <form id="subir" action="{!! route("pagosMasivos.upload") !!}" method="POST" enctype="multipart/form-data"
          class="smart-form">
        @csrf

        <fieldset>
            <div class="row">
                @include('components.form.span', ['label'=>'Cliente a Debitar:', 'value'=>$usuarioDebit, 'col'=>4])
                @include('components.form.span', ['label'=>'Numero de Cuenta:', 'value'=>$cuentaDebit, 'col'=>4])
                @include('components.form.span', ['label'=>'Numero de transacciones:', 'value'=>count($data), 'col'=>4])
            </div>
            <div class="row">
                @include('components.form.span', ['label'=>'Monto Total:', 'value'=>number_format($montoTotal, 2), 'col'=>4])
                @include('components.form.span', ['label'=>'Moneda:', 'value'=>$moneda, 'col'=>4])
                @include('components.form.span', ['label'=>'Numero de errores:', 'value'=>count($error), 'col'=>4])
            </div>
        </fieldset>
        <div class="row" hidden>
            <input type="text" name="cuenta" value="{!! $cuentaDebit !!}">
            <input type="text" name="filname" value="{!! $filename !!}">
            <input type="text" name="moneda" value="{!! $moneda !!}">
            <input type="text" name="monto_total" value="{!! number_format($montoTotal, 2) !!}">
            <textarea name="data" hidden id="" cols="30" rows="10">{!! json_encode($transacciones,true) !!}</textarea>
        </div>
        <br>
    </form>

    <br>

    <div class="row">
        Tabla de transacciones de Lote
    </div>
    <table id="datatable" class="table table-striped table-bordered table-hover" width="100%">
        <thead>
        <tr>
            <th>Registro</th>
            <th>Cuenta</th>
            <th>monto</th>
            <th>Concepto.</th>
            <th>Detalle Error</th>
        </tr>
        </thead>
        <tbody>

        @foreach($transacciones as $d)
            <tr>
                <td>
                    @if($d['error'] != null)
                        <span class="text-danger"><i class="fa fa-times"></i>Error</span>
                    @else
                        <span class="text-success"><i class="fa fa-check"></i>revisado</span>
                    @endif
                </td>
                <td>{!! $d['cuenta'] !!}</td>
                <td>{!! number_format($d['monto'], 2)!!}</td>
                <td>{!! $d['concepto'] !!}</td>
                @if($d['error'] != null)
                    <span class="text-danger"><td>{!! $d['error'] !!}</td></span>
                @else
                    <td>N/A</td>
                @endif
            </tr>

        @endforeach


        </tbody>
    </table>


</div>

<div class="modal-footer">

    <button type="button" class="btn btn-danger" data-dismiss="modal"><i class="fa fa-times"></i>
        Cancelar
    </button>
    @if(count($error) == 0)
        <button type="button" class="btn btn-success" id="process"><i
                class="fa fa-check"></i>Procesar
        </button>
    @endif
</div>
<script>

    var functionpage = function () {


        $('#process').on('click', function (e) {
            e.preventDefault();
            $(".modal-footer").attr('hidden', true);
            $('#subir').submit();
        })

        $("#subir").validate({
            // Rules for form validation
            rules: {},
            // Ajax form submition
            submitHandler: function (form) {
                $(form).ajaxSubmit({
                    success: function (res) {
                        if (res.ok == true) {

                            $.smallBox({
                                title: "Exito",
                                content: "<i class='fa fa-clock-o'></i> <i> Lote Cargado Correctamente</i>",
                                color: "#37c441",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });

                            $(".modal-footer").attr('hidden', false);
                            $("#remoteModal").modal("hide");
                            mod.table.ajax.reload();
                        } else {
                            $(".modal-footer").attr('hidden', false);
                            $.smallBox({
                                title: "Error",
                                content: "<i class='fa fa-clock-o'></i> <i>" + res.message + "...</i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }

                    },
                    error: function (data) {

                        $(".modal-footer").attr('hidden', false);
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

    loadScript("js/plugin/jquery-form/jquery-form.min.js", functionpage);


</script>
