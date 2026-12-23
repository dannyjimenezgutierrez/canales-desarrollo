<style>
    .lds-dual-ring {
        display: inline-block;
        width: 50px;
        height: 50px;
        display: none;
        position: absolute;
    }

    .lds-dual-ring:after {
        content: " ";
        display: block;
        width: 20px;
        height: 20px;
        margin: 8px;
        border-radius: 50%;
        border: 6px solid #999999;
        border-color: #999999 transparent #999999 transparent;
        animation: lds-dual-ring 1.2s linear infinite;
    }

    @keyframes lds-dual-ring {
        0% {
            transform: rotate(0deg);
        }
        100% {
            transform: rotate(360deg);
        }
    }

</style>

<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">

    <form id="formulario" action="{!! $route !!}" method="post" class="smart-form" novalidate="novalidate">
        {{ csrf_field() }}

        @if($oper == 'edit')
            {{ method_field('PUT') }}
        @endif
        <fieldset>
            <div class="row">

                @include('components.form.select', ['label'=>'PAIS', 'name'=>'per_spais', 'data'=>$paises, 'selected' =>(isset($item->per_spais) && $item->per_spais!="")?$item->per_spais:"", 'required'=>'true' , 'col'=>'6' ])

                @include('components.form.text', ['label'=>'IDENTIFICACION PAIS (RIF/PASSAPORTE)', 'name'=>'per_sid_pais', 'value' =>(isset($item->per_sid_pais) && $item->per_sid_pais!="")?$item->per_sid_pais:"", 'required'=>'true' , 'col'=>'6' ])

                @include('components.form.text', ['label'=>'NOMBRE', 'name'=>'per_sncorto', 'value' =>(isset($item->per_sncorto) && $item->per_sncorto!="")?$item->per_sncorto:"", 'required'=>'true' , 'col'=>'6' ])

                @include('components.form.select', ['label'=>'TIPO PERSONAS J/N', 'inverse' => true, 'name'=>'per_ctipo', 'data' => ['J' => 'JURIDICA', 'N'=>'NATURAL'], 'selected' =>(isset($item->per_ctipo) && $item->per_ctipo!="")?$item->per_ctipo:"", 'required'=>'true' , 'col'=>'6' ])

                @include('components.form.text', ['label'=>'TELEFONO', 'name'=>'per_stelefono', 'value' =>(isset($item->per_stelefono) && $item->per_stelefono!="")?$item->per_stelefono:"",  'col'=>'6' ])

                @include('components.form.textarea', ['label'=>'DIRECCION', 'name'=>'per_direccion_ba', 'value' =>(isset($item->per_direccion_ba) && $item->per_direccion_ba!="")?$item->per_direccion_ba:"",'required'=>'true',  'col'=>'6' ])
                @include('components.form.text', ['label'=>'CORREO', 'name'=>'per_correo_ba', 'value' =>(isset($item->per_correo_ba) && $item->per_correo_ba!="")?$item->per_correo_ba:"", 'required'=>'true', 'col'=>'6' ])
                @include('components.form.text', ['label'=>'ACCIONISTAS', 'name'=>'per_accionistas_ba', 'value' =>(isset($item->per_accionistas_ba) && $item->per_accionistas_ba!="")?$item->per_accionistas_ba:"", 'col'=>'6' ])

                @include('components.form.text', ['label'=>'OTRO', 'name'=>'per_sid_otro', 'value' =>(isset($item->per_sid_otro) && $item->per_sid_otro!="")?$item->per_sid_otro:"",  'col'=>'6' ])

                @include('components.form.textarea', ['label'=>'NOTAS', 'name'=>'per_snotas', 'value' =>(isset($item->per_snotas) && $item->per_snotas!="")?$item->per_snotas:"",  'col'=>'6' ])

                <input type="text" id="per_nombre_ba" name="per_nombre_ba" hidden>
                <input type="text" id="per_emailofic_ba" name="per_emailofic_ba" hidden>
                <input type="text" id="per_apellido_ba" name="per_apellido_ba" hidden>
                <input type="text" id="per_tipo_per_ba" name="per_tipo_per_ba" hidden>
                <input type="text" id="per_nacionalidad_ba" name="per_nacionalidad_ba" hidden>


                <section class="col col-6">
                    <section class="">
                        <button class="btn btn-primary btn-lg" id="cmdBuscar"><i class="fa fa-search"></i> Buscar en
                            Bancamiga
                        </button>
                        <span class="lds-dual-ring" id="loader"></span>
                        <div class="container d-block">
                            <span id="mensaje"></span>
                        </div>
                    </section>
                    `
                </section>

            </div>
        </fieldset>
    </form>

</div>
<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-primary" id="cmdExe">
        <i class="fa fa-save"></i>
        Guardar
    </button>
</div>

<script>
    // Load form valisation dependency

    pageSetUp();

    var pagefunction = function () {

        $("#cmdBuscar").on('click', function (e) {
            e.preventDefault();

            var tipo = $("#per_ctipo").val();
            if (tipo === 'N') {
                tipo = 'V'
            }
            var documento = $("#per_sid_pais").val();
            $("#mensaje").text('Buscando data ...');
            $("#loader").css('display', 'inline');

            $.post('{!! route('perpersonas.consultabancamiga') !!}', {
                'tipo': tipo,
                'documento': documento,
            }, function (json) {

                $("#mensaje").text('');
                if (json.R == true) {


                    if (json.data.CODIGOERROR === '104') {

                        $.smallBox({
                            title: "Error",
                            content: "Usuario no encontrado",
                            color: "#F32110",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        $("#loader").css('display', 'none');


                    } else {

                        $.smallBox({
                            title: "EXITO",
                            content: "Usuario encontrado",
                            color: "#52BF46",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        $("#loader").css('display', 'none');

                        var banco_1 = '';
                        json.productos.PROD.forEach(e => {
                            if (e.NOMBRE == 'Cuenta Corriente Amiga') {
                                banco_1 = e.NUMERO;
                            }
                        });


                        $("#per_sncorto").val(json.data.NOMBRE);
                        $("#per_nombre_ba").val(json.data.NOMBRE);
                        $("#per_apellido_ba").val(json.data.APELLIDO);
                        $("#per_direccion_ba").val(json.data.DIRECCION_SECUNDARIA);
                        $("#per_stelefono").val(json.data.CELULAR_PPAL);
                        $("#per_correo_ba").val(json.data.CORREO);
                        $("#per_nacionalidad_ba").val(json.data.NACIONALIDAD);
                        $("#per_emailofic_ba").val(json.data.OFICINA_EMAIL);
                        $("#per_tipo_per_ba").val(json.data.TIPO_PERSONA);

                        if (json.data.CODIGOERROR) {
                            $("#mensaje").text('Usuario no encontrado');
                        }

                    }
                }

                if (json.R == false) {
                    $.smallBox({
                        title: "Error",
                        content: "Coloque tipo de persona y documento(rif/pasaporte) validos",
                        color: "#F32110",
                        iconSmall: "fa fa-times fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                    $("#loader").css('display', 'none');

                }

            }, 'json');

        })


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
                            title: "EXITO",
                            content: "<i class='fa fa-clock-o'></i> <i> El registro fue guardado con exito...</i>",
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
