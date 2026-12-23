
<div class="modal-header">
    <h3 class="modal-title">{{ $title }}</h3>
</div>
<div class="modal-body">

    <h3 class="txt-color-teal">Nro Transferencia CBPCO<strong>{!! $id !!}</strong></h3>
    <table class="table table-condensed table-bordered table-striped order" id="tabla" >
        <thead>
        <tr>
            <th>Fecha</th>
            <th>Id Transferencia</th>
            <th>Usuario</th>
            <th>Motivo </th>
            <th>Estatus </th>
            <th>Fecha de Modificacion</th>
        </tr>
        </thead>
        <tbody>
            @foreach($histo as $transfer)
                    <tr>
                    <td>{!! $transfer->created_at->format('d-m-Y') !!}</td>
                    <td>{!! "CBPCO".$transfer->transferencia_id !!}</td>
                    <td>{!! $transfer->user_name!!}</td>
                    <td>{!! $transfer->description!!}</td>
                    <td>
                        @foreach($data_status as $data =>$value)
                            @if($transfer->estatus == $value)
                                {!! $data !!}
                            @endif
                        @endforeach
                    </td>
                    <td>{!! $transfer->updated_at!!}</td>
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
