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

    {{--    <div class="row">--}}
    {{--        <div class="col-md-6">--}}
    {{--            <div class="form-group">--}}
    {{--                <label for="lstUsuarios">Usuario</label>--}}
    {{--                <select name="" id="lstUsuarios" class="form-control">--}}
    {{--                    <option value="all">Todos</option>--}}
    {{--                    @foreach($usuarios as $usuario)--}}
    {{--                        <option value="{!! $usuario->cusuario !!}">{!! $usuario->alias !!}</option>--}}
    {{--                    @endforeach--}}
    {{--                </select>--}}
    {{--            </div>--}}
    {{--        </div>--}}
    {{--        <div class="col-md-6">--}}
    {{--            <div class="form-group">--}}
    {{--                <label for="lstTipo">Tipo de informe</label>--}}
    {{--                <select name="" id="lstTipo" class="form-control">--}}
    {{--                    <option value="pdf">Informe en PDF</option>--}}
    {{--                    <option value="xls">Informe en Ms-Excel</option>--}}
    {{--                </select>--}}
    {{--            </div>--}}
    {{--        </div>--}}
    {{--    </div>--}}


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
            icons: {
                time: "fa fa-clock-o",
                date: "fa fa-calendar",
                up: "fa fa-chevron-up",
                down: "fa fa-chevron-down",
                previous: 'fa fa-chevron-left',
                next: 'fa fa-chevron-right',
                today: 'fa fa-screenshot',
                clear: 'fa fa-trash',
                close: 'fa fa-remove'
            }
        });

        $("#cmdReportMk").click(function () {

            $("#remoteModal").modal('hide');

            var d = $("#fdesde").val();
            var h = $("#fhasta").val();
            var u = $("#lstUsuarios").val();
            var t = $("#lstTipo").val();

            var url = "{!! route('movimientos.xls') !!}?d=" + d + "&h=" + h + "&u=" + u;
            window.open(url);

        });

    })

</script>
