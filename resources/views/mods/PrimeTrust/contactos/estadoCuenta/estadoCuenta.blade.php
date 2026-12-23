<style>
    .star {
        color: #FB404B;
    }
</style>

<div class="modal-header">
    <div class="col-md-6 text-left">
        <h3 class="modal-title">{{ $title }}</h3>
    </div>
</div>
<div class="modal-body">
    <form id="estadoCuenta" action="{!! route("Prime_trust.contactos.estado.cuenta.generate") !!}" method="POST">
        @include('components.form.prime_trust.searchContact',['name'=>'contacto', 'label'=>'Busqueda Contacto Emisor'])
        <div class="row">
            <div class="col-md-4">
                @include('components.form.prime_trust.input', ['date_format' =>'mm-yyyy', 'class'=>'', 'label' => 'Mes a consultar', 'name' => 'fecha', 'required' => true])
            </div>
        </div>
    </form>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-danger cerrar" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-success" id="cmdSave">
        <i class="fa fa-check"></i>
        Crear
    </button>

</div>

<script>
    pageSetUp();

    $('#cmdSave').on('click',function (e){
        e.preventDefault()
        $("#estadoCuenta").submit()
    })

    var pagefunction = function () {

        $("#fecha").datepicker({
            dateFormat : "mm-yy",
            prevText : '<i class="fa fa-chevron-left"></i>',
            nextText : '<i class="fa fa-chevron-right"></i>',
            changeYear: true,
            changeMonth: true
        });

        $("#estadoCuenta").validate({

            // Rules for form validation
            rules: {
            },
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
                $('.modal-footer').attr('hidden', true)
                $(form).ajaxSubmit({
                    success: function (resp) {
                        $('.modal-footer').attr('hidden', false)
                        if (resp.ok) {
                            window.open(resp.url);
                            $("#remoteModal").modal("hide");
                        }
                        else{
                            $.smallBox({
                                title: "Error",
                                content: "<i class='fa fa-clock-o'></i> <i>" + resp.message + "...</i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }
                    },
                    error: function (data) {
                        $('.modal-footer').attr('hidden', false)
                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>" + data.message + "...</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });

                    }
                });

            },
            // Do not change code below
            errorPlacement: function (error, element) {
                error.insertAfter(element);
            }
        });
    };

    // Load form valisation dependency
    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);
    pagefunction();
</script>
