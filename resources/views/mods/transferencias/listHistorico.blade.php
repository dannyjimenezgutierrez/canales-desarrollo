
<div class="modal-header">
    <h3 class="modal-title">{{ $title }}</h3>
</div>
<div class="modal-body">

    <h3 class="txt-color-teal">Nro Transferencia <strong>{!! $id !!}</strong></h3>
    <table class="table table-condensed table-bordered table-striped order" id="tabla" >
        <thead>
        <tr>
            <th>Fecha</th>
            <th>Id Transferencia</th>
            <th>Usuario</th>
            <th>Motivo</th>
            <th>Observaciones internas</th>
            <th>Estatus </th>
            <th>Fecha de Modificacion</th>
        </tr>
        </thead>
        <tbody>
            @foreach($histTransfer as $transfer)
                    <tr>
                    <td>{!! $transfer->created_at->format('d-m-Y') !!}</td>
                    <td>{!! $transfer->transferencia_id !!}</td>
                    <td>{!! $transfer->user_name!!}</td>
                    <td>{!! $transfer->description!!}</td>
                    <td>{!! $transfer->tran_obs_internas !!}</td>
                    <td>
                        @foreach($data_status as $data =>$value)

                            @if($transfer->estatus == $value)
                                {!! $data !!}
                            @endif
                        @endforeach
                    </td>
                    <td>{!! $transfer->created_at!!}</td>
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

<script>
    $(document).ready( function () {
        $('#tabla').DataTable();
        data :data;
    });
</script>
