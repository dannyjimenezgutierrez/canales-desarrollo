<div class="modal-header">
    <h3 class="modal-title">{!! $title !!} <span class="pull-right">{!! $item->tipoGenerico->descripcion  !!}</span>
    </h3>
</div>
<div class="modal-body no-padding">

    <form id="formulario" action="{!! $route !!}" method="post" class="smart-form" novalidate="novalidate">
        {{ csrf_field() }}

        @if($oper == 'edit')
            {{ method_field('PUT') }}
        @endif

        <div class="padding-10">

            <strong>Código: {!! $item->val_scodigo !!}</strong>,
            <strong>{!! $item->tipoValor->tva_sdesc !!}</strong>
            @include('components.form.checkbox', ['col'=>'3', 'label'=>'Activo', 'name'=>'val_estatus', 'checked' =>(isset($item->val_estatus) && $item->val_estatus == true)?true:false, 'required'=>'true'])
            <div class="row">
                @include('components.form.text', ['col'=>'6','label'=>'Descripción', 'name'=>'val_sdescripcion', 'value' =>(isset($item->val_sdescripcion) && $item->val_sdescripcion!="")?$item->val_sdescripcion:"", 'required'=>'true'])
                @include('components.form.text', ['col'=>'3','label'=>'Código ISIN', 'name'=>'val_isin', 'value' =>(isset($item->val_isin) && $item->val_isin!="")?$item->val_isin:"", 'required'=>'true'])
                <button type="button" id="cmdBuscar" class="btn btn-primary">Buscar</button>
            </div>

        </div>

        <ul id="myTab1" class="nav nav-tabs bordered">
            <li class="active">
                <a href="#s1" data-toggle="tab">Instrumento</a>
            </li>
            <li class="">
                <a href="#s3" data-toggle="tab">Amortización</a>
            </li>
            <li class="">
                <a href="#s5" data-toggle="tab">Calculadora</a>
            </li>
        </ul>
        <div id="myTabContent1" class="tab-content padding-10">
            <div class="tab-pane fade in active" id="s1">

                <div class="row">
                    @include('components.form.select2', ['col'=>'9', 'label'=>'(Personas Jurídicas/Empresas) Emitido por ', 'name'=>'val_iemisor', 'data' => $emisores,  'selected' =>(isset($item->val_iemisor) && $item->val_iemisor!="")?$item->val_iemisor:"", 'required'=>'true' ])
                    <section class="col col-3">
                        <label for="" class="label">Divisa de Emisión:</label>
                        <label for="" class="select">
                            <select name="val_sdiv_emision" id="val_sdiv_emision">
                                <option value="">Seleccione una opcion</option>
                                @foreach($div_divisas as $row)
                                    <option
                                        value="{!! $row->div_scodigo !!}" {!! ($row->div_codigo == $item->val_sdiv_emision)?"selected":"" !!}>
                                        ({!! $row->div_scodigo !!}) {!! $row->div_snombre !!}</option>
                                @endforeach
                            </select>
                            <i></i>
                        </label>
                    </section>
                </div>
                @if($item->val_ctipo == '01' || $item->val_ctipo == '02')
                    @include('mods.val_tipos_valor.accion')
                @else
                    @include('mods.val_tipos_valor.bono')
                @endif

            </div>
            <div class="tab-pane fade padding-10" id="s3">
                <button class="btn btn-primary padding-5 margin-bottom-5" id="cmdAmortizacion" type="button"><i
                        class="fa fa-refresh"
                        aria-hidden="true"></i>
                    Recalcular
                </button>
                <table id="datatable_list" class="table table-striped table-bordered table-hover" width="100%">

                    <thead>

                    <tr align="center" class="thbak">

                    </tr>
                    </thead>

                    <tbody>

                    </tbody>
                </table>

            </div>
            <div class="tab-pane fade" id="s5">
                <p>

                </p>
            </div>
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

    pageSetUp();

    var pagefunction = function () {

        $("#cmdBuscar").on("click", function (e) {
            e.preventDefault();
            var val_isin = $("#val_isin").val();
            $.get(`{{ route('val_tipos_valor.blpapi.get') }}/${val_isin}`, function (data) {

                    if (data.ok)
                    {

                    }

            })

        });

        $("#cmdAmortizacion").click(function (e) {
            e.preventDefault();
            if (confirm('Desea realizar el recalculo de cupones')) {
                $.post('{!! route('val_tipos_valor.amortizacion') !!}', {
                    codigo: '{!! $item->val_scodigo !!}'
                }, function (respuesta) {
                    mod.table_eventos.ajax.reload();
                    alert(respuesta.ok ? "Calculos reaslizado con exito" : "Existe un error en los calculos de cupones, Llamar a IT");
                    console.log(respuesta)
                }, 'json');
            }


        });

        mod.table_eventos = $('#datatable_list').DataTable({
            processing: true,
            serverSide: true,
            select: true,
            responsive: true,
            ajax: '{!! route('val_tipos_valor.records_eventos',[$item->val_scodigo]) !!}',
            "sDom": "<toolbar>rtip",
            "iDisplayLength": 20,
            order: [[0, 'asc']],
            search: "false",
            columns: [
                {
                    data: 'eve_fpago', "title": "Fecha pago", render: function (data) {
                        if (data !== null) {
                            return $.fn.dataTable.render.moment('DD-MM-YYYY')(data);
                        } else {
                            return '';
                        }
                    }
                },
                {
                    data: 'eve_fcalculo', "title": "Fecha Caluclo", render: function (data) {
                        if (data !== null) {
                            return $.fn.dataTable.render.moment('DD-MM-YYYY')(data);
                        } else {
                            return '';
                        }
                    }
                },
                {data: 'eve_aestado', "title": "Estatus",},
                {data: 'eve_dporcent_rescate', "title": "$ Rescate",},
                {data: 'eve_dprecio_compra', "title": "Precio Compra",},
                {data: 'eve_dval_rec', "title": "Rec.",},
                {data: 'eve_dtasa_interes', "title": "Tasa"}
            ],
            initComplete: function () {


            }

        });


        $("#Cbo_TipoGenerico").on('change', function () {

            $("#Cbo_TipoValor").empty().append($('<option>').val("").text("... Cargando"));
            $.post("{!! route('val_tipos_valor.getAjaxTipos', ['']) !!}/" + $(this).val(), function (data) {
                $("#Cbo_TipoValor").empty();
                if (data) {
                    $.each(data, function (i, item) {
                        $('#Cbo_TipoValor').append($('<option>').val(item.tva_scodigo).text("(" + item.tva_scodigo + ") " + item.tva_sdesc));
                    });
                }
            });
            loadURL("{!! route('val_tipos_valor.getAjaxForm', ['']) !!}/" + $(this).val(), $("#ajax-form"));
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
                    success: function (respuesta) {

                        if (respuesta.ok) {
                            $("#remoteModal").modal("hide");
                            $.smallBox({
                                title: "Error",
                                content: "<i class='fa fa-clock-o'></i> <i> El registro fue agregado...</i>",
                                color: "#37c441",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                            mod.table.ajax.reload();

                        } else {
                            $.smallBox({
                                title: "Error",
                                content: "<i class='fa fa-clock-o'></i> <i>" + respuesta.msg + "...</i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });

                        }

                    },
                    error: function (data) {

                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>" + data.responseJSON.msg + "...</i>",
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
