<div class="modal-header">
    <h2 class="modal-title text-center">{!! $titulo !!} </h2>
</div>
<div class="modal-body">
    <form id="formulario" action="{!! $route !!}" method="POST"  class="smart-form">
        {{ csrf_field() }}
        <fieldset>

            <div class="row mb-3">
                <section class="col col-6">
                    <label class="">Nombre de Usuario</label>
                    <label for="" class="input">
                        <i class="icon-append fa fa-credit-card"></i>
                        <strong><span class="txt-color-blue" id="limiteori">{!! $item->nombre_usuario !!}</span></strong>
                    </label>
                </section>

                <div class="col col-md-6">
                    <label for="">Cuenta Débito
                        <star class="star text-danger">*</star>
                    </label>
                    <select name="cuentas1" id="cuentas1" required class="form-control form-control-sm"
                            style="width: 100%;">
                        <option value="{!!   $item->cuenta_debito !!}" selected >{!!   $item->cuenta_debito !!}</option>
                        @foreach($cuentas1 as $c)
                            @if($item->cuenta_debito != $c->ccuenta)
                                <option value="{!!   $c->ccuenta !!}" >{!!   $c->ccuenta !!}</option>
                            @endif
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col col-md-4">
                    <label for="">Tipo de Documento
                        <star class="star text-danger">*</star>
                    </label>
                    <select name="tipo_doc" id="tipo_doc" required class="form-control form-control-sm"
                            style="width: 100%;">
                        <option value="{!! $item->tipo_doc !!}" selected >{!! $item->tipo_doc !!}</option>
                        <option value="V" >V</option>
                        <option value="E" >E</option>
                        <option value="P" >P</option>
                    </select>
                </div>
                <div class="col col-md-4">
                        @include('components.form.prime_trust.input', ['label' => 'Número de Identificación', 'name' => 'doc', 'required' => true, 'minlength'=>7, 'value'=>$item->doc_usuario])
                </div>

                <div class="col col-md-4">
                    <label for="auto">Recarga Automática
                        <star class="star text-danger">*</star>
                    </label>
                    <select name="auto" id="auto" required class="form-control form-control-sm"
                            style="width: 100%;">
                        @if($item->auto == 1)
                            <option value="1" selected >SI</option>
                            <option value="0" >NO</option>
                        @else
                            <option value="1">SI</option>
                            <option value="0" selected >NO</option>
                        @endif

                    </select>
                </div>
            </div>

            <div class="row mb-3">
                <div class="col col-md-6">
                    @include('components.form.prime_trust.input', ['label' => 'BIN de tarjeta (primeros 6 dígitos)', 'name' => 'bin', 'required' => true, 'value'=>isset($bin) ? $bin : '', 'minlength'=>6, 'maxlength'=>6, ])
                </div>
                <div class="col col-md-6">
                    @include('components.form.prime_trust.input', ['label' => 'Ingrese Número faltante de tarjeta', 'name' => 'tarjeta', 'required' => true, 'minlength'=>10, 'maxlength'=>10, 'value'=>isset($tarjeta) ? $tarjeta : '', 'type' => 'number'])
                </div>
            </div>

            <input type="text" hidden id="id" name="id" value="{!! $item->id !!}">

        </fieldset>
    </form>
</div>

<div class="modal-footer botones">
    <button type="button" class="btn btn-danger btn-lg" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-success btn-lg" id="cmdExe">
        <i class="fa fa-save"></i>
        Activar
    </button>
</div>

<script>

    var pagefunction = function () {

        $('.datepicker').datepicker({
            dateFormat: 'yy-mm-dd',
            prevText: '<i class="fa fa-chevron-left"></i>',
            nextText: '<i class="fa fa-chevron-right"></i>',
            changeMonth: true,
            changeYear: true
        });

        $('#cmdExe').on('click',function(e){
            e.preventDefault()
            $("#formulario").submit()

        })


        $("form#formulario").validate({
            // Rules for form validation
            rules: {},
            // Ajax form submition
            submitHandler: function (form) {
                $(".botones").hide();
                $(form).ajaxSubmit({
                    success: function (e) {
                        if(e.ok == true){
                            $("#remoteModal").modal("hide");
                            $(".botones").show();
                            $.smallBox({

                                title: "Mensaje",
                                content: "<i class='fa fa-clock-o'></i> <i> Solicitud actualizada exitosamente</i>",
                                color: "#37c441",
                                iconSmall: "fa fa-check fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                            mod.table.ajax.reload();
                        }else{
                            $(".botones").show();
                            $.smallBox({

                                title: "Error",
                                content: "<i class='fa fa-clock-o'></i> <i> "+ e.msg +"</i>",
                                color: "#b41e1e",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }

                    },
                    error: function (data) {
                        $(".botones").show();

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
                $(".botones").show();
                error.insertAfter(element.parent());
            }
        });

    }
    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);

</script>
