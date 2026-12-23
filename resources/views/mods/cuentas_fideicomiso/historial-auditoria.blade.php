<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">
    <h3 class="txt-color-teal">
       Cuenta:  <strong>{!! $cuentaFideicomiso->cta_ccuenta !!}</strong>
    </h3>
    <dl class="row">
        <dt class="col-sm-3">Código cliente</dt>
        <dd class="col-sm-9">{!! $cuentaFideicomiso->cod_cli !!}&nbsp;</dd>
        <dt class="col-sm-3">Identificación</dt>
        <dd class="col-sm-9">{!! $tpersona != null ? $tpersona->identificacion : '' !!}&nbsp;</dd>
        <dt class="col-sm-3">Nombre de cuenta</dt>
        <dd class="col-sm-9">
            {!! $cuentaFideicomiso->nombreCuenta != null ? $cuentaFideicomiso->nombreCuenta->nombre : '[Sin asignar]' !!}&nbsp;
        </dd>
        <dt class="col-sm-3">Cliente</dt>
        <dd class="col-sm-9">{!! $tpersona != null ? $tpersona->acceso_nombres : '' !!}&nbsp;</dd>
        <dt class="col-sm-3">Usuario</dt>
        <dd class="col-sm-9">{!! $cuentaFideicomiso->clienteAcceso != null ? $cuentaFideicomiso->clienteAcceso->acceso_login : '[No tiene]' !!}&nbsp;</dd>
        <dt class="col-sm-3">Moneda</dt>
        <dd class="col-sm-9">{!! $cuentaFideicomiso->divisa !!}&nbsp;</dd>
        <dt class="col-sm-3">Apertura</dt>
        <dd class="col-sm-9">{!! $cuentaFideicomiso->fecha_apertura_dmy_fmt !!}&nbsp;</dd>
        <dt class="col-sm-3">Estatus</dt>
        <dd class="col-sm-9 text-uppercase">{!! $cuentaFideicomiso->estado_cuenta !!}&nbsp;</dd>
        <dt class="col-sm-3">Creada</dt>
        <dd class="col-sm-9">{!! $cuentaFideicomiso->created_at_dmy_hia !!}&nbsp;</dd>
    </dl>
    <table class="table table-condensed table-bordered table-striped order" id="tabla" >
        <thead>
        <tr>
            <th>Fecha asignación</th>
            <th>Monto</th>
            <th>Usuario</th>
            <th>Detalles</th>
        </tr>
        </thead>
        <tbody>
            @foreach($historialCta as $hc)
                <tr>
                    <td>{!! $hc->fecha_asignacion_dmy_hia !!}</td>
                    <td>{!! number_format($hc->monto, 2, '.', ',') !!}</td>
                    <td>{!! $hc->usuario!!}</td>
                    <td>{!! $hc->detalles!!}</td>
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
