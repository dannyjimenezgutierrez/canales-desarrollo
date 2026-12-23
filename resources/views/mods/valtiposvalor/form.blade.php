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
                @include('components.form.select', ['label'=>'Tipo Genérico', 'name'=>'tva_ctipo', 'data' => $tiposValores,  'selected' =>(isset($item->tva_ctipo) && $item->tva_ctipo!="")?$item->tva_ctipo:"", 'required'=>'true' , 'col'=>'6' ])
                @include('components.form.text', ['label'=>'Código', 'name'=>'tva_scodigo', 'value' =>(isset($item->tva_scodigo) && $item->tva_scodigo!="")?$item->tva_scodigo:"", 'required'=>'true' , 'col'=>'3' ])
                @include('components.form.textarea', ['label'=>'Descripción', 'name'=>'tva_sdesc', 'value' =>(isset($item->tva_sdesc) && $item->tva_sdesc!="")?$item->tva_sdesc:"", 'required'=>'true' , 'col'=>'3' ])
            </div>
            <div class="row">
                @include('components.form.text', ['label'=>'Decimales Precio', 'name'=>'tva_idecprecio', 'value' =>(isset($item->tva_idecprecio) && $item->tva_idecprecio!="")?$item->tva_idecprecio:"4", 'required'=>'true' , 'col'=>'4' ])
                @include('components.form.text', ['label'=>'Decimales Cantidad', 'name'=>'tva_ideccantidad', 'value' =>(isset($item->tva_ideccantidad) && $item->tva_ideccantidad!="")?$item->tva_ideccantidad:"0", 'required'=>'true' , 'col'=>'4' ])
                @include('components.form.text', ['label'=>'Auxiliar Contable', 'name'=>'tva_saux_cont', 'value' =>(isset($item->tva_saux_cont) && $item->tva_saux_cont!="")?$item->tva_saux_cont:"000", 'required'=>'true' , 'col'=>'4' ])
            </div>
            <div class="row">
                @include('components.form.select', ['label'=>'Portafolio para eventos del Emisor', 'name'=>'tva_stp_emisor', 'data'=>$eventosEmisor, 'selected' =>(isset($item->tva_stp_emisor) && $item->tva_stp_emisor!="")?$item->tva_stp_emisor:"EMIS", 'required'=>'true' , 'col'=>'4' ])
            </div>
        </fieldset>
        @include('components.form.hidden', ['label'=>'Tva Dmonto Pr', 'name'=>'tva_dmonto_pr', 'value' =>(isset($item->tva_dmonto_pr) && $item->tva_dmonto_pr!="")?$item->tva_dmonto_pr:"", 'required'=>'false' , 'col'=>'4' ])
        @include('components.form.hidden', ['label'=>'Tva Iplazo Pr', 'name'=>'tva_iplazo_pr', 'value' =>(isset($item->tva_iplazo_pr) && $item->tva_iplazo_pr!="")?$item->tva_iplazo_pr:"", 'required'=>'false' , 'col'=>'4' ])
        @include('components.form.hidden', ['label'=>'Tva Ctpop Pr', 'name'=>'tva_ctpop_pr', 'value' =>(isset($item->tva_ctpop_pr) && $item->tva_ctpop_pr!="")?$item->tva_ctpop_pr:"", 'required'=>'false' , 'col'=>'4' ])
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
                            title: "Error",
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
