
<div class="modal-header">
    <h3 class="modal-title">{{ $title }}</h3>
</div>
<div class="modal-body">
    <h3 class="txt-color-teal">Nro DE LOTE<strong>{!! $id !!}</strong></h3>
    <table class="table table-condensed table-bordered table-striped order" id="tabla" >
        <thead>
        <tr>
            <th>Fecha</th>
            <th>Usuario</th>
            <th>Titulo </th>
            <th>Accion </th>
        </tr>
        </thead>
        <tbody>
        @foreach($audit as $a)
            <tr>
                <td>{!! $a->created_at->format('d-m-Y') !!}</td>
                <td>{!! $a->usuario!!}</td>
                <td>{!! $a->title!!}</td>
                <td>{!! $a->accion!!}</td>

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
