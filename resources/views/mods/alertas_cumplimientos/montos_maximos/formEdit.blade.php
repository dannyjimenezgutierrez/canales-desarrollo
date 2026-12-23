<div class="modal-header">
  <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">
  <div class="row">
    <div class="col-sm-6">
      <dl class="row">
        <dt class="col-sm-6">ID:</dt>
        <dd class="col-sm-6">{!! $item->id !!} </dd>
      </dl>
      <dl class="row">
        <dt class="col-sm-6">Fecha</dt>
        <dd class="col-sm-6">{!! $item->fecha_transaccion_formatted !!} </dd>
      </dl>
      <dl class="row">
        <dt class="col-sm-6">Tipo</dt>
        <dd class="col-sm-6">{!! $item->tipoAlerta->nombre !!} </dd>
      </dl>
      <dl class="row">
        <dt class="col-sm-6">Parámetro cliente</dt>
        <dd class="col-sm-6">{!! $item->tipo_cliente_label !!}</dd>
      </dl>
      <dl class="row">
        <dt class="col-sm-6">Parámetro Moneda</dt>
        <dd class="col-sm-6">{!! $item->moneda !!}</dd>
      </dl>
      <dl class="row">
        <dt class="col-sm-6">Parámetro Monto máximo</dt>
        <dd class="col-sm-6">{!! $item->monto_maximo !!}</dd>
      </dl>
      <dl class="row">
        <dt class="col-sm-6">Código cliente</dt>
        <dd class="col-sm-6">{!! $item->acceso_cod_cli !!}</dd>
      </dl>
      <dl class="row">
        <dt class="col-sm-6">Nombre cliente</dt>
        <dd class="col-sm-6">{!! $item->nombre_cliente !!}</dd>
      </dl>
      <dl class="row">
        <dt class="col-sm-6">Monto transacción</dt>
        <dd class="col-sm-6">{!! $item->monto_transaccion !!}</dd>
      </dl>
      <dl class="row">
        <dt class="col-sm-6">Cuenta</dt>
        <dd class="col-sm-6">{!! $item->cuenta_bancaria !!}</dd>
      </dl>
      <dl class="row">
        <dt class="col-sm-6">Operación</dt>
        <dd class="col-sm-6">{!! $item->tipo_transaccion_label !!}</dd>
      </dl>
      <dl class="row">
        <dt class="col-sm-6">Estatus</dt>
        <dd class="col-sm-6">{!! $item->estatusAlerta->nombre !!}</dd>
      </dl>
    </div>
    <div class="col-sm-6">
      <form id="formulario" action="{!! $route !!}" class="smart-form" method="post" novalidate="novalidate">    
        {{ csrf_field()}}
        {{ method_field('PUT') }}
        <div class="row" style="padding-right: 2rem;">
          <div class="col-sm-12">
            @include(
              'components.form.select',
              [
                'name' => 'estatus_alerta_cumplimiento_id',
                'label' => 'Estatus',
                'selected' => ($item != null && isset($item->estatus_alerta_cumplimiento_id) && $item->estatus_alerta_cumplimiento_id != "") ? $item->estatus_alerta_cumplimiento_id : '',
                'data'  => $estatusAlertaCumplimiento,
                'required' => true,
                'value' => $item ? $item->estatus_alerta_cumplimiento_id : null,
                'col' => ""
              ]
            )
            <div class="form-invalid-msg text-danger" id="validation-estatus_alerta_cumplimiento_id" style="margin-top: -1em;"></div>
          </div>
        </div>
        <div class="row" style="padding-right: 2rem; padding-top: 1rem;">
          <div class="col-sm-12">
            <label for="comentarios" class="label">Comentarios <span class="txt-color-red">*</span> <i class="icon-append fa fa-comment"></i></label>
            <textarea class="form-control" name="comentarios" id="comentarios" required rows="5"  
            >{!! ($item != null && isset($item->comentarios) && $item->comentarios != "" ) ? $item->comentarios : '' !!}</textarea>
          </div>
          <div class="form-invalid-msg text-danger" id="validation-comentarios"></div>
        </div>
      </form>
    </div>
  </div>
</div>
<div class="modal-footer">
  <button type="button" class="btn btn-danger" data-dismiss="modal">
    <i class="fa fa-times"></i> Cerrar
  </button>
  <button class="btn btn-primary" id="cmdExe" onclick="doCmdExe();">
    <i class="fa fa-save"></i> Editar
  </button>
</div>

<script>

  function doCmdExe() {
    $(".form-invalid-msg").empty()
    $("form#formulario").submit()
  }

  var pageFunction = function() {
    $(".form-invalid-msg").empty()

    // Validaciones
    $("form#formulario").validate({
      // Rules for form validation
      rules : {
        estatus_alerta_cumplimiento_id : {
          required : true
        },
        comentarios : {
          required : true
        }
      },
      messages : {
        estatus_alerta_cumplimiento_id : {
          required : formatFormError('Estatus es requerido')
        },
        comentarios : {
          required : formatFormError('Comentarios es requerido')
        }
      },
      // Ajax form submition
      submitHandler: function(form){
        
        $("#cmdExe").prop('disabled', true)

        $(form).ajaxSubmit({
          success: function (response) {
            if(response.result == true){

              let msgSmallBox = "Alerta de cumplimiento editada correctamente..."

              $("#cmdExe").prop('disabled', false)
              $("#remoteModal").modal('hide')
              $.smallBox({
                title : "Éxito",
                content : `<i class='fa fa-clock-o'></i> <i> ${msgSmallBox}</i>`,
                color : "#37c441",
                iconSmall : "fa fa-check fa-2x fadeInRight animated",
                timeout : 4000
              })
            }else{

              msgSmallBox = "Error al intentar editar la alerta de cumplimiento..."
              
              $("#cmdExe").prop('disabled', false)
              $.smallBox({
                title : "Error",
                content : `<i class='fa fa-clock-o'></i> <i> ${msgSmallBox}</i>`,
                color : "#37c441",
                iconSmall : "fa fa-times fa-2x fadeInRight animated",
                timeout : 4000
              })
            }
            mod.table.ajax.reload()
          },
          error: function (data) {
            $("#cmdExe").prop('disabled', false)
            if(data.responseJSON.validationErrors != undefined && data.responseJSON.validationErrors != null){
              let formErrors = data.responseJSON.validationErrors
              if(formErrors.estatus_alerta_cumplimiento_id != undefined){
                printValidationMsg(formErrors.estatus_alerta_cumplimiento_id, 'validation-estatus_alerta_cumplimiento_id')
              }
              if(formErrors.comentarios != undefined){
                printValidationMsg(formErrors.comentarios, 'validation-comentarios')
              }
            }
            $.smallBox({
              title : "Error",
              content : `<i class='fa fa-clock-o'></i> <i> ${data.responseJSON.message}...</i>`,
              color : "#C46A69",
              iconSmall : "fa fa-times fa-2x fadeInRight animated",
              timeout : 4000
            })
          }
        })
      },
      errorPlacement : function(error, element) {
        error.insertAfter(element.parent());
      }
    })
  }

  pageFunction();

  // Load form valisation dependency
  loadScript("js/plugin/jquery-form/jquery-form.min.js", pageFunction);

  function printValidationMsg(objetDataErrors, fieldId){
    if (objetDataErrors instanceof Array) {
      objetDataErrors.forEach(function (error, index){
        if(index > 0){
          $(`#${fieldId}`).append(`; `);
        }
        $(`#${fieldId}`).append(error);
      })
    }else{
      $(`#${fieldId}`).text(objetDataErrors);
    }
  }

  function formatFormError(message) {
    return `<div class="form-invalid-msg text-danger" style="margin-top: -1em;">${message}</div>`;
  }

</script>
