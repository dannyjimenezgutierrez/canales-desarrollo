<div class="modal-header">
    <h4 class="m-0">{!! $titulo !!}</h4>
</div>


<div class="modal-body">

    <h3 class="text-center" style="color: #06c70a; font-weight: bold;"> ¿Está seguro que desea aceptar la solicitud de recarga?</h3>

    <form id="formulario" class="smart-form" action="{!! $route !!}"  method="POST">
        {{ csrf_field() }}
        <fieldset>
            <div class="row">
                @include('components.form.span', ['label'=>'Nombre Usuario:', 'value'=>$td->nombre_usuario])
                @include('components.form.span', ['label'=>'Tarjeta:', 'value'=> sprintf("%s-****-****-%s", substr($td->tdc_num, 0, 4), substr($td->tdc_num, -4))])
            </div>
            <div class="row">
                @include('components.form.span', ['label'=>'Cuenta a debitar:', 'value'=>$td->cuenta_debito])
                @include('components.form.span', ['label'=>'Monto de solicitud:', 'value'=>number_format($td->monto, 2)])
            </div>

        </fieldset>
        <input type="text" hidden id="cod_compass" name="id" value="{!! $td->id !!}">

    </form>
</div>


<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-success" id="cmdExe">
        <i class="fa fa-save"></i>
        Aceptar
    </button>
</div>

<script>
    var pagefunction = function () {

    $('#cmdExe').on('click',function(e){
        e.preventDefault()
        $(".modal-footer").hide();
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
                        $(".modal-footer").show();
                        $.smallBox({

                            title: "Mensaje",
                            content: "<i class='fa fa-clock-o'></i> <i> Solicitud actualizada exitosamente</i>",
                            color: "#37c441",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        mod.table.ajax.reload();
                    }else{
                        $(".modal-footer").show();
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
                    $(".modal-footer").show();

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
