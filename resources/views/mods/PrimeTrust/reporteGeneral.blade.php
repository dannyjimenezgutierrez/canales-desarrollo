<style>
    .star{
        color: #FB404B;
    }
</style>

<div class="modal-header">
    <h3 class="modal-title">{{ $title }}</h3>
</div>
<div class="modal-body">
    <form id="reporte" action="" method="POST">

        <div class="row">
            <div class="col-md-4"></div>

            <div class="col-md-4">

                <div class="form-group">
                    <label for="">Seleccione un tipo de Reporte  <star class="star">*</star></label>

                    <select name="tipo_reporte" id="tipo_reporte" class="form-control">
                        <option selected disabled>Seleccione un reporte</option>
{{--                        <option value="pdf">PDF</option>--}}
                        <option value="xls">EXCEL</option>
                    </select>
                </div>
            </div>

            <div class="col-md-4"></div>

        </div>

        <div class="row">

            <div class="col-md-2">
            </div>

            <div class="col-md-4">
                @include('components.form.prime_trust.input', ['date_format' =>'dd-mm-yyyy', 'class'=>'', 'label' => 'Desde', 'name' => 'desde', 'required' => true])
            </div>
            <div class="col-md-4">
                @include('components.form.prime_trust.input', ['date_format' =>'dd-mm-yyyy', 'class'=>'', 'label' => 'Hasta', 'name' => 'hasta', 'required' => true])
            </div>
            <div class="col-md-2">
            </div>

        </div>

    </form>

</div>
<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-success" id="cmdSave">
        <i class="fa fa-check"></i>
        Crear
    </button>
</div>

<script>
    pageSetUp();

    $('#cmdSave').on('click',function (e){
        var repo = $('#tipo_reporte').val();
        var desde = $('#desde').val();
        var hasta = $('#hasta').val();
        if (desde && hasta && repo) {
                window.open("{!! route('Prime_trust.general') !!}/"+ repo +"/"+ desde +"/"+hasta);

        }else{
            $.smallBox({
                title: "Error",
                content: "<i class='fa fa-clock-o'></i> <i>No ha seleccionado una fecha</i>",
                color: "#C46A69",
                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                timeout: 4000
            });
        }
    })

    $("#desde").datepicker({
        dateFormat : "dd-mm-yy",
        prevText : '<i class="fa fa-chevron-left"></i>',
        nextText : '<i class="fa fa-chevron-right"></i>',
        changeYear: true,
        changeMonth: true
    });

    $("#hasta").datepicker({
        dateFormat : "dd-mm-yy",
        prevText : '<i class="fa fa-chevron-left"></i>',
        nextText : '<i class="fa fa-chevron-right"></i>',
        changeYear: true,
        changeMonth: true
    });
    // Load form valisation dependency
    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);

</script>
