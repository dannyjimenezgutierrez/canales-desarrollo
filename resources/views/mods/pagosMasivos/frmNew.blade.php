<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>

<div class="modal-body">
    <form id="lote" action="{!! route("pagosMasivos.check") !!}" method="POST" enctype="multipart/form-data">
        @csrf

        <div class="row">
           <div class="col-md-4"></div>
           <div class="col-md-4">  <a href="{{ asset('img/file/LotedeTransferencias.xlsm') }}" target="_blank" class="btn btn-primary">Ejemplo de Archivo de lote</a> </div>
        </div>
        <br>

        <div class="row mb-2">
            <div class="col col-md-6">
                <label >Cliente Compass Bank
                    <star class="star text-danger">*</star>
                </label>
                <select name="cliente" id="cliente" required class="form-control form-control-sm select2"
                        style="width: 100%;">
                    <option value="" selected disabled>Seleccione un cliente</option>
                    @foreach($cliente as $c)
                        <option value="{!! $c->acceso_cod_cli !!}">{!! $c->acceso_nombres !!}</option>
                    @endforeach
                </select>
            </div>

            <input type="text" hidden name="nombre" id="nombre" >

            <div class="col col-md-6">
                <label>Cuentas del cliente
                    <star class="star text-danger">*</star>
                </label>
                <select name="cuenta" id="cuentas" required class="form-control form-control-sm"
                        style="width: 100%;">
                    <option value="" selected disabled>Seleccione...</option>
                </select>
            </div>


        </div>


        <div class="row">
            <div class="col col-md-6">
                <label for="">Subir archivo de lote</label>
                <input type="file" class="form-control" name="file" id="file">
            </div>
        </div>

        <br>


    </form>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-success" id="enviar"><i
            class="fa fa-check"></i>Enviar lote
    </button>

    <button type="button" class="btn btn-danger cerrar" data-dismiss="modal"><i class="fa fa-times"></i>
        Cerrar
    </button>
</div>


<script>


    var functionpage = function () {

        $("#cliente").select2({
            dropdownParent: $('#remoteModal'),
            placeholder: 'Buscar un Cliente'
        });

        $('#enviar').on('click', function (e){
            e.preventDefault();
            $(".modal-footer").attr('hidden', true);
            $('#lote').submit();
        })



        $("#cliente").change(function () {

            $('#cuentas').empty();
            var valor = $(this).val()
            $.get('{!! route('pagosMasivos.searchInfoEbanking') !!}/' + valor, function (res) {
                if (res.ok) {
                    var cuentas = res.information.cuentas.length

                    for (var i = 0; i < cuentas; i++) {
                        $('#cuentas').append($("<option>", {
                            value: res.information.cuentas[i].ccuenta,
                            text: res.information.cuentas[i].cmoneda + ' ' + res.information.cuentas[i].ccuenta
                        }));

                        $('#moneda').val(res.information.cuentas[i].cmoneda ?? '')

                    }


                } else {
                    $.smallBox({
                        title: "Error",
                        content: res.message,
                        color: "#C46A69",
                        iconSmall: "fa fa-times fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                }
            })

        });



        $("#lote").validate({
            // Rules for form validation
            rules: {},
            // Ajax form submition
            submitHandler: function (form) {
                $(form).ajaxSubmit(function (view) {
                    mod.modal_content.html(view)
                });

            },
            // Do not change code below
            errorPlacement: function (error, element) {
                error.insertAfter(element.parent());
            }
        });

         };

    // Load form valisation dependency
    loadScript("js/plugin/jquery-form/jquery-form.min.js", functionpage);

</script>
