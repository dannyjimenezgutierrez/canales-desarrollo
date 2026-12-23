<div class="modal-header">
  <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">
  <form id="formulario" action="{!! $route !!}" class="smart-form" method="post" novalidate="novalidate">
    {{ csrf_field()}}
    @if ($oper == 'edit')
      {{ method_field('PUT') }}
    @endif
    <fieldset>
      <div class="row">
        <div class="col col-6" style="margin-top: 1em;">
          @include(
            'components.form.select',
            [
              'name' => 'tipo_cliente',
              'label' => 'Tipo de Cliente',
              'selected' => ($item != null && isset($item->tipo_cliente) && $item->tipo_cliente != "") ? $item->tipo_cliente : '',
              'data'  => $tiposCliente,
              'required' => true,
              'value' => $item ? $item->tipo_cliente : null,
              'col' => ""
            ]
          )
          <div class="form-invalid-msg text-danger" id="validation-tipo_cliente" style="margin-top: -1em;"></div>
        </div>
        <div class="col col-6" style="margin-top: 1em;">
          @include(
            'components.form.select',
            [
              'name' => 'tipo_transaccion',
              'label' => 'Tipo de Transacción',
              'selected' => ($item != null && isset($item->tipo_transaccion) && $item->tipo_transaccion != "") ? $item->tipo_transaccion : '',
              'data'  => $tiposTransaccion,
              'required' => true,
              'value' => $item ? $item->tipo_transaccion : null,
              'col' => ""
            ]
          )
          <div class="form-invalid-msg text-danger" id="validation-tipo_transaccion" style="margin-top: -1em;"></div>
        </div>
      </div>
      <div class="row">
        <div class="col col-6" style="margin-top: 1em;">
          @include(
            'components.form.select',
            [
              'name' => 'moneda',
              'label' => 'Moneda',
              'selected' => ($item != null && isset($item->moneda) && $item->moneda != "") ? $item->moneda : '',
              'data'  => $monedas,
              'required' => true,
              'value' => $item ? $item->moneda : null,
              'col' => ""
            ]
          )
          <div class="form-invalid-msg text-danger" id="validation-moneda" style="margin-top: -1em;"></div>
        </div>
        <div class="col col-6" style="margin-top: 1em;">
          @include(
            'components.form.text',
            [
              'name' => 'monto_maximo',
              'label' => 'Monto Máximo',
              'class' => 'money',
              'required' => true,
              'value' => ($item != null && isset($item->monto_maximo) && $item->monto_maximo != "" ) ? $item->monto_maximo : '',
              'noCool' => true
            ]
          )
          <div class="form-invalid-msg text-danger" id="validation-monto_maximo"></div>
        </div>
      </div>
    </fieldset>
  </form>
</div>
<div class="modal-footer">
  <button type="button" class="btn btn-danger" data-dismiss="modal">
    <i class="fa fa-times"></i> Cerrar
  </button>
  <button class="btn btn-primary" id="cmdExe" onclick="doCmdExe();">
    <i class="fa fa-save"></i>
    @if ($oper == 'edit')
      Editar
    @else
      Crear
    @endif
  </button>
</div>

<script>

  function doCmdExe() {
    $(".form-invalid-msg").empty()
    $("form#formulario").submit()
  }

  var pageFunction = function() {
    $(".form-invalid-msg").empty()

    $.validator.addMethod("montoValido", function(value, element){
      return this.optional(element) || /^\d{1,3}(,\d{3})*(\.\d{2})?$/.test(value)
    }, formatFormError(`Monto máximo inválido`))

    // Validaciones
    $("form#formulario").validate({
      // Rules for form validation
      rules : {
        tipo_cliente : {
          required : true
        },
        tipo_transaccion : {
          required : true
        },
        moneda : {
          required : true
        },
        monto_maximo : {
          required : true,
          montoValido: true
        }
      },
      messages : {
        tipo_cliente : {
          required : formatFormError('Tipo de cliente es requerido')
        },
        tipo_transaccion : {
          required : formatFormError('Tipo de transacción es requerido')
        },
        moneda : {
          required : formatFormError('Moneda es requerida')
        },
        monto_maximo : {
          required : formatFormError('Monto máximo es requerido'),
          montoValido: formatFormError('Monto máximo inválido')
        }
      },
      // Ajax form submition
      submitHandler: function(form){

        $("#cmdExe").prop('disabled', true)

        $(form).ajaxSubmit({
          success: function (response) {
            if(response.result == true){

              @if($oper == 'edit')
                let msgSmallBox = "Parámetro transaccional editado correctamente..."
              @else
                let msgSmallBox = "Parámetro transaccional agregado correctamente..."
              @endif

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

              @if($oper == 'edit')
                let msgSmallBox = "Error al intentar editar el parámetro transaccional..."
              @else
                let msgSmallBox = "Error al intentar agregar el parámetro transaccional..."
              @endif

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
              if(formErrors.tipo_cliente != undefined){
                printValidationMsg(formErrors.tipo_cliente, 'validation-tipo_cliente')
              }
              if(formErrors.tipo_transaccion != undefined){
                printValidationMsg(formErrors.tipo_transaccion, 'validation-tipo_transaccion')
              }
              if(formErrors.moneda != undefined){
                printValidationMsg(formErrors.moneda, 'validation-moneda')
              }
              if(formErrors.monto_maximo != undefined){
                printValidationMsg(formErrors.monto_maximo, 'validation-monto_maximo')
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

    $(".money").on({
      "focus": function (event) {
        $(event.target).select();
      },
      "keyup": function (event) {
        $(event.target).val(function (index, value) {
          if (String(value).length > 2) {
            let monto = value.replace(/\D/g, "")
              .replace(/([0-9])([0-9]{2})$/, '$1.$2')
              .replace(/\B(?=(\d{3})+(?!\d)\.?)/g, ",")
            monto = monto.split(".")
            let decimales = monto[1].replace(',', '')
            return monto[0] + '.' + decimales
          } else {
            return value;
          }
        })
      }
    })

    $('.money').trigger('keyup')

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
