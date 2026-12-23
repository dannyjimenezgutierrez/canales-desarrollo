<div id="archivosSubidos">
    <h3 class="txt-color-teal">Archivos Subidos</h3>
    @if($archivos->count() === 0)
        <p class="text-muted">No hay archivos subidos.</p>
    @else
        <table class="table">
            <thead>
            <tr>
                <th scope="col">Nombre</th>
                <th scope="col">Descripcion</th>
                <th scope="col">Usuario Encargado</th>
                <th scope="col">Fecha de Subida</th>
            </tr>
            </thead>
            <tbody>
            @foreach($archivos as $archivo)
                @php
                    $fileUrl = $archivo->graph_web_url ?: route($downloadRoute, [$archivo->id]);
                @endphp
                <tr>
                    <td>
                        <a href="{{ $fileUrl }}" target="_blank">{{ $archivo->file_name }} <i class="fa fa-eye"></i></a>
                    </td>
                    <td>{{ $archivo->description }}</td>
                    <td>{{ $archivo->user_name }}</td>
                    <td>{{ $archivo->created_at }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        @if($archivos->hasPages())
            <div class="text-right" style="margin-top: 10px;">
                {!! $archivos->appends(request()->except('page'))->links() !!}
            </div>
        @endif
    @endif
</div>

