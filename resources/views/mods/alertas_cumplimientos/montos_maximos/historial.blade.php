<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">
  <h3 class="txt-color-teal">
      Registro de alerta
  </h3>
  <dl class="row">
    <dt class="col-sm-6">ID:</dt>
    <dd class="col-sm-6">{!! $alerta->id !!} </dd>
  </dl>
  <dl class="row">
    <dt class="col-sm-6">Fecha</dt>
    <dd class="col-sm-6">{!! $alerta->fecha_transaccion_formatted !!} </dd>
  </dl>
  <dl class="row">
    <dt class="col-sm-6">Tipo</dt>
    <dd class="col-sm-6">{!! $alerta->tipoAlerta->nombre !!} </dd>
  </dl>
  <dl class="row">
    <dt class="col-sm-6">Parámetro cliente</dt>
    <dd class="col-sm-6">{!! $alerta->tipo_cliente_label !!}</dd>
  </dl>
  <dl class="row">
    <dt class="col-sm-6">Parámetro Moneda</dt>
    <dd class="col-sm-6">{!! $alerta->moneda !!}</dd>
  </dl>
  <dl class="row">
    <dt class="col-sm-6">Parámetro Monto máximo</dt>
    <dd class="col-sm-6">{!! $alerta->monto_maximo !!}</dd>
  </dl>
  <dl class="row">
    <dt class="col-sm-6">Código cliente</dt>
    <dd class="col-sm-6">{!! $alerta->acceso_cod_cli !!}</dd>
  </dl>
  <dl class="row">
    <dt class="col-sm-6">Nombre cliente</dt>
    <dd class="col-sm-6">{!! $alerta->nombre_cliente !!}</dd>
  </dl>
  <dl class="row">
    <dt class="col-sm-6">Monto transacción</dt>
    <dd class="col-sm-6">{!! $alerta->monto_transaccion !!}</dd>
  </dl>
  <dl class="row">
    <dt class="col-sm-6">Cuenta</dt>
    <dd class="col-sm-6">{!! $alerta->cuenta_bancaria !!}</dd>
  </dl>
  <dl class="row">
    <dt class="col-sm-6">Operación</dt>
    <dd class="col-sm-6">{!! $alerta->tipo_transaccion_label !!}</dd>
  </dl>
  <dl class="row">
    <dt class="col-sm-6">Estatus</dt>
    <dd class="col-sm-6">{!! $alerta->estatusAlerta->nombre !!}</dd>
  </dl>
  <table class="table table-condensed table-bordered table-striped order" id="tabla">
    <thead>
      <tr>
        <th>Fecha</th>
        <th>Operación</th>
        <th>Usuario</th>
        <th>Detalles</th>
      </tr>
    </thead>
    <tbody>
      @foreach($historial as $h)
        <tr>
          <td>{!! $h->created_dmy_hia !!}</td>
          <td>{!! $h->operacion_label !!}</td>
          <td>{!! $h->user_names !!}</td>
          <td>
            @if ($h->data_resumen != null)
              <ul>
                @foreach ($h->data_resumen as $key => $value)
                  <li><strong>{{ ucfirst(str_replace('_', ' ', $key)) }}:</strong> 
                    @if(is_array($value))
                      @if($key == 'transacciones')
                        <ul>
                          @foreach ($value as $valueTransaccion)
                            @isset($valueTransaccion->tabla_referencial_nombre)
                              <li>Tabla {{$valueTransaccion->tabla_referencial_nombre}}.
                            @endisset
                            @isset($valueTransaccion->tabla_referencial_id)
                              ID: {{$valueTransaccion->tabla_referencial_id}}. </li>
                            @endisset
                          @endforeach
                        </ul>
                      @endif
                    @else
                      {{ $value }}
                    @endif
                  </li>
                @endforeach
              </ul>
            @else
              [Datos no disponibles]
            @endif
          </td>
        </tr>
      @endforeach
    </tbody>
  </table>
</div>
<div class="modal-footer">
  <button type="button" class="btn btn-danger" data-dismiss="modal">
    <i class="fa fa-times"></i> Cerrar
  </button>
</div>
