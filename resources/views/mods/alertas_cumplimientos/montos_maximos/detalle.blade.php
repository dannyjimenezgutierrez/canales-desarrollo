<div class="modal-header">
  <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">
  <h3 class="txt-color-teal">
    Registro de alerta
  </h3>
  <dl class="row">
    <dt class="col-sm-6">Código:</dt>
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
  <div class="row">
    <div class="col col-12">
      <div class="table-responsive">
        <table class="table table-condensed table-bordered table-striped order" id="tabla">
          @if(isset($outgoings))
            <thead>
              <tr>
                <th class="text-center">Ref</th>
                <th class="text-center">Tipo</th>
                <th class="text-center">Fecha</th>
                <th>Cliente</th>
                <th>Beneficiario</th>
                <th class="text-right">Cantidad</th>
                <th class="text-center">Moneda</th>
                <th>Banco Beneficiario</th>
                <th class="text-center">Estatus</th>
              </tr>
            </thead>
            @foreach ($outgoings as $o)
              <tr>
                <td class="text-center"><span class="txt-color-greenDark"><strong>CBPSD{!!$o->tran_cod!!}</strong></span></td>
                @php
                  $tipo = $o->tran_tipo_transf;
                  $color = "txt-color-green";
                  if($o->tran_tipo_transf == 'I'){
                    $tipo = "Interna";
                    $color = "txt-color-green";
                  }
                  if($o->tran_tipo_transf == 'E'){
                    $tipo = "Externa";
                    $color = "txt-color-red";
                  }
                @endphp
                <td class="text-center"><strong class="{{$color}}">{!! $tipo !!}</strong></td>
                <td class="text-center">{{ date('d-m-Y', strtotime($o->tran_fch_valor)) }}</td>
                <td>{{ $o->per_sncorto }}</td>
                <td>{{ $o->tran_benef_nomb }}</td>
                <td class="text-right">{{ number_format($o->tran_monto, 2, '.', ',') }}</td>
                <td class="text-center">{{ $o->tran_moneda }}</td>
                <td>{{ $o->tran_bco1_nomb }}</td>
                <td class="text-center">
                  @php
                    $tran_status = (string) $o->tran_status; 
                    $tran_status_fmt = "";
                    switch ($tran_status) {
                      case \App\Extentions\Constants::ESTATUS_TRANSFERENCIA_REGISTRADA:
                        $tran_status_fmt = "<span class='label bg-color-yellow'> Registrada</span>";
                        break;
                      case \App\Extentions\Constants::ESTATUS_TRANSFERENCIA_CONFIRMADA:
                        $tran_status_fmt = "<span class='label label-success'> Confirmada</span>";
                        break;
                      case \App\Extentions\Constants::ESTATUS_TRANSFERENCIA_COMPLIANCE:
                        $tran_status_fmt = "<span class='label bg-color-grayDark'> Compliance</span>";
                        break;
                      case \App\Extentions\Constants::ESTATUS_TRANSFERENCIA_EJECUTADO_A:
                        $tran_status_fmt = "<span class='label label-primary'> Ejecutado</span>";
                        break;
                      case \App\Extentions\Constants::ESTATUS_TRANSFERENCIA_RECHAZADA:
                        $tran_status_fmt = "<span class='label label-danger'> Rechazada</span>";
                        break;
                      case \App\Extentions\Constants::ESTATUS_TRANSFERENCIA_EN_PROCESO:
                        $tran_status_fmt = "<span class='label bg-color-yellow'> En proceso</span>";
                        break;
                      case \App\Extentions\Constants::ESTATUS_TRANSFERENCIA_EJECUTADO_7:
                        $tran_status_fmt = "<span class='label bg-color-blueDark'> Ejecutado</span>";
                        break;
                      case \App\Extentions\Constants::ESTATUS_TRANSFERENCIA_PENDIENTE_APROBACION:
                        $tran_status_fmt = "<span class='label bg-color-blueLight'> Pendiente de aprobacion</span>";
                        break;
                      case \App\Extentions\Constants::ESTATUS_TRANSFERENCIA_PENDIENTE_AUTORIZAR:
                        $tran_status_fmt = "<span class='label bg-color-orange'> Pendiente por autorizar</span>";
                        break;
                      case \App\Extentions\Constants::ESTATUS_TRANSFERENCIA_PENDIENTE_EJECUTAR:
                        $tran_status_fmt = "<span class='label bg-color-purple'> Pendiente por ejecutar</span>";
                        break;
                      case \App\Extentions\Constants::ESTATUS_TRANSFERENCIA_AUTORIZADO:
                        $tran_status_fmt = "<span class='label bg-color-greenDark'> Autorizado</span>";
                        break;
                      case \App\Extentions\Constants::ESTATUS_TRANSFERENCIA_EN_REVISION:
                        $tran_status_fmt = "<span class='label bg-color-yellow'> En revision</span>";
                        break;
                      case \App\Extentions\Constants::ESTATUS_TRANSFERENCIA_PENDIENTE_ENVIAR:
                        $tran_status_fmt = "<span class='label bg-color-grayDark'> Pendiente por enviar</span>";
                        break;
                      case \App\Extentions\Constants::ESTATUS_TRANSFERENCIA_LISTA_PARA_ENVIAR:
                        $tran_status_fmt = "<span class='label bg-color-grayDark'> Lista para enviar</span>";
                        break;
                      case \App\Extentions\Constants::ESTATUS_TRANSFERENCIA_PENDIENTE_SOPORTES:
                        $tran_status_fmt = "<span class='label bg-color-grayDark'> Pendiente por Soportes</span>";
                        break;
                      case \App\Extentions\Constants::ESTATUS_TRANSFERENCIA_NO_PROCESADO:
                        $tran_status_fmt = "<span class='label bg-color-grayDark'> No Procesado</span>";
                        break;
                      case \App\Extentions\Constants::ESTATUS_TRANSFERENCIA_DEBITO_EN_PROCESO:
                        $tran_status_fmt = "<span class='label bg-color-orange'> Débito en proceso</span>";
                        break;
                      case \App\Extentions\Constants::ESTATUS_TRANSFERENCIA_DEBITADO_CORE:
                        $tran_status_fmt = "<span class='label label-success'> Debitado core</span>";
                        break;
                      default:
                        $tran_status_fmt = '<span class="label label-danger"> ' . $tran_status . '</span>';
                        break;
                    }
                  @endphp
                  {!! $tran_status_fmt !!}
                </td>
              </tr>
            @endforeach
          @endif
          @if(isset($incomings))
            <thead>
              <tr>
                <th class="text-center">Ref</th>
                <th class="text-center">Fecha</th>
                <th class="text-center">Banco Beneficiario</th>
                <th class="text-center">Ordenante</th>
                <th class="text-center">Banco Originador</th>
                <th class="text-center">Beneficiario / Cliente</th>
                <th class="text-center">Cuenta (Cliente)</th>
                <th class="text-center">Tipo</th>
                <th class="text-center">Monto</th>
                <th class="text-center">Moneda</th>
                <th class="text-center">Estatus</th>
              </tr>
            </thead>
            @foreach ($incomings as $i)
              <tr>
                <td class="text-center"><strong>CBPIC{!!$i->id!!}</strong></td>
                <td class="text-center">{{ date('d-m-Y', strtotime($i->created_at)) }}</td>
                <td class="text-center">{!! $i->ic_bco_benef !!}</td>
                <td class="text-center">{!! $i->ic_ordenante !!}</td>
                <td class="text-center">{!! $i->ic_bco_origen !!}</td>
                <td class="text-center">{!! $i->ic_nombre_benef !!}</td>
                <td class="text-center">{!! $i->ic_cuenta_cli !!}</td>
                <td class="text-center">{!! $i->ic_tipo !!}</td>
                <td class="text-right">{{ number_format($i->ic_monto, 2, '.', ',') }}</td>
                <td class="text-center">{!! $i->ic_moneda !!}</td>
                <td class="text-center">
                  @php
                    $ic_status = (string) $i->ic_status; 
                    $ic_status_fmt = "";
                    switch ($ic_status) {
                      case \App\Extentions\Constants::ESTATUS_INCOMING_NOTIFICADO:
                        $ic_status_fmt = "<span class='label bg-color-yellow'> Notificado</span>";
                        break;
                      case \App\Extentions\Constants::ESTATUS_INCOMING_EN_REVISION:
                        $ic_status_fmt = "<span class='label label-success'> En revisión</span>";
                        break;
                      case \App\Extentions\Constants::ESTATUS_INCOMING_RECHAZADO:
                        $ic_status_fmt = "<span class='label label-danger'> Rechazado</span>";
                        break;
                      case \App\Extentions\Constants::ESTATUS_INCOMING_EJECUTADO:
                        $ic_status_fmt = "<span class='label label-primary'> Ejecutado</span>";
                        break;
                      case \App\Extentions\Constants::ESTATUS_INCOMING_LIBERADO_POR_BANCO:
                        $ic_status_fmt = "<span class='label  bg-color-grayDark'> Liberado por Banco</span>";
                        break;
                      case \App\Extentions\Constants::ESTATUS_INCOMING_ENVIADO_AL_CORE:
                        $ic_status_fmt = "<span class='label label-warning'> Enviado al Core</span>";
                        break;
                    }
                  @endphp
                  {!! $ic_status_fmt !!}
                </td>
              </tr>
            @endforeach
          @endif
        </table>
      </div>
    </div>
  </div>
</div>
<div class="modal-footer">
  <button type="button" class="btn btn-danger" data-dismiss="modal">
    <i class="fa fa-times"></i> Cerrar
  </button>
</div>
