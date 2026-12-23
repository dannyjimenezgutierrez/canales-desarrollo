<style>
    .star {
        color: #FB404B;
    }
</style>

<div class="modal-header">
    <h3 class="modal-title">{{ $title }}</h3>
</div>
<div class="modal-body">

    <form id="formulario"  method="POST" action="{!! route($route) !!}">
        @csrf

        @if($method == 'create')
            @include('components.form.prime_trust.searchContact',['name'=>'contacto', 'label'=>'Busqueda Contacto Emisor  '])
        @else
            <div class="row">
                <div class="col-md-6">
                    @include('components.form.prime_trust.input',['name'=>'contacto1', 'label'=>'Contacto Emisor', 'disabled' => true, 'value' => $contactEmisor->name])
                </div>
            </div>
            <input hidden value="{{$id_trx}}" name="id_trx" id="id_trx">
        @endif
        <div class="row" style="margin-top: 15px">
            <div class="col-md-4">
                @include('components.form.prime_trust.select', ['label' => 'Criptomoneda', 'name' => 'asset', 'required' => true,'data'=>$cryptos, 'selected'=>isset($trasaction)?$trasaction->asset_id:''])
            </div>
            <div class="col-md-2">
                @include('components.form.prime_trust.select', ['label' => 'Tipo de Wallet', 'name' => 'wallet_type', 'required' => true,'data'=>['Hot'=>'hot', 'Cold'=>'cold'],'selected'=>isset($trasaction) && $trasaction->hot ? 'hot': 'cold'])
            </div>
            <div class="col-md-6 form-group">
                @include('components.form.prime_trust.inputmask', ['inputmask' => "'alias':'currency', 'autoUnmask':'true'", 'label' => 'Monto', 'name' => 'amount', 'required' => true,'value'=>isset($trasaction) ? $trasaction->amount : ''])
            </div>
        </div>

        <div class="row" style="margin-top: 15px">
            <div class="col-md-6">
                @include('components.form.prime_trust.input', ['label' => 'Wallet', 'name' => 'wallet', 'required' => true,'value'=>isset($methodTrx) ? $methodTrx->wallet_address : ''])
            </div>
            <div class="col-md-6">
                @include('components.form.prime_trust.input', ['label' => 'Alias del Contacto', 'name' => 'label', 'required' => true,'value'=>isset($methodTrx) ? $methodTrx->label : ''])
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

    $('#cmdSave').on('click', function (e) {
        e.preventDefault()
        $("#formulario").submit()
    })

    var pagefunction = function () {

        $("#formulario").validate({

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
                            $("#remoteModal").modal("hide");
                            $.smallBox({
                                title: "Exito",
                                content: "<i class='fa fa-clock-o'></i> <i> Creación de transferencia exitosa</i>",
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
