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
                        <strong><span class="txt-color-blue" id="limiteori">{!! $userTdp->nombre_usuario !!}</span></strong>
                    </label>
                </section>

                <div class="col col-md-6">
                    @include(
                    'components.form.prime_trust.select',
                    ['label' => 'Cuenta a debitar', 'name' => 'cuenta', 'data' => $cuentasFormated,'placeholder'=>'Seleccione', 'required' => true]
                    )
                </div>
            </div>

            <div class="row mb-3" style="margin-top: 1em;">
                <section class="col col-6">
                    <label class="">Tarjeta</label>
                    <label for="" class="input">
                        <i class="icon-append fa fa-credit-card"></i>
                        <strong><span class="txt-color-blue" id="tarejta">{!!   sprintf("%s-****-****-%s", substr($userTdp->tdc_num, 0, 4), substr($userTdp->tdc_num, -4))  !!}</span></strong>
                    </label>
                </section>

                <div class="col col-md-6">
                    @include('components.form.prime_trust.input', ['label' => 'Monto a recargar', 'name' => 'monto', 'required' => true, 'class'=>'money', "type" => "number"])
                </div>
            </div>


            <input type="text" hidden id="id" name="id" value="{!! $userTdp->id !!}">

        </fieldset>
    </form>
</div>

<div class="modal-footer botones">
    <button type="button" class="btn btn-danger " data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-success " id="cmdExe">
        <i class="fa fa-save"></i>
        Crear solicitud
    </button>
</div>

<script>

    var pagefunction = function () {


        $(".money").on({
            "focus": function (event) {
                $(event.target).select();
            },
            "keyup": function (event) {
                $(event.target).val(function (index, value) {

                    if (String(value).length > 2) {
                        let monto = value.replace(/\D/g, "")
                            .replace(/([0-9])([0-9]{2})$/, '$1.$2')
                            .replace(/\B(?=(\d{3})+(?!\d)\.?)/g, ",");

                        monto = monto.split(".")
                        let decimales = monto[1].replace(',', '');
                        return monto[0] + '.' + decimales;
                    } else {
                        return value;
                    }

                });

            }
        });

        $('#cmdExe').on('click',function(e){
            e.preventDefault()
            $("#formulario").submit()

        })


        $("#formulario").validate({
            // Rules for form validation
            // rules: {
            //     cuenta: {
            //         required: true
            //     },
            //     monto: {
            //         required: true
            //     }
            // },
            // messages: {
            //     cuenta: '<span class="text-danger">Requerido<span/>',
            //     monto: '<span class="text-danger">Requerido<span/>'
            // },

            // Ajax form submition
            submitHandler: function (form) {
                $('#cmdExe').attr('disabled', true)
                $(form).ajaxSubmit({
                    success: function (e) {
                        if(e.ok == true){
                            $("#remoteModal").modal("hide");
                            $('#cmdExe').attr('disabled', false)
                            $.smallBox({

                                title: "Mensaje",
                                content: "<i class='fa fa-clock-o'></i> <i> Solicitud de recarga creada con éxito</i>",
                                color: "#37c441",
                                iconSmall: "fa fa-check fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                            mod.table.ajax.reload();
                        }else{
                            $('#cmdExe').attr('disabled', false)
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
                        $('#cmdExe').attr('disabled', false)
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
                $('#cmdExe').attr('disabled', false)
                error.insertAfter(element.parent());
            }
        });

    }
    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);

</script>
