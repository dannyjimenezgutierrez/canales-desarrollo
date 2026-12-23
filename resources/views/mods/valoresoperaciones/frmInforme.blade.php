<div class="modal-header">
    <h4 class="m-0">Preparaci&oacute;n del informe</h4>
</div>
<div class="modal-body">
    <div class="row">
        <div class="col-md-6">
            <div class="form-group">
                <label for="fdesde">Desde</label>
                <input type="text" value="{!! \Carbon\Carbon::now()->format('d/m/Y') !!}" id="fdesde"
                       class="form-control datepicker">
            </div>
        </div>
        <div class="col-md-6">
            <div class="form-group">
                <label for="fhasta">Hasta</label>
                <input type="text" value="{!! \Carbon\Carbon::now()->format('d/m/Y') !!}" id="fhasta"
                       class="form-control datepicker">
            </div>
        </div>
    </div>

</div>
<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="nc-icon nc-simple-remove icon-bold"></i>
        Cancelar
    </button>
    <button type="submit" class="btn btn-primary" id="cmdReportMk">
        <i class="nc-icon nc-check-2 icon-bold"></i>
        Ver informe
    </button>
</div>


<script>

    $(function () {

        $('.datepicker').datepicker({
            dateFormat: 'dd/mm/yy',
            prevText: '<i class="fa fa-chevron-left"></i>',
            nextText: '<i class="fa fa-chevron-right"></i>',
            changeMonth: true,
            changeYear: true
        });

        $("#cmdReportMk").click(function () {

            $("#remoteModal").modal('hide');

            var d = $("#fdesde").val();
            var h = $("#fhasta").val();
            var url = "{!! route('valoresoperaciones.informe_make') !!}?d=" + d + "&h=" + h;

            window.open(url, '', 'width=200, height=200');

        });

    })

</script>
