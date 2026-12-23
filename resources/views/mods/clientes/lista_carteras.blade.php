<table class="table table-striped">
    <thead>
    <tr>
        <th>Numero</th>
        <th>Tipo de cuenta</th>
        <th>Divisa</th>
        <th>Nro de cuenta</th>
        <th>Posiciones</th>
        <th></th>
    </tr>
    </thead>
    <tbody>
    @foreach($data as $row)
        <tr>
            <td>{!! $row['numero'] !!}</td>
            <td>{!! $row['tipo_cuenta'] !!}</td>
            <td>{!! $row['divisa'] !!}</td>
            <td>{!! $row['posiciones'] !!}</td>
            <td>{!! $row['posiciones'] !!}</td>
            <td>
                <a href="javascript:mod.nav('{!! route('clientes.view.portfolio', [$row->car_inumero]) !!}')" class="btn btn-default">
                    <i class="fa fa-search" aria-hidden="true"></i>
                    Ver detalle
                </a>
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
