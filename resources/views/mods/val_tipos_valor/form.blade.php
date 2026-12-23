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

                <section class="col col-6">
                    <label class="label">Tipo valor Genérico</label>
                    <label class="select">
                        <select name="Cbo_TipoGenerico" id="Cbo_TipoGenerico">
                            <option value="">Seleccione un Tipo de Valor</option>
                            @foreach($tiposValores as $row)
                                <option value="{!! $row->value !!}">{!! $row->value !!} {!! $row->label !!}</option>
                            @endforeach
                        </select>
                        <i></i>
                    </label>
                </section>
                <section class="col col-6">
                    <label class="label">Tipo valor</label>
                    <label class="select">
                        <select name="Cbo_TipoValor" id="Cbo_TipoValor">
                            @if(isset($tiposValor) && count($tiposValor)>0)
                                @foreach($tiposValor as $row)
                                    <option value="{!! $row->tva_scodigo !!}">
                                        ({!! $row->tva_scodigo !!}) {!! $row->tva_sdesc !!}</option>
                                @endforeach
                            @endif
                        </select>
                        <i></i>
                    </label>
                </section>

            </div>

            <div class="row">
                @include('components.form.text', ['label'=>'Código', 'name'=>'Txt_CodTitulo', 'required'=>'true' , 'col'=>'3', 'maxlength'=> 10])
                @include('components.form.text', ['label'=>'Descripción', 'name'=>'Txt_DesTitulo', 'value' =>(isset($item->tva_ctipo) && $item->tva_ctipo!="")?$item->tva_ctipo:"", 'required'=>'true' , 'col'=>'6' ])
                @include('components.form.text', ['label'=>'Código ISIN', 'name'=>'Txt_CodTituloISIN', 'value' =>(isset($item->val_isin) && $item->val_isin!="")?$item->val_isin:"", 'col'=>'3' ])
            </div>


            <div class="row">

                <div class="col col-md-6">
                    <div class="form-group">
                        <label for="Txt_Emisor" class="label">(Personas Jurídicas/Empresas) Emitido por:</label>
                        <select class="select2" name="Txt_Emisor" id="Txt_Emisor" required
                                style="width: 100%;">
                            <option value="">Seleccione un Emisor</option>
                            @foreach($emisores as $e)
                                <option value="{!! $e->value !!}">
                                  {!! $e->label !!}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>
{{--                @include('components.form.select2', ['label'=>'(Personas Jurídicas/Empresas) Emitido por ', 'name'=>'Txt_Cod_Emisor', 'data' => $emisores,  'selected' =>(isset($item->Txt_Cod_Emisor) && $item->Txt_Cod_Emisor!="")?$item->Txt_Cod_Emisor:"", 'required'=>'true' , 'col'=>'9' ])--}}
                <section class="col col-6">
                    <label for="" class="label">Divisa de Emisión:</label>
                    <label for="" class="select">
                        <select name="Cbo_Divisas" id="Cbo_Divisas">
                            <option value="">Seleccione una opción</option>
                            @foreach($div_divisas as $row)
                                <option
                                    value="{!! $row->div_scodigo !!}" {!! ($row->div_codigo == 'USD')?"selected":"" !!}>
                                    ({!! $row->div_scodigo !!}) {!! $row->div_snombre !!}</option>
                            @endforeach
                        </select>
                        <i></i>
                    </label>
                </section>
            </div>


            <div id="ajax-form">
            </div>

        </fieldset>
    </form>

</div>
<div class="modal-footer">

    <button type="button" class="btn btn-default" id="cmdBuscarIsin">
        <i class="fa fa-clock-o"></i>
        Buscar ISIN
    </button>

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

        $("#cmdBuscarIsin").on("click", function (e) {
            $(this).html(`<i class="fa fa-clock-o"></i>  Buscando ...`);
            $(this).prop("disabled", true);

            e.preventDefault();
            var val_isin = $("#Txt_CodTituloISIN").val();
            console.log(val_isin);
            $.get(`{{ route('val_tipos_valor.blpapi.get') }}/${val_isin}`, function (data) {
                $("#cmdBuscarIsin").html(` <i class="fa fa-search"></i> Buscar ISIN`);
                $("#cmdBuscarIsin").prop("disabled", false);

                if (data.SECURITY_NAME)
                    $("#Txt_DesTitulo").val(data.SECURITY_NAME);

                if (data.CRNCY)
                    $("#Cbo_Divisas").val(data.CRNCY);

            })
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
