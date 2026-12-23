<div class="modal-header">
    <h2 class="modal-title text-center">Reporte Movimientos Cuentas de Fideicomiso</h2>
</div>
<div class="modal-body">
    <div class="smart-form">
        <h6 class="text-center">Introduzca un rango de fechas </h6>
        <br>
        <br>
        <div class="row mt-3">
            @include('components.form.datepicker', ['label' => "Desde", 'name' => "fdesde", 'value' => \Carbon\Carbon::now()->firstOfMonth()->format("d-m-Y"), 'col'=>4, 'dateformat'=>'dd-mm-yy'])
            @include('components.form.datepicker', ['label' => "Hasta", 'name' => "fhasta", 'value' => \Carbon\Carbon::now()->format("d-m-Y"), 'col'=>4, 'dateformat'=>'dd-mm-yy'])
            @include('components.form.select', ['label' => "Tipo de operación", 'name' => "tipoOperacion", 'data' => ['Débito' => 'D', 'Crédito' => 'C'], 'col'=>4])
            @include('components.form.select', ['label' => "Tipo de moneda", 'name' => "tipoMoneda", 'data' => ['USD' => 'USD', 'EUR' => 'EUR'], 'col'=>4])
            @include('components.form.select', ['label' => "Tipo de documento", 'name' => "tipoDoc", 'data' => ['PDF' => 'PDF', 'XLS' => 'XLS'], 'col'=>4, 'notEmptyAvailable' => true])
        </div>
    </div>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-success" id="cmdExeExport">
        <i class="fa fa-save"></i>
        Generar Archivo
    </button>
</div>
<script>

    pageSetUp();

    var pagefunction = function () {

         $('.datepicker').datepicker({
            dateFormat: 'dd-mm-yyyy',
            prevText: '<i class="fa fa-chevron-left"></i>',
            nextText: '<i class="fa fa-chevron-right"></i>',
            changeMonth: true,
            changeYear: true
        });
        $('#fdesde').on('change', function () {
            var fdesde = $('#fdesde').val()
            $('#fhasta').attr("min", fdesde);
        });

        $('#cmdExeExport').on('click', function (e) {

            var fdesde = $('#fdesde').val()
            var fhasta = $('#fhasta').val()
            var tipoOperacion = $('#tipoOperacion').val()
            var tipoDoc = $('#tipoDoc').val()
            var tipoMoneda = $('#tipoMoneda').val()
          
            if (!fdesde || !fhasta)
                $.smallBox({
                    title: "Error",
                    content: "<i class='fa fa-clock-o'></i> <i>Debe Completar los campos requeridos</i>",
                    color: "#C46A69",
                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                    timeout: 4000
                });
            else {
                window.open(`{!! route('movfideicomiso.reporteOut') !!}?d=${fdesde}&h=${fhasta}&tipoOperacion=${tipoOperacion}&tipoDoc=${tipoDoc}&tipoMoneda=${tipoMoneda}`)
            }
        })
    }
    pagefunction()
</script>
