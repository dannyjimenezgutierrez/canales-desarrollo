<style>
    .star {
        color: #FB404B;
    }
</style>

<div class="modal-header">
    <div class="row">
        <div class="col-md-6 text-left">
            <h3 class="modal-title">{{ $title }}</h3>
        </div>
        <div class="col-md-6 text-right">
            <h4 class="modal-title"><strong>Número de Cuenta</strong>: {{$account}}</h4>
        </div>

    </div>
</div>
<div class="modal-body">
    <table id="saldo" class="table table-striped table-bordered table-hover dataTable no-footer dtr-inline">
        <tr role="row">
            <th class="text-center">Moneda</th>
            <th class="text-center">Saldo Disponible</th>
        </tr>
    </table>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-danger cerrar" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>

</div>

<script>
    pageSetUp();

    var pagefunction = function () {
        function formatMoney(amount, decimalCount = 8, decimal = ".", thousands = ",") {
            try {
                decimalCount = Math.abs(decimalCount);
                decimalCount = isNaN(decimalCount) ? 2 : decimalCount;

                const negativeSign = amount < 0 ? "-" : "";

                let i = parseInt(amount = Math.abs(Number(amount) || 0).toFixed(decimalCount)).toString();
                let j = (i.length > 3) ? i.length % 3 : 0;

                return negativeSign + (j ? i.substr(0, j) + thousands : '') + i.substr(j).replace(/(\d{3})(?=\d)/g, "$1" + thousands) + (decimalCount ? decimal + Math.abs(amount - i).toFixed(decimalCount).slice(2) : "");
            } catch (e) {
            }
        }

        var tabla = $('#saldo')
        @foreach($saldo as $sal)
            tabla.append('<tr role="row"> <td class="text-center">{!! $sal['moneda'] !!}</td> <td class="text-center">'+ ('{!! $sal['moneda'] !!}' == 'USD' ? formatMoney({!! $sal['monto'] !!},2): formatMoney({!! $sal['monto'] !!})) +'</td></tr>')
        @endforeach

    };

    pagefunction();
</script>
