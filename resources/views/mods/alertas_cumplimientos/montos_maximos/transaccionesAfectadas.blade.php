@php
  $montoAcumulado = 0;
  $trxIDmontoSoprepasado = null;
  $isTrxMontoSobrepasadoFound = false;
  foreach($trxs as $t){
    switch( $t['alertaCumplimentoAfectada']->tabla_referencial_nombre ) {
      case(\App\Extentions\Constants::TABLA_OUTGOING_ALERTA_CUMPLIMIENTO):
        $montoAcumulado += $t['transaccion']->tran_monto;
        if($isTrxMontoSobrepasadoFound == false && $montoAcumulado >= $alerta->monto_maximo){
          $isTrxMontoSobrepasadoFound = true;
          $trxIDmontoSoprepasado = $t['alertaCumplimentoAfectada']->id;
        }
        break;
      case(\App\Extentions\Constants::TABLA_INCOMING_ALERTA_CUMPLIMIENTO):
        $montoAcumulado += $t['transaccion']->ic_monto;
        if($isTrxMontoSobrepasadoFound == false && $montoAcumulado >= $alerta->monto_maximo){
          $isTrxMontoSobrepasadoFound = true;
          $trxIDmontoSoprepasado = $t['alertaCumplimentoAfectada']->id;
        }
        break;
    }   
  }
@endphp
<div class="modal-header">
  <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">
  <dl class="row">
    <dt class="col-sm-6">Código:</dt>
    <dd class="col-sm-6">{!! $alerta->id !!} </dd>
  </dl>
  <dl class="row">
    <dt class="col-sm-6">Fecha</dt>
    <dd class="col-sm-6">{!! $alerta->fecha_transaccion_formatted !!} </dd>
  </dl>
  <dl class="row">
    <dt class="col-sm-6">Moneda</dt>
    <dd class="col-sm-6">{!! $alerta->moneda !!}</dd>
  </dl>
  <dl class="row">
    <dt class="col-sm-6">Monto máximo</dt>
    <dd class="col-sm-6">{!! number_format($alerta->monto_maximo, 2, '.', ',') !!}</dd>
  </dl>
  <dl class="row">
    <dt class="col-sm-6">Monto acumulado</dt>
    <dd class="col-sm-6">{!! number_format($montoAcumulado, 2, '.', ',')!!}</dd>
  </dl>
  
  <h3 class="txt-color-teal">Transferencias Afectadas </h3>
  <table class="table table-condensed table-bordered table-striped order" id="tabla" >
    <thead>
      <tr>
          <th>Fecha</th>
          <th>Id TRX</th>
          <th>Usuario</th>
          <th>Beneficiario</th>
          <th>Monto</th>
          <th>Subtotal</th>
      </tr>
    </thead>
    <tbody>
      @php
        $montoAcumulado = 0;
      @endphp
      @foreach($trxs as $t)
        @php
          switch( $t['alertaCumplimentoAfectada']->tabla_referencial_nombre ) {
            case(\App\Extentions\Constants::TABLA_OUTGOING_ALERTA_CUMPLIMIENTO):
              $montoAcumulado += $t['transaccion']->tran_monto;
              break;
            case(\App\Extentions\Constants::TABLA_INCOMING_ALERTA_CUMPLIMIENTO):
              $montoAcumulado += $t['transaccion']->ic_monto;
              break;
          }   
        @endphp
        <tr 
          class="{!!  $trxIDmontoSoprepasado == $t['alertaCumplimentoAfectada']->id ? 'text-danger' : '' !!}"
          style="{!! $trxIDmontoSoprepasado == $t['alertaCumplimentoAfectada']->id ? 'font-weight: bold;' : '' !!}"
        > 
          @switch( $t['alertaCumplimentoAfectada']->tabla_referencial_nombre )
            @case(\App\Extentions\Constants::TABLA_OUTGOING_ALERTA_CUMPLIMIENTO)
              <td data-order="{{ \Carbon\Carbon::parse($t['transaccion']->created_at)->getTimestamp() }}">
                {{ date('d/m/Y h:i a', strtotime($t['transaccion']->created_at)) }}
              </td>
              <td>{!! $t['transaccion']->tran_cod !!}</td>
              <td>{!! $t['transaccion']->cliente->per_sncorto!!}</td>
              <td>{!! ucfirst($t['transaccion']->tran_benef_nomb) !!}</td>
              <td class="text-right">{!! number_format($t['transaccion']->tran_monto, 2, '.', ',') !!}</td>
              <td class="text-right">{!! number_format($montoAcumulado, 2, '.', ',') !!}</td>
              @break
            @case(\App\Extentions\Constants::TABLA_INCOMING_ALERTA_CUMPLIMIENTO)
              <td  data-order="{{ \Carbon\Carbon::parse($t['transaccion']->created_at)->getTimestamp() }}">
                {{ date('d/m/Y h:i a', strtotime($t['transaccion']->created_at)) }}
              </td>
              <td>{!! $t['transaccion']->id !!}</td>
              <td>{!! $t['transaccion']->ic_ordenante !!}</td>
              <td>{!! ucfirst($t['transaccion']->ic_nombre_benef) !!}</td>
              <td class="text-right">{!! number_format($t['transaccion']->ic_monto, 2, '.', ',') !!}</td>
              <td class="text-right">{!! number_format($montoAcumulado, 2, '.', ',') !!}</td>
              @break
          @endswitch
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
    $('#tabla').DataTable({
      "order": [[ 0, "asc" ]], // Ordenar por la primera columna (Fecha) de forma creación ascendente
      "columnDefs": [
        { "orderable": false, "targets": [0, 1, 2, 3, 4] } // Deshabilitar ordenamiento de columnas
      ]
    });
  });
</script>
