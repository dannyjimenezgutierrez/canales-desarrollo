<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>

<div class="modal-body">
    <table class="table">
        <thead>
        <tr>
            <th scope="col">Nombre Usuario</th>
            <th scope="col">Accion </th>
            <th scope="col">Fecha de Accion</th>
        </tr>
        </thead>
        <tbody>

        @foreach($audit as $a)
            <tr>
                <th >{!! $a->user_nombre !!}</th>
                <th >{!! $a->accion !!}</th>
                <th >{!! $a->created_at !!}</th>
            </tr>
        @endforeach


        </tbody>
    </table>


    <div class="modal-footer">
        <button type="button" class="btn btn-danger" data-dismiss="modal">
            <i class="fa fa-times"></i>
            Cerrar
        </button>
    </div>

</div>

