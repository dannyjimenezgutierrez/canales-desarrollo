<div class="modal-header">
    <h3 class="modal-title">Soportes de transferencia</h3>
</div>
<div class="modal-body">

    <h3 class="txt-color-teal">Nro Transferencia <strong>{!! $id !!}</strong></h3>
    <table class="table table-condensed table-bordered table-striped">
        <thead>
        <tr>
            {{--<th>Archivo</th>--}}
            <th>Descripción</th>
            <th>Mensaje</th>
            <th>Subido el</th>
            <th>Acciones</th>
        </tr>
        </thead>
        <tbody>
        @foreach($archivos as $row)
            <tr>
                {{--<td>{!! $row->file !!}</td>--}}
                <td>{!! $row->description !!}</td>
                <td>{!! $row->message !!}</td>
                <td>{!! $row->created_at->format('d-m-Y h:i a') !!}</td>
                <td>
{{--                    @if(is_file("/var/www/html/ebanking/storage/uploads/$row->user/$row->transactionId/$row->file"))--}}
                        <a href="{!! route('transferencias.download', [$row->id]) !!}" class="btn btn-circle">
                            <i class="fa fa-download" aria-hidden="true"></i>
                        </a>
{{--                    @endif--}}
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

