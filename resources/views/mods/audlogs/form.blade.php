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
                
		@include('components.form.text', ['label'=>'User Id', 'name'=>'user_id', 'value' =>(isset($item->user_id) && $item->user_id!="")?$item->user_id:"", 'required'=>'false' , 'col'=>'6' ])

		@include('components.form.text', ['label'=>'User Name', 'name'=>'user_name', 'value' =>(isset($item->user_name) && $item->user_name!="")?$item->user_name:"", 'required'=>'false' , 'col'=>'6' ])

		@include('components.form.text', ['label'=>'Action', 'name'=>'action', 'value' =>(isset($item->action) && $item->action!="")?$item->action:"", 'required'=>'false' , 'col'=>'6' ])

		@include('components.form.text', ['label'=>'Description', 'name'=>'description', 'value' =>(isset($item->description) && $item->description!="")?$item->description:"", 'required'=>'false' , 'col'=>'6' ])

		@include('components.form.text', ['label'=>'Remote Ip', 'name'=>'remote_ip', 'value' =>(isset($item->remote_ip) && $item->remote_ip!="")?$item->remote_ip:"", 'required'=>'false' , 'col'=>'6' ])

		@include('components.form.text', ['label'=>'Local Ip', 'name'=>'local_ip', 'value' =>(isset($item->local_ip) && $item->local_ip!="")?$item->local_ip:"", 'required'=>'false' , 'col'=>'6' ])

		@include('components.form.text', ['label'=>'Deleted At', 'name'=>'deleted_at', 'value' =>(isset($item->deleted_at) && $item->deleted_at!="")?$item->deleted_at:"", 'required'=>'false' , 'col'=>'6' ])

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
                            title : "Error",
                            content : "<i class='fa fa-clock-o'></i> <i> El registro fue guardado con exito...</i>",
                            color : "#37c441",
                            iconSmall : "fa fa-times fa-2x fadeInRight animated",
                            timeout : 4000
                        });
                        mod.table.ajax.reload();
                    },
                    error: function (data) {

                        $.smallBox({
                            title : "Error",
                            content : "<i class='fa fa-clock-o'></i> <i>"+data.responseJSON.message+"...</i>",
                            color : "#C46A69",
                            iconSmall : "fa fa-times fa-2x fadeInRight animated",
                            timeout : 4000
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
