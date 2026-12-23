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
		<label class="label" for="uuid">Uuid</label>
		<label class="input">
		<input type="text" name="uuid" id="uuid" value="{!! (isset($item->uuid) && $item->uuid!="")?$item->uuid:"" !!}" />
		</label>
		</section>

		<section class="col col-6">
		<label class="label" for="mti">Mti</label>
		<label class="input">
		<input type="text" name="mti" id="mti" value="{!! (isset($item->mti) && $item->mti!="")?$item->mti:"" !!}" />
		</label>
		</section>

		<section class="col col-6">
		<label class="label" for="fecha">Fecha</label>
		<label class="input">
		<input type="text" name="fecha" id="fecha" value="{!! (isset($item->fecha) && $item->fecha!="")?$item->fecha:"" !!}" />
		</label>
		</section>

		<section class="col col-6">
		<label class="label" for="hora">Hora</label>
		<label class="input">
		<input type="text" name="hora" id="hora" value="{!! (isset($item->hora) && $item->hora!="")?$item->hora:"" !!}" />
		</label>
		</section>

		<section class="col col-6">
		<label class="label" for="referencia">Referencia</label>
		<label class="input">
		<input type="text" name="referencia" id="referencia" value="{!! (isset($item->referencia) && $item->referencia!="")?$item->referencia:"" !!}" />
		</label>
		</section>

		<section class="col col-6">
		<label class="label" for="tipo_tarjeta">Tipo tarjeta</label>
		<label class="input">
		<input type="text" name="tipo_tarjeta" id="tipo_tarjeta" value="{!! (isset($item->tipo_tarjeta) && $item->tipo_tarjeta!="")?$item->tipo_tarjeta:"" !!}" />
		</label>
		</section>

		<section class="col col-6">
		<label class="label" for="numero_tarjeta">Numero tarjeta</label>
		<label class="input">
		<input type="text" name="numero_tarjeta" id="numero_tarjeta" value="{!! (isset($item->numero_tarjeta) && $item->numero_tarjeta!="")?$item->numero_tarjeta:"" !!}" />
		</label>
		</section>

		<section class="col col-6">
		<label class="label" for="titular_tarjeta">Titular tarjeta</label>
		<label class="input">
		<input type="text" name="titular_tarjeta" id="titular_tarjeta" value="{!! (isset($item->titular_tarjeta) && $item->titular_tarjeta!="")?$item->titular_tarjeta:"" !!}" />
		</label>
		</section>

		<section class="col col-6">
		<label class="label" for="cedula_tarjeta">Cedula tarjeta</label>
		<label class="input">
		<input type="text" name="cedula_tarjeta" id="cedula_tarjeta" value="{!! (isset($item->cedula_tarjeta) && $item->cedula_tarjeta!="")?$item->cedula_tarjeta:"" !!}" />
		</label>
		</section>

		<section class="col col-6">
		<label class="label" for="vence_tarjeta">Vence tarjeta</label>
		<label class="input">
		<input type="text" name="vence_tarjeta" id="vence_tarjeta" value="{!! (isset($item->vence_tarjeta) && $item->vence_tarjeta!="")?$item->vence_tarjeta:"" !!}" />
		</label>
		</section>

		<section class="col col-6">
		<label class="label" for="cvv_tarjeta">Cvv tarjeta</label>
		<label class="input">
		<input type="text" name="cvv_tarjeta" id="cvv_tarjeta" value="{!! (isset($item->cvv_tarjeta) && $item->cvv_tarjeta!="")?$item->cvv_tarjeta:"" !!}" />
		</label>
		</section>

		<section class="col col-6">
		<label class="label" for="codafi">Codafi</label>
		<label class="input">
		<input type="text" name="codafi" id="codafi" value="{!! (isset($item->codafi) && $item->codafi!="")?$item->codafi:"" !!}" />
		</label>
		</section>

		<section class="col col-6">
		<label class="label" for="terminal">Terminal</label>
		<label class="input">
		<input type="text" name="terminal" id="terminal" value="{!! (isset($item->terminal) && $item->terminal!="")?$item->terminal:"" !!}" />
		</label>
		</section>

		<section class="col col-6">
		<label class="label" for="lote">Lote</label>
		<label class="input">
		<input type="text" name="lote" id="lote" value="{!! (isset($item->lote) && $item->lote!="")?$item->lote:"" !!}" />
		</label>
		</section>

		<section class="col col-6">
		<label class="label" for="monto">Monto</label>
		<label class="input">
		<input type="text" name="monto" id="monto" value="{!! (isset($item->monto) && $item->monto!="")?$item->monto:"" !!}" />
		</label>
		</section>

		<section class="col col-6">
		<label class="label" for="respuesta_codigo">Respuesta codigo</label>
		<label class="input">
		<input type="text" name="respuesta_codigo" id="respuesta_codigo" value="{!! (isset($item->respuesta_codigo) && $item->respuesta_codigo!="")?$item->respuesta_codigo:"" !!}" />
		</label>
		</section>

		<section class="col col-6">
		<label class="label" for="respuesta_fecha">Respuesta fecha</label>
		<label class="input">
		<input type="text" name="respuesta_fecha" id="respuesta_fecha" value="{!! (isset($item->respuesta_fecha) && $item->respuesta_fecha!="")?$item->respuesta_fecha:"" !!}" />
		</label>
		</section>

		<section class="col col-6">
		<label class="label" for="respuesta_hora">Respuesta hora</label>
		<label class="input">
		<input type="text" name="respuesta_hora" id="respuesta_hora" value="{!! (isset($item->respuesta_hora) && $item->respuesta_hora!="")?$item->respuesta_hora:"" !!}" />
		</label>
		</section>

		<section class="col col-6">
		<label class="label" for="respuesta_numero">Respuesta numero</label>
		<label class="input">
		<input type="text" name="respuesta_numero" id="respuesta_numero" value="{!! (isset($item->respuesta_numero) && $item->respuesta_numero!="")?$item->respuesta_numero:"" !!}" />
		</label>
		</section>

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
                            content : "<i class='fa fa-clock-o'></i> <i> El registro fue agregado...</i>",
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
