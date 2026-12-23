
<div class="modal-header">
    <h3 class="modal-title">{!! $titulo !!}</h3>
</div>
<div class="modal-body">

    <h3 class="txt-color-teal">Cliente: <strong>{!! $client->nombre_usuario !!}</strong></h3>
    <table class="table table-condensed table-bordered table-responsive-md table-striped order" id="tabla" >
        <thead>
        <tr>
            <th>Fecha</th>
            <th>Nombre de Usuario </th>
            <th>Accion</th>
            <th>Descripcion</th>
            <th>Comentario</th>
        </tr>
        </thead>
        <tbody>
        @foreach($item as $val)
            <tr>
                <td>{!! $val->created_at->format('d-m-Y') !!}</td>
                <td>{!! $val->user_name !!}</td>
                <td>{!! $val->action !!}</td>
                <td>{!! $val->description !!}</td>
                <td>{!! $val->comentario !!}</td>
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
