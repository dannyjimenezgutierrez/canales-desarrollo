<div class="modal-header">
    <h3 class="modal-title">Filtro de informe</h3>
</div>
<div class="modal-body ">
    <div class="panel-group smart-accordion-default" id="accordion-2">
        @foreach($valores_arr as $k => $valores)

            <table class="table">
                <thead>
                <tr>
                    <th class="text-center bg-color-teal txt-color-white">{!! $k !!}</th>
                </tr>
                </thead>
                <tbody>
                <tr>
                    <td>
                        @foreach($valores as $moneda => $data)
                            <table class="table table-bordered table-condensed">
                                <thead>
                                <tr class="">
                                    <th colspan="3" class="text-left">{!! $moneda !!}</th>
                                    <th class="text-right">{!! number_format($data['saldo'], 2) !!}</th>
                                </tr>
                                </thead>
                                <tfoot>
                                <tr class="bg-color-teal txt-color-white">
                                    <th colspan="3" class="text-left">{!! $moneda !!}</th>
                                    <th class="text-right">{!! number_format($data['saldo'], 2) !!}</th>
                                </tr>
                                </tfoot>
                                <tbody>
                                @foreach($data['items'] as $row)
                                    <tr>
                                        <td>{!! $row->trv_svalor !!}</td>
                                        <td>{!! $row->per_sncorto !!}</td>
                                        <td>{!! $row->val_sdescripcion !!}</td>
                                        <td class="text-right">{!! number_format($row->bono_saldo, 2) !!}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        @endforeach
                    </td>
                </tr>
                </tbody>
                <tbody>
            </table>

        @endforeach
    </div>
</div>

<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>

</div>


<script>

    pageSetUp();

    /**
     * Creacion del objeto mod, con todos sus atributos
     *
     * @type
     */

    var pagefunction = function () {



    };
    pagefunction();


</script>
