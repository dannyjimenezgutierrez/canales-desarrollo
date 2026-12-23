<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">

    <form id="formulario" action="{!! $route !!}" method="post" class="smart-form" novalidate="novalidate">
        {{ csrf_field() }}

        @if($oper == 'edit')
            {{ method_field('PUT') }}
        @endif
            <div class="row mb-2">

                <div class="col col-6">
                    @include('components.form.prime_trust.input', ['label'=>'STP. CUENTA','name'=> 'cus_stp_cuenta', 'value'=> (isset($item->cus_stp_cuenta) && $item->cus_stp_cuenta != "")?$item->cus_stp_cuenta:"",'required' => true])

                </div>

                <div class="col col-6">
                    @include('components.form.prime_trust.input', ['label'=>'NUMERO','name'=> 'cus_snumero', 'value'=> (isset($item->cus_snumero) && $item->cus_snumero != "")?$item->cus_snumero:"",'required' => true])
                </div>

            </div>

            <div class="row mb-2">

                    @include('components.form.select2', ['label'=>'BANCO CUSTODIO','name'=> 'cus_icustodio', 'selected' => (isset($item->cus_icustodio) && $item->cus_icustodio != "")?$item->cus_icustodio:"", 'data'=>\App\Models\tbl_itt_personas::select(\Illuminate\Support\Facades\DB::raw('per_icodigo as value, per_sncorto as label'))->get(), 'required' => true])

                <section class="col col-6">
{{--                    @include('components.form.prime_trust.select', ['label'=>'BANCO EXCHANGE','name'=> 'cus_itipo', 'selected' => (isset($item->cus_itipo) && $item->cus_itipo != "")?$item->cus_itipo:"", 'data'=>['NO'=>'0', 'SI'=>'1'], 'required' => true])--}}
                    <label for="cus_itipo" class="label">BANCO EXCHANGE <star class="star text-danger">*</star></label>
                    <select name="cus_itipo"  id="cus_itipo" required  class="form-control ">
                        @if(isset($item))
                            @if($item->cus_itipo == 1)
                                <option value="{!! $item->cus_itipo !!}" selected >SI</option>
                                <option value="0">NO</option>

                            @else
                                <option value="{!! $item->cus_itipo !!}" selected>NO</option>
                                <option value="1">SI</option>
                            @endif
                        @else
                            <option value="" selected disabled>Seleccione una opcion</option>
                            <option value="0" >NO</option>
                            <option value="1">SI</option>
                        @endif

                    </select>
                </section>


            </div>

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

    var pagefunction = function () {

        $("#cmdExe").on('click', function () {
            $("form#formulario").submit();
        });

        // Registration validation script
        $("form#formulario").validate({
            // Rules for form validation
            rules: {
                cus_stp_cuenta: {
                    required:true,
                },
                cus_snumero: {
                    required:true,
                },
                cus_icustodio: {
                    required:true,
                },
                cus_itipo: {
                    required:true,
                },
            },
            messages:{
                cus_stp_cuenta:'<span class="text-danger">Complete el campo requerido<span/>',
                cus_snumero:'<span class="text-danger">Complete el campo requerido<span/>',
                cus_icustodio:'<span class="text-danger">Complete el campo requerido<span/>',
                cus_itipo:'<span class="text-danger">Complete el campo requerido<span/>',
            },
            // Ajax form submition
            submitHandler: function (form) {

                $(form).ajaxSubmit({
                    success: function () {
                        $("#remoteModal").modal("hide");
                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i> El registro fue agregado...</i>",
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
