<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">

    <form id="formulario" action="{!! $route !!}" method="post" class="smart-form" novalidate="novalidate">
        {{ csrf_field() }}

        @include('components.form.hidden', ['name'=>'coord_cod', 'value' =>(isset($item->coord_cod) && $item->coord_cod != "")?$item->coord_cod:""])

        @if($oper == 'edit')
            {{ method_field('PUT') }}
        @endif
        <fieldset>
            <div class="row">
                @include('components.form.select', ['label'=>'Status', 'name'=>'coord_status', 'data'=>['INACTIVO'=>0,'ACTIVO'=>1], 'selected' =>(isset($item->coord_status) && $item->coord_status != "")?$item->coord_status:"", 'required' => 'true'])
                @include('components.form.select', ['label'=>'Moneda', 'name'=>'coord_moneda', 'selected' =>(isset($item->coord_moneda) && $item->coord_moneda != "")?$item->coord_moneda:"", 'required' => 'true', 'col'=>'6', 'data'=>['USD'=>'USD','EUR'=>'EUR','GBP'=>'GBP', 'CAD'=>'CAD']])

            </div>

            <div class="container-fluid">

                <ul id="myTab1" class="nav nav-tabs">
                    <li class="active">
                        <a href="#s1" data-toggle="tab"> Beneficiario</a>
                    </li>
                    <li class="">
                        <a href="#s2" data-toggle="tab"> Banco Beneficiario</a>
                    </li>
                    <li class="">
                        <a href="#s3" data-toggle="tab"> Banco Intermediario</a>
                    </li>
                </ul>
                <div id="myTabContent1" class="tab-content padding-10">
                    <div class="tab-pane fade in active" id="s1">

                        <div class="row">
                            @include('components.form.checkbox', ['label'=>'Mostarr Juridiccion', 'name'=>'cmu_coord_jurisdictions', 'checked' =>(isset($item->cmu_coord_jurisdictions) && $item->cmu_coord_jurisdictions == true)?true:false, 'col'=>'6'])
                        </div>
                        <div class="row">
                            @include('components.form.text', ['label'=>'Nombre', 'name'=>'coord_benef_nomb', 'value' =>(isset($item->coord_benef_nomb) && $item->coord_benef_nomb != "")?$item->coord_benef_nomb:"", 'col'=>'6'])
                            @include('components.form.text', ['label'=>'Dirección', 'name'=>'coord_benef_dir', 'value' =>(isset($item->coord_benef_dir) && $item->coord_benef_dir != "")?$item->coord_benef_dir:"", 'col'=>'6'])
                        </div>
                        <div class="row">
                            @include('components.form.text', ['label'=>'Referencia', 'name'=>'coord_benef_ref', 'value' =>(isset($item->coord_benef_ref) && $item->coord_benef_ref != "")?$item->coord_benef_ref:"", 'col'=>'6'])
                            @include('components.form.text', ['label'=>'Número de Cuenta', 'name'=>'coord_benef_cuenta', 'value' =>(isset($item->coord_benef_cuenta) && $item->coord_benef_cuenta != "")?$item->coord_benef_cuenta:""])
                        </div>
                        <div class="row">
                            @include('components.form.select', ['label'=>'País', 'name'=>'coord_benef_pais', 'data'=>$paises,  'selected' =>(isset($item->coord_benef_pais) && $item->coord_benef_pais != "")?$item->coord_benef_pais:"", 'col'=>'4'])
                            @include('components.form.text', ['label'=>'Código postal', 'name'=>'coord_benef_zipcode', 'value' =>(isset($item->coord_benef_zipcode) && $item->coord_benef_zipcode != "")?$item->coord_benef_zipcode:"", 'col'=>'4'])
                            @include('components.form.text', ['label'=>'Ciudad', 'name'=>'coord_benef_ciudad', 'value' =>(isset($item->coord_benef_ciudad) && $item->coord_benef_ciudad != "")?$item->coord_benef_ciudad:"", 'col'=>'4'])
                        </div>
                        <div class="row">
                            @include('components.form.text', ['label'=>'Número IBAN', 'name'=>'coord_benef_iban', 'value' =>(isset($item->coord_benef_iban) && $item->coord_benef_iban != "")?$item->coord_benef_iban:"", 'col'=>'4'])
                            @include('components.form.text', ['label'=>'Número ABA', 'name'=>'coord_benef_aba', 'value' =>(isset($item->coord_benef_aba) && $item->coord_benef_aba != "")?$item->coord_benef_aba:"", 'col'=>'4'])
                            @include('components.form.text', ['label'=>'Número SWIFT', 'name'=>'coord_benef_swift', 'value' =>(isset($item->coord_benef_swift) && $item->coord_benef_swift != "")?$item->coord_benef_swift:"", 'col'=>'4'])
                        </div>


                    </div>
                    <div class="tab-pane fade" id="s2">
                        <div class="row">
                            @include('components.form.text', ['label'=>'Número de Cuenta', 'name'=>'coord_bco1_cuenta', 'value' =>(isset($item->coord_bco1_cuenta) && $item->coord_bco1_cuenta != "")?$item->coord_bco1_cuenta:""])
                        </div>
                        <div class="row">
                            @include('components.form.text', ['label'=>'Nombre', 'name'=>'coord_bco1_nomb', 'value' =>(isset($item->coord_bco1_nomb) && $item->coord_bco1_nomb != "")?$item->coord_bco1_nomb:"", 'col'=>'6'])
                            @include('components.form.text', ['label'=>'Dirección', 'name'=>'coord_bco1_dir', 'value' =>(isset($item->coord_bco1_dir) && $item->coord_bco1_dir != "")?$item->coord_bco1_dir:"", 'col'=>'6'])
                        </div>
                        <div class="row">
                            @include('components.form.select', ['label'=>'País', 'name'=>'coord_bco1_pais', 'data'=>$paises,  'selected' =>(isset($item->coord_bco1_pais) && $item->coord_bco1_pais != "")?$item->coord_bco1_pais:"", 'col'=>'4'])
                            @include('components.form.text', ['label'=>'Código postal', 'name'=>'coord_bco1_zipcode', 'value' =>(isset($item->coord_bco1_zipcode) && $item->coord_bco1_zipcode != "")?$item->coord_bco1_zipcode:"", 'col'=>'4'])
                            @include('components.form.text', ['label'=>'Ciudad', 'name'=>'coord_bco1_ciudad', 'value' =>(isset($item->coord_bco1_ciudad) && $item->coord_bco1_ciudad != "")?$item->coord_bco1_ciudad:"", 'col'=>'4'])
                        </div>
                        <div class="row">
                            @include('components.form.text', ['label'=>'Número de IBAN', 'name'=>'coord_bco1_iban', 'value' =>(isset($item->coord_bco1_iban) && $item->coord_bco1_iban != "")?$item->coord_bco1_iban:"", 'col'=>'4'])
                            @include('components.form.text', ['label'=>'Número de ABA', 'name'=>'coord_bco1_aba', 'value' =>(isset($item->coord_bco1_aba) && $item->coord_bco1_aba != "")?$item->coord_bco1_aba:"", 'col'=>'4'])
                            @include('components.form.text', ['label'=>'Número de SWIFT', 'name'=>'coord_bco1_swift', 'value' =>(isset($item->coord_bco1_swift) && $item->coord_bco1_swift != "")?$item->coord_bco1_swift:"", 'col'=>'4'])
                        </div>
                    </div>
                    <div class="tab-pane fade" id="s3">

                        <div class="row">
                            @include('components.form.text', ['label'=>'Número de Cuenta', 'name'=>'coord_bco2_cuenta', 'value' =>(isset($item->coord_bco2_cuenta) && $item->coord_bco2_cuenta != "")?$item->coord_bco2_cuenta:""])
                        </div>

                        <div class="row">
                            @include('components.form.text', ['label'=>'Nombre', 'name'=>'coord_bco2_nomb', 'value' =>(isset($item->coord_bco2_nomb) && $item->coord_bco2_nomb != "")?$item->coord_bco2_nomb:"", 'col'=>'6'])
                            @include('components.form.text', ['label'=>'Dirección', 'name'=>'coord_bco2_dir', 'value' =>(isset($item->coord_bco2_dir) && $item->coord_bco2_dir != "")?$item->coord_bco2_dir:"", 'col'=>'6'])
                        </div>

                        <div class="row">
                            @include('components.form.select', ['label'=>'País', 'name'=>'coord_bco2_pais', 'data'=>$paises,  'selected' =>(isset($item->coord_bco2_pais) && $item->coord_bco2_pais != "")?$item->coord_bco2_pais:"", 'col'=>'4'])
                            @include('components.form.text', ['label'=>'Código postal', 'name'=>'coord_bco2_zipcode', 'value' =>(isset($item->coord_bco2_zipcode) && $item->coord_bco2_zipcode != "")?$item->coord_bco2_zipcode:"", 'col'=>'4'])
                            @include('components.form.text', ['label'=>'Ciudad', 'name'=>'coord_bco2_ciudad', 'value' =>(isset($item->coord_bco2_ciudad) && $item->coord_bco2_ciudad != "")?$item->coord_bco2_ciudad:"", 'col'=>'4'])
                        </div>
                        <div class="row">
                            @include('components.form.text', ['label'=>'Número de ABA', 'name'=>'coord_bco2_aba', 'value' =>(isset($item->coord_bco2_aba) && $item->coord_bco2_aba != "")?$item->coord_bco2_aba:"", 'col'=>'6'])
                            @include('components.form.text', ['label'=>'Número de SWIFT', 'name'=>'coord_bco2_swift', 'value' =>(isset($item->coord_bco2_swift) && $item->coord_bco2_swift != "")?$item->coord_bco2_swift:"", 'col'=>'6'])
                        </div>
                    </div>
                </div>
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
                            title: "MensajeMensaje",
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
