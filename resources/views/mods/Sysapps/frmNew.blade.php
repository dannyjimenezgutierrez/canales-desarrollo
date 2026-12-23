<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">

    <form id="formulario" action="{!! route('Sysapps.make') !!}" method="post" class="smart-form"
          novalidate="novalidate">
        {{ csrf_field() }}

        <fieldset>
            <div class="row">

                <section class="col col-6">
                    <label class="label" for="areaid">Grupo de menu (area)</label>
                    <label class="select">
                        <select name="area" id="area">
                            <option value="">Seleccione una area</option>
                            @foreach(\App\Models\sys_areas::all() as $area)
                                <option value="{!! $area->nombre !!}">{!! $area->nombre !!}</option>
                            @endforeach
                            <option value="new">Agregar nueva</option>
                        </select>
                        <i></i>
                    </label>
                </section>

            </div>
            <div class="row">
                <section class="col col-6">
                    <label class="label" for="nombre">Nombre de aplicacion</label>
                    <label class="input">
                        <input type="text" name="nombre" id="nombre" value="" required/>
                    </label>
                </section>

                <section class="col col-6">
                    <label class="label" for="descripcion">Descripcion</label>
                    <label class="textarea">
                        <textarea type="text" name="descripcion" id="descripcion"></textarea>
                    </label>
                </section>
            </div>
            <div class="row">
                <section class="col col-3">
                    <label class="checkbox">Status activo
                        <input type="checkbox" name="status" id="status" value="S" checked/><i></i>
                    </label>
                </section>
                <section class="col col-3">
                    <label class="checkbox">Agregar Rutas
                        <input type="checkbox" name="rutas" id="rutas" value="S" checked/><i></i>
                    </label>
                </section>
                <section class="col col-3">
                    <label class="checkbox">Crear modelo
                        <input type="checkbox" name="crearModel" id="crearModel" value="S" checked/><i></i>
                    </label>
                </section>
                <section class="col col-3">
                    <label class="checkbox">Crear controlador
                        <input type="checkbox" name="crearController" id="crearController" value="S" checked/><i></i>
                    </label>
                </section>


            </div>

            <div class="row">
                <?php
                $data = [];
                foreach (\Illuminate\Support\Facades\Config::get('database')['connections'] as $k => $arr) {
                    $data[$k] = $k;
                }
                ?>
                @include('components.form.select',['label'=>'Conexion de DB','name'=>'db_connection','data'=>$data])
                @include('components.form.select',['label'=>'Tablas de DB','name'=>'db_tabla','data'=>null])
            </div>

            <div id="fields" style="max-height: 250px; overflow: auto"></div>

            <div class="row">
                @include('components.form.text', ['col'=>3,'label'=>'Rutas','name'=>'rutasName', 'required'=>true])
                @include('components.form.text', ['col'=>3,'label'=>'Vistas','name'=>'viewsFolderName', 'required'=>true])
                @include('components.form.text', ['col'=>3,'label'=>'Modelo','name'=>'modelo', 'required'=>true])
                @include('components.form.text', ['col'=>3,'label'=>'Controlador','name'=>'controlador', 'required'=>true])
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

    function sino(className) {
        if (className) {
            $('select.' + className).each(function (e) {

                if ($(this).val() == 'true') {
                    $(this).val('false')
                }else {
                    $(this).val('true')
                }
            })
        }
    }

    var pagefunction = function () {


        $("#area").on('change', function (e) {
            var v = $(this).val();

            if (v == 'new') {
                var n = prompt('Indique el nuevo nombre');
                if (n != "") {
                    //Add an option onto the top of a select list
                    $(this).append('<option value="' + n + '"  selected="selected">' + n + '</option>');

                }

            }

            e.preventDefault();
        });


        $("#db_connection").on('change', function (e) {
            var v = $(this).val();

            $('#db_tabla')
                .find('option')
                .remove();

            $.post('{!! route('Sysapps.getTables') !!}', {connection: $(this).val()}, function (resp) {
                if (!resp.ok) {
                    $.each(resp, function (d) {
                        $("#db_tabla").append('<option value="' + resp[d] + '">' + resp[d] + '</option>');
                    });
                    pageSetUp();
                }
            });


            e.preventDefault();
        });

        $("#db_tabla").on('change', function (e) {
            var connection = $('#db_connection').val();
            var v = $(this).val();
            var n = v.replace(/_/g, "");
            var m = n.charAt(0).toUpperCase() + n.slice(1);

            $("#modelo").val(m);
            $("#rutasName").val(n);
            $("#viewsFolderName").val(n);
            $("#controlador").val(n + "Controller");

            loadURL('{!! route('Sysapps.getFields') !!}?c=' + connection + '&t=' + v, $("#fields"));

            e.preventDefault();
        });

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
