<div class="modal-header">
    <h3 class="modal-title">Filtro de informe</h3>
</div>
<div class="modal-body">

    <form id="formulario" class="smart-form" novalidate="novalidate">

        <fieldset>


            <div class="row">
                @include('components.form.datepicker', ['label'=>'Desde:', 'name' => 'desde', 'value'=>\Carbon\Carbon::now()->format('d.m.Y')])
                @include('components.form.datepicker', ['label'=>'Hasta:', 'name' => 'hasta', 'value'=>\Carbon\Carbon::now()->format('d.m.Y')])
            </div>
            <div class="row">

                @include('components.form.select', ['label'=>'Formato:', 'name' => 'formato', 'data'=>
                    [
                    'Ms-Excel'=>'xls',
                    'PDF'=>'pdf'
                    ]])

                @include('components.form.span', ['label'=>'Nro de cuenta:', 'name' => 'ccuenta', 'value' => $ccuenta])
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
        Ver informe
    </button>
</div>

<script>
    // Load form valisation dependency

    pageSetUp();

    var pagefunction = function () {


        $("#cmdExe").on('click', function () {

            var desde = $("#desde").val();
            var hasta = $("#hasta").val();
            var t = $("#formato").val();
            var url = "";

            if (t == 'xls')
                url = "{!! route('saldos.rep.movimientos.xls') !!}?c={!! $ccuenta !!}d=" + desde + "&h=" + hasta;

            if (t == 'pdf')
                url = "{!! route('saldos.rep.movimientos.pdf') !!}?c={!! $ccuenta !!}d=" + desde + "&h=" + hasta;

            if (url != "")
                window.open(url);
            else
                alert("Error al cargar la informacion");

        });

    };

    pagefunction();
</script>
