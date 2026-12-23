<style>
    .star {
        color: #FB404B;
    }
</style>

<div class="modal-header">
    <h3 class="modal-title">{{ $title }}</h3>
</div>

<div class="modal-body">


    <form id="parametro" method="POST" action="{!! route($route) !!}{!! isset($id)?'/'.$id : '' !!}">
        @csrf

        <div class="mb-3">
            <div class="row">
                <div class="col-md-3">
                    @include('components.form.prime_trust.input', [ 'label' => 'Nombre', 'name' => 'name', 'required' => true, 'maxlength'=>100,'value'=>(isset($parameter)?$parameter->nombre : '')])
                </div>
                <div class="col-md-3">
                    @include('components.form.prime_trust.input', [ 'label' => 'Valor', 'name' => 'value', 'required' => true,'maxlength'=>255,'value'=>(isset($parameter)?$parameter->valor : '')])
                </div>
                <div class="col-md-3">
                    @include('components.form.prime_trust.select', [ 'label' => 'Tipo', 'name' => 'type', 'required' => true,'data'=>['Porcentaje'=>'porcentaje','Monto'=>'monto','Texto'=>'texto'],'selected'=>(isset($parameter)?$parameter->tipo : '')])
                </div>
                <div class="col-md-3">
                    @include('components.form.prime_trust.select', [ 'label' => 'Estatus', 'name' => 'status', 'required' => true,'data'=>['Activo'=>1,'Inactivo'=>0], 'selected' => 1,'value'=>(isset($parameter)?$parameter->status : '')])
                </div>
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
        {!! $method == 'edit'? 'Editar':'Crear' !!}
    </button>
</div>
<script>
    pageSetUp();

    $('#cmdSave').on('click', function (e) {
        e.preventDefault()
        $("#parametro").submit()
    })

    var pagefunction = function () {

        $('#value').on('keyup',function (){
            var valor = $(this).val()
            if ($('#type').val() != 'texto' && $('#type').val() != 'porcentaje'){
                console.log(valor);
                valor = String(valor).replaceAll(/[^\d]/g, '')
                valor = parseFloat(valor) / 100;
                console.log(valor);
                $(this).val(formatMoney(valor))
            }
        })


        function formatMoney(amount, decimalCount = 2, decimal = ",", thousands = ".") {
            try {
                decimalCount = Math.abs(decimalCount);
                decimalCount = isNaN(decimalCount) ? 2 : decimalCount;

                const negativeSign = amount < 0 ? "-" : "";

                let i = parseInt(amount = Math.abs(Number(amount) || 0).toFixed(decimalCount)).toString();
                let j = (i.length > 3) ? i.length % 3 : 0;

                return negativeSign + (j ? i.substr(0, j) + thousands : '') + i.substr(j).replace(/(\d{3})(?=\d)/g, "$1" + thousands) + (decimalCount ? decimal + Math.abs(amount - i).toFixed(decimalCount).slice(2) : "");
            } catch (e) {
            }
        };

        $("#parametro").validate({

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

                var selectorVal = $('#value')
                var valor = selectorVal.val()
                valor.replace('.','')
                valor.replace(',','.')
                selectorVal.val(valor)

                $(form).ajaxSubmit({
                    success: function (resp) {
                        if (resp.ok) {
                            $.smallBox({
                                title: "Exito",
                                content: "<i class='fa fa-clock-o'></i> <i> Parametro {{$method =='create' ? 'creado': 'éditado'}}</i>",
                                color: "#37c441",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                            loadURL('{!! route('Prime_trust.parameters.view') !!}', mod.modal_content)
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

    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);

</script>
