<style>
    .star {
        color: #FB404B;
    }
</style>

<div class="modal-header">
    <h3 class="modal-title">{{ $title }}</h3>
</div>
<div class="modal-body">

    <form id="contacto" method="POST" action="{!! $route!!}" >
        @csrf
        @if($oper == 'create')
            <div class="row">
                <div class="col-md-4">
                    @include('components.form.prime_trust.select',['name'=>'contact_type','data'=>['Contacto Natural'=>'natural_person','Empresa'=>'company'],'label'=>'Tipo de Contacto'])
                </div>
            </div>
            <hr>
        @endif

        <div id="form-container">
            @if($oper == 'edit')
                @if($contact->contact_type == 'natural_person')
                    @include('components.form.prime_trust.naturalContact',['contact'=>$contact ])
                    <input type="text" hidden name="contact_type" value="natural_person">
                @else
                    <input type="text" hidden name="contact_type" value="company">
                    @include('components.form.prime_trust.companyContact',['contact'=>$contact,'contactRelated'=>isset($contactRelated) ? $contactRelated : null])
                @endif
            @else
                @include('components.form.prime_trust.naturalContact')
            @endif
        </div>
    </form>

</div>
<div class="modal-footer">
    <button type="button" class="btn btn-danger cerrar"  id="cmdBack">
        <i class="fa fa-times"></i>
        Regresar
    </button>
    <button type="button" class="btn btn-success" id="cmdSave">
        <i class="fa fa-check"></i>
        Crear
    </button>

</div>
<script>
    pageSetUp();

    $("#cmdBack").click(function (){
        loadURL("{{$redirect}}",mod.modal_content)
    })

    $('#cmdSave').on('click', function (e) {
        e.preventDefault()


        $("#contacto").submit()

    })

    $("#percentage").on('keyup',function (){
        var valor = $(this).val()
        if (valor > 100){
            $("#percentage").val(valor.substr(0,valor.length - 1))
            return;
        }
        var re = new RegExp("^([0-9]{0,3})$");
        if(re.test(valor)) {
            $("#percentage").val(valor)
        }
        else{
            if (valor.length == 1){
                $("#percentage").val('')
            }else{
                $("#percentage").val(valor.substr(0,valor.length - 1))
            }
        }
    })

    $("#contact_type").change(function (e){
        var valor = $(this).val()
        var contain = $("#form-container")

        @if($oper == 'create')
        var id = '{!! $userPrime->id !!}'
        loadURL("{{route('Prime_trust.createRelated.type')}}/"+valor+"/"+id,contain)

        @else
        loadURL("{{route('Prime_trust.createRelated.type')}}/"+valor,contain)
        @endif

    })

    var formData = '';

    var pagefunction = function () {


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
                $('.modal-footer').attr('hidden', true)
                $(form).ajaxSubmit({
                    success: function (resp) {
                        if (resp.ok) {
                            $("#remoteModal").modal("hide");
                            $.smallBox({
                                title: "Exito",
                                content: "<i class='fa fa-clock-o'></i> <i> Usuario relacionado creado exitosamente</i>",
                                color: "#37c441",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });

                            mod.table.ajax.reload()

                        }
                        else{
                            $.smallBox({
                                title: "Error",
                                content: "<i class='fa fa-clock-o'></i> <i>" + resp.message + "...</i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                            $('.modal-footer').attr('hidden', false)
                        }
                    },
                    error: function (data) {

                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>" + resp.message + "...</i>",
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


        $("#edit").validate({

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
                $.post('{!! $route !!}', formData, function (response) {
                    if (response.ok) {
                        $.smallBox({
                            title: "Contacto Creado con Exito",
                            content: "<i class='fa fa-clock-o'></i> <i>Usuario relacionado Editado exitosamente</i>",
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
