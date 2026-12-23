<style>
    .star {
        color: #FB404B;
    }
    .d-none{
        display: none !important;
    }
</style>
<div id="containerForm">
    <div class="modal-header">
        <h3 class="modal-title">
            {{ $title }}
        </h3>
    </div>
    <div class="modal-body">
        <h4 class="text-center text-warning"><b>¿ESTA SEGURO DE QUE DESEA ENVIAR LA SOLICITUD?</b></h4>

        <form action="" id="contacto" hidden>
            <input type="text" name="id" value="{!! $contact->id !!}">
        </form>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-danger cerrar" data-dismiss="modal">
            <i class="fa fa-times"></i>
            Cerrar
        </button>
        <button type="button" class="btn btn-success" id="cmdSave">
            <i class="fa fa-check"></i>
            Enviar
        </button>

    </div>
</div>
<div id="containerContrato" hidden>
    <div class="modal-header">
        <h3 class="modal-title">Vista previa contrato</h3>
    </div>
    <div class="modal-body" id="modal-body2">

    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-danger cerrar" onclick="mod.volver()"><i class="fa fa-arrow-left"></i>
            Atrás
        </button>
        <button type="button" hidden class="btn btn-primary" id="cmdAccept" onclick="mod.contacto(this)"><i
                class="fa fa-check"></i>Aceptar Contrato
        </button>
    </div>
    <script>
        pageSetUp();

        var formData = '';
        $('#cmdSave').on('click', function (){

            formData = $("form").serializeArray();
            $('.modal-footer').attr('hidden', true)
            $.post('{!! $route !!}', formData, function (response) {

                if (response.ok) {
                    $('#modal-body2').replaceWith('<div class="modal-body" id="modal-body2"><div class="card" style="padding: 5px; overflow-y: auto; height: 600px">' + response.contenido.data.attributes.content + '</div></div>')
                    $('#containerContrato').attr('hidden', false)
                    $('#containerForm').attr('hidden', true)

                } else {
                    $.smallBox({
                        title: "Error",
                        content: "<i class='fa fa-clock-o'></i> <i>" + response.message + "...</i>",
                        color: "#C46A69",
                        iconSmall: "fa fa-times fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                }
                $('.modal-footer').attr('hidden', false)
            });

        });



        var pagefunction = function () {

            mod.volver = function () {
                $('#containerContrato').attr('hidden', true)
                $('#containerForm').attr('hidden', false)
            }




            mod.contacto = function () {
                $('.modal-footer').attr('hidden', true)
                $.post('{!! route('Prime_trust.enviar_pt') !!}', formData, function (response) {
                    if (response.ok) {
                        $.smallBox({
                            title: "Contacto Creado con Exito",
                            content: "<i class='fa fa-clock-o'></i> <i>Compañia creada exitosamente</i>",
                            color: "#157e0e",
                            iconSmall: "fa fa-check fa-2x fadeInRight animated",
                            timeout: 4000
                        });

                        mod.table.ajax.reload();
                        $(".cerrar").trigger("click");

                    } else {
                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>" + response.message + "...</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        $('.modal-footer').attr('hidden', false)
                    }
                });
            }

            $("#contacto").validate({

                // Rules for form validation
                rules: {},
                // messages:{
                //     usuario:'Ingrese un usuario',
                //     cartera:'Ingrese un número de cartera',
                //     monto:{
                //         required:'Ingrese un monto valido',
                //         min:'Ingrese un monto mayor a 0'
                //     },
                //     descripcion:'Ingrese una descripción',
                //     nombreBenef:'Ingrese el nombre del Beneficiario',
                //     numeroCuentaBenef:'Ingrese el número de cuenta del beneficiario',
                //     tran_benef_country:'Ingrese el país del beneficiario',
                //     direccionBenef:'Ingrese la dirección del beneficiario'
                // },
                // Ajax form submition
                submitHandler: function (form) {

                    formData = $("form").serializeArray();
                    $('.modal-footer').attr('hidden', true)
                    $.post('{!! route('Prime_trust.contactos.crear.cuenta.company') !!}', formData, function (response) {
                        if (response.ok) {
                            $.smallBox({
                                title: "Contacto Creado con Exito",
                                content: "<i class='fa fa-clock-o'></i> <i>Compañia creada exitosamente</i>",
                                color: "#157e0e",
                                iconSmall: "fa fa-check fa-2x fadeInRight animated",
                                timeout: 4000
                            });

                            mod.table.ajax.reload();
                            $(".cerrar").trigger("click");

                        } else {
                            $.smallBox({
                                title: "Error",
                                content: "<i class='fa fa-clock-o'></i> <i>" + response.message + "...</i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                            $('.modal-footer').attr('hidden', false)
                        }
                    });


                    {{--$.post('{!! $route !!}', formData, function (response) {--}}

                    {{--    if (response.ok) {--}}
                    {{--        @if($type == 'create')--}}
                    {{--        $('#modal-body2').replaceWith('<div class="modal-body" id="modal-body2"><div class="card" style="padding: 5px; overflow-y: auto; height: 600px">' + response.contenido.data.attributes.content + '</div></div>')--}}
                    {{--        $('#containerContrato').attr('hidden', false)--}}
                    {{--        $('#containerForm').attr('hidden', true)--}}
                    {{--        @else--}}
                    {{--        $.smallBox({--}}
                    {{--            title: "Contacto Editado Exitosamente",--}}
                    {{--            color: "#157e0e",--}}
                    {{--            iconSmall: "fa fa-check fa-2x fadeInRight animated",--}}
                    {{--            timeout: 4000--}}
                    {{--        });--}}
                    {{--        mod.table.ajax.reload();--}}
                    {{--        $("#remoteModal").modal("hide");--}}
                    {{--        @endif--}}
                    {{--    } else {--}}
                    {{--        $.smallBox({--}}
                    {{--            title: "Error",--}}
                    {{--            content: "<i class='fa fa-clock-o'></i> <i>" + response.message + "...</i>",--}}
                    {{--            color: "#C46A69",--}}
                    {{--            iconSmall: "fa fa-times fa-2x fadeInRight animated",--}}
                    {{--            timeout: 4000--}}
                    {{--        });--}}
                    {{--    }--}}
                    {{--    $('.modal-footer').attr('hidden', false)--}}
                    {{--});--}}
                },
                // Do not change code below
                errorPlacement: function (error, element) {
                    error.insertAfter(element);
                }
            });


        }



        // Load form valisation dependency
        loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);

        pagefunction();
    </script>
</div>
