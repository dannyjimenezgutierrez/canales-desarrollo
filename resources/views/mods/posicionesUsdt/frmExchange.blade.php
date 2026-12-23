<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>


<div class="modal-body">
    <form id="reporte" action="" method="POST">
        <div class="row">

            <div class="col-md-6">
                <label for="">Banco Corresponsal</label>
                <select name="banco" id="banco" required  class="form-control form-control-sm">
                    <option value="" selected disabled>Seleccione un Banco</option>
                    @foreach($bancos as $c)
                        <option value="{!! $c->cus_icustodio !!}">{!! $c->per_sncorto !!}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label for="">Tipo de reporte</label>
                <select name="repo" id="repo" required  class="form-control form-control-sm">
                    <option value="" selected disabled>Seleccione una opcion</option>
                    <option value="xls">EXCEL</option>
{{--                    <option value="pdf" >PDF</option>--}}
                </select>
            </div>


        </div>

{{--        <div class="row">--}}

{{--            <div class="col-md-6">--}}
{{--                @include('components.form.prime_trust.input', ['date_format' =>'dd-mm-yyyy', 'class'=>'', 'label' => 'Desde', 'name' => 'desde', 'required' => true])--}}
{{--            </div>--}}

{{--            <div class="col-md-6">--}}
{{--                @include('components.form.prime_trust.input', ['date_format' =>'dd-mm-yyyy', 'class'=>'', 'label' => 'Hasta', 'name' => 'hasta', 'required' => true])--}}
{{--            </div>--}}

{{--        </div>--}}

    </form>

    <div class="modal-footer">
        <button type="button" class="btn btn-danger" data-dismiss="modal">
            <i class="fa fa-times"></i>
            Cerrar
        </button>
        <button type="button" class="btn btn-success" id="cmdSave">
            <i class="fa fa-check"></i>
            Generar
        </button>
    </div>
</div>

<script>
    pageSetUp();

    $('#cmdSave').on('click',function (e){

        var banco = $('#banco').val();
        // var desde = $('#desde').val();
        // var hasta = $('#hasta').val();
        var repo = $('#repo').val();

        if (banco && repo ) {
            window.open("{!! route('posicionesUsdt.exchange') !!}/"  + banco + "/"+ repo );
            // mod.modal.modal('hide')

        }else{
            $.smallBox({
                title: "Error",
                content: "<i class='fa fa-clock-o'></i> <i>Complete los campos requeridos.</i>",
                color: "#C46A69",
                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                timeout: 4000
            });
        }
    })

    // $("#desde").datepicker({
    //     dateFormat : "dd-mm-yy",
    //     prevText : '<i class="fa fa-chevron-left"></i>',
    //     nextText : '<i class="fa fa-chevron-right"></i>',
    //     changeYear: true,
    //     changeMonth: true
    // });
    //
    // $("#hasta").datepicker({
    //     dateFormat : "dd-mm-yy",
    //     prevText : '<i class="fa fa-chevron-left"></i>',
    //     nextText : '<i class="fa fa-chevron-right"></i>',
    //     changeYear: true,
    //     changeMonth: true
    // });


    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);

    // pagefunction();

</script>
