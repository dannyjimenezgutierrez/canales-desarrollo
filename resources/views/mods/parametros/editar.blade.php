<div class="modal-header">
    <h2 class="modal-title text-center">{!! $titulo !!} </h2>
</div>
<div class="modal-body">
    <form id="formulario" action="{!! $route !!}" method="POST"  class="smart-form">
        {{ csrf_field() }}
        <fieldset>

            <div class="row">
                <section class="col col-6">
                    <label class="">Nombre Parametro</label>
                    <label for="" class="input">
                        <i class="icon-append fa fa-credit-card"></i>
                        <strong><span class="txt-color-blue" id="limiteori">{!! $param->nombre !!}</span></strong>
                    </label>
                </section>
            </div>


            <div class="row">
                <div class="col col-md-6">
                    @if($param->tipo_switch == 1)
                        @include('components.form.prime_trust.input', ['label' => 'Valor de parametro', 'name' => 'valor', 'required' => true, 'value'=>isset($param->valor) ? $param->valor : ''])
                    @else
                        <label for="">Valor de parametro
                            <star class="star text-danger">*</star>
                        </label>
                        <select name="valor" id="valor" required class="form-control form-control-sm"
                                style="width: 100%;">
                            @if($param->valor == 1)
                                <option value="" selected disabled>Activado</option>
                            @else
                                <option value="" selected disabled>Desactivado</option>
                            @endif
                            <option value="1">Activado</option>
                            <option value="0">Desactivado</option>
                        </select>
                    @endif
                </div>
            </div>

            <input type="text" hidden id="cod_compass" name="id" value="{!! $param->id !!}">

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
        Guardar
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

                $(form).ajaxSubmit({
                    success: function (e) {
                        if(e.ok == true){
                            $("#remoteModal").modal("hide");
                            $(".botones").show();
                            $.smallBox({

                                title: "Mensaje",
                                content: "<i class='fa fa-clock-o'></i> <i> Se Creo la tarjeta exitosamente</i>",
                                color: "#37c441",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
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
                error.insertAfter(element.parent());
            }
        });

    }
    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);

</script>
