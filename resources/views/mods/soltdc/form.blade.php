<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">
    <div>
        <h3>Nro de Solicitud <strong>{!! $item->id !!}</strong></h3>
    </div>

    <form id="formulario" action="{!! $route !!}" method="post" class="smart-form" novalidate="novalidate">
        {{ csrf_field() }}

        @if($oper == 'edit')
            {{ method_field('PUT') }}
        @endif
        <fieldset>
            <div class="row">

                @include('components.form.span', ['label'=>'Nombre Cliente:', 'name'=>'name', 'value' =>(isset($item->name) && $item->name!="")?$item->name:"", 'required'=>'true' , 'col'=>'6' ])

                @include('components.form.span', ['label'=>'Cedula (ID):', 'name'=>'num_id', 'value' =>(isset($item->num_id) && $item->num_id!="")?$item->num_id:"", 'required'=>'true' , 'col'=>'6' ])

                @include('components.form.span', ['label'=>'Telefono:', 'name'=>'num_tlf', 'value' =>(isset($item->num_tlf) && $item->num_tlf!="")?$item->num_tlf:"", 'required'=>'true' , 'col'=>'6' ])

                @include('components.form.span', ['label'=>'Email:', 'name'=>'email', 'value' =>(isset($item->email) && $item->email!="")?$item->email:"", 'required'=>'true' , 'col'=>'6' ])

                @include('components.form.span', ['label'=>'Numero de Rif:', 'name'=>'num_rif', 'value' =>(isset($item->num_rif) && $item->num_rif!="")?$item->num_rif:"", 'required'=>'true' , 'col'=>'6', 'readonly' ])

                @include('components.form.text', ['label'=>'Numero tarjeta:', 'name'=>'num_tdc', 'value' =>(isset($item->num_tdc) && $item->num_tdc!="")?$item->num_tdc:"", 'col'=>'6' ])

                @include('components.form.select', ['name'=>'status','label'=>'Seleccione un nuevo status', 'selected'=>$item->status, 'data'=>$data_status, 'required'=>'true'])

                @include('components.form.text', ['label'=>'Motivo:', 'name'=>'description', 'required'=>'true' , 'col'=>'6' ])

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
                            title: "Mensaje",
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
