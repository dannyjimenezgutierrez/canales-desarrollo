
<div class="modal-header">
    <h3 class="modal-title">{{ $title }}</h3>
</div>
<div class="modal-body">

    <h3 class="txt-color-teal">Nro Solicitud de Tarjetas <strong>{!! $id !!}</strong></h3>
    <table class="table table-condensed table-bordered table-striped order" id="tabla" >
        <thead>
        <tr>
            <th>Fecha</th>
            <th>Id Transferencia</th>
            <th>Usuario</th>
            <th>Canal </th>
            <th>Observaciones </th>
        </tr>
        </thead>
        <tbody>
        @foreach($hist as $h)
            <tr>
                <td>{!! $h->created_at->format('d-m-Y') !!}</td>
                <td>{!! $h->solicitud_id !!}</td>
                <td>{!! $h->user_name!!}</td>
                <td>{!! $h->canal!!}</td>
                <td>{!! $h->description!!}</td>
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
