<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">
    <h3 class="txt-color-teal">
        Parámetro Transaccional
    </h3>
    <dl class="row">
        <dt class="col-sm-3">Tipo de Cliente</dt>
        <dd class="col-sm-9">{!! $parametro->tipo_cliente_label !!}&nbsp;</dd>
        <dt class="col-sm-3">Tipo de Transacción</dt>
        <dd class="col-sm-9">{!! $parametro->tipo_transaccion_label !!}&nbsp;</dd>
        <dt class="col-sm-3">Moneda</dt>
        <dd class="col-sm-9">{!! $parametro->moneda !!}&nbsp;</dd>
        <dt class="col-sm-3">Monto Máximo</dt>
        <dd class="col-sm-9">{!! number_format($parametro->monto_maximo, 2, '.', ',') !!}&nbsp;</dd>
    </dl>
    <table class="table table-condensed table-bordered table-striped order" id="tabla">
        <thead>
            <tr>
                <th>Fecha</th>
                <th>Operación</th>
                <th>Usuario</th>
                <th>Detalles</th>
            </tr>
        </thead>
        <tbody>
            @foreach($historial as $h)
                <tr>
                    <td>{!! $h->created_dmy_hia !!}</td>
                    <td>{!! $h->operacion_label !!}</td>
                    <td>{!! $h->user_names !!}</td>
                    <td>
                        @if ($h->data_resumen != null)
                            <ul>
                                @foreach ($h->data_resumen as $key => $value)
                                    <li><strong>{{ ucfirst(str_replace('_', ' ', $key)) }}:</strong> {{ $value }}</li>
                                @endforeach
                            </ul>
                        @else
                            [Datos no disponibles]
                        @endif
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
</div>