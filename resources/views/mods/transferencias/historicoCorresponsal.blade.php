
<div class="modal-header">
    <h3 class="modal-title">{{ $title }}</h3>
</div>
<div class="modal-body">

    <h3 class="txt-color-teal">Nro Transferencia <strong>{!! $id !!}</strong></h3>
    <table class="table table-condensed table-bordered table-striped order" id="tabla" >
        <thead>
        <tr>
            <th>Fecha Solicitud</th>
            <th>ID Transacción</th>
            <th>Usuario Modificador</th>
            <th>Banco Corresponsal</th>
            <th>Fecha Modificación</th>
        </tr>
        </thead>
        <tbody>
        @foreach($logs as $log)
            <tr>
                <td>{!! $trans_data->tran_fch_sol !!}</td>
                <td>{!! $id !!}</td>
                <td>{!! $log->user->nombre . ' ' . $log->user->apellido  !!}</td>
                <td>{!! $log->corresponsal->per_sncorto !!}</td>
                <td>{!! $log->created_at !!}</td>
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
