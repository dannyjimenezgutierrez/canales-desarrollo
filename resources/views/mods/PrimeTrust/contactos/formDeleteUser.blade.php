<style>
    .star {
        color: #FB404B;
    }

    .d-none {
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
        <h2 class=" text-center" > ¿ Desea Borrar el usuario   <b>{!! $contact->name !!}</b> del sistema?</h2>
        <br>
        <p class="text-warning text-center"> <b>Atencion:</b> Al eliminar el usuario principal se eliminaran todos los contactos relacionados que este posea. </p>
        <form action="{!! route('Prime_trust.deleteContact') !!}" id="contacto">

            <input type="number" value="{!! $contact->id !!}" name="id" hidden readonly>

        </form>
    </div>


    <div class="modal-footer">
        <button type="button" class="btn btn-danger cerrar" data-dismiss="modal">
            <i class="fa fa-times"></i>
            Cerrar
        </button>
        <button type="button" class="btn btn-success" id="cmdSave">
            <i class="fa fa-check"></i>
            Borrar
        </button>

    </div>

</div>

<script>
    pageSetUp();

    var formData = '';


    $('#cmdSave').on('click', function (e) {
        e.preventDefault()
        $("#contacto").submit()
    })

    var pagefunction = function () {

        $("#date_birth").datepicker({
            dateFormat : "dd-mm-yy",
            prevText : '<i class="fa fa-chevron-left"></i>',
            nextText : '<i class="fa fa-chevron-right"></i>',
            changeYear: true,
            changeMonth: true
        });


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
                $.post('{!! route('Prime_trust.deleteContact') !!}', formData, function (response) {

                    if (response.ok) {
                        $.smallBox({
                            title: "Contacto eliminado con Exito",
                            content: "<i class='fa fa-clock-o'></i> <i>Contatco borrado exitosamente</i>",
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
