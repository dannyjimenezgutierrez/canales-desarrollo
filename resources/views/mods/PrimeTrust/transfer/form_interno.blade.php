<style>
    .star{
        color: #FB404B;
    }
</style>

<div class="modal-header">
    <h3 class="modal-title">{{ $title }}</h3>
</div>

<div class="modal-body">
    <form id="interna" action="{!! route($route) !!}" method="POST">
        <div>
            @if($method == 'edit')
                <div class="row">
                    <div class="col-md-6">
                        @include('components.form.prime_trust.input',['name'=>'contacto1', 'label'=>'Contacto Emisor', 'disabled' => true, 'value' => $contactEmisor->name])
                    </div>
                    <div class="col-md-6">
                        @include('components.form.prime_trust.input',['name'=>'contacto2', 'label'=>'Contacto Receptor', 'disabled' => true, 'value' => $contactReceptor->name])
                    </div>
                </div>
                <input hidden value="{{$id_trx}}" name="id_trx" id="id_trx">
            @else
                @include('components.form.prime_trust.searchContact',['name'=>'contacto', 'label'=>'Busqueda Contacto Emisor  '])
                @include('components.form.prime_trust.searchContact',['name'=>'contacto2', 'label'=>'Busqueda Contacto Receptor  '])
            @endif
            <div class="row">
                <div class="col-md-6 form-group">
                    @include('components.form.prime_trust.inputmask', ['inputmask' => "'alias':'currency', 'autoUnmask':'true'", 'label' => 'Monto', 'name' => 'monto', 'required' => true, 'value'=> isset($trasaction) ? $trasaction->amount : ''])
                </div>
                <div class="col-md-6 form-group">
                    @include('components.form.prime_trust.input',['name'=>'referencia', 'label'=>'Referencia', 'maxlength'=>150,'required' => true, 'value'=> isset($trasaction) ? $trasaction->reference : ''])
                </div>
            </div>
        </div>
    </form>

</div>
<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-success" id="cmdSave">
        <i class="fa fa-check"></i>
        {!! $method == 'edit' ? 'Editar': 'Crear' !!}
    </button>
</div>

<script>
    pageSetUp();

    $('#cmdSave').on('click',function (e){
        e.preventDefault()
        $("#interna").submit()
    })

    var pagefunction = function () {


        @if(isset($method) && $method == 'edit')

        @endif

        $("#interna").validate({

            // Rules for form validation
            rules: {
                monto:{
                    min:0.01
                }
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
                            $("#remoteModal").modal("hide");
                            $.smallBox({
                                title: "Exito",
                                content: "<i class='fa fa-clock-o'></i> <i> Transferencia creada exitosamente</i>",
                                color: "#37c441",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                            mod.table.ajax.reload();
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
                            content: "<i class='fa fa-clock-o'></i> <i>" + resp.message + "...</i>",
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
    }

    // Load form valisation dependency
    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);

    pagefunction();
</script>
