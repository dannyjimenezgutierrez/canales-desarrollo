<style>
  .dt-toolbar .centrar-columna {
    display: flex;
    justify-content: center; /* Centrar horizontalmente */
  }
</style>

<div class="row">
  <div class="col-xs-12 col-sm-7 col-md-7 col-lg-18">
    <h1 class="page-title txt-color-blueDark">
      <i class="fa fa-table fa-fw "></i>
      {!! ucfirst($title) !!}
      @if(isset($description)) <span>{!! $description !!}</span>@endif
    </h1>
  </div>
</div>
<div class="navbar navbar-default">
  <div class="container-fluid">
    <button class="btn navbar-btn btn-primary" onclick="mod.Edit()">
      <i class="fa fa-pencil" aria-hidden="true"></i>
      Editar Alerta
    </button>
    <button class="btn navbar-btn btn-default" onclick="mod.detalle()">
      <i class="fa fa-search" aria-hidden="true"></i>
      Detalle de alerta
    </button>
    <button class="btn navbar-btn btn-default" onclick="mod.Auditoria()">
      <i class="fa fa-search" aria-hidden="true"></i>
      Ver Historial
    </button>
    <button class="btn navbar-btn btn-primary" onclick="mod.VerOperacionesAfectadas()">
      <i class="fa fa-search" aria-hidden="true"></i>
      Transacciones afectadas
    </button>
    <form class="navbar-form navbar-right">
      <div class="form-group">
        <div class="input-group">
          <input type="text" autocomplete="off" id="txtDesde" value=""
            class="form-control datepicker">
          <span class="input-group-addon"><i class="fa fa-calendar"></i></span>
        </div>
      </div>
      <div class="form-group">
        <div class="input-group">
          <input type="text" autocomplete="off" id="txtHasta" value=""
            class="form-control datepicker">
          <span class="input-group-addon"><i class="fa fa-calendar"></i></span>
        </div>
      </div>
      <button type="button" onclick="mod.getData()" class="btn btn-default">Buscar</button>
    </form>
  </div>
</div>

<!-- widget grid -->
<section id="widget-grid" class="">
  <div class="row">
    <article class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
      <div class="jarviswidget jarviswidget-color-blueDark" id="wid-id-0"
        data-widget-colorbutton="false"
        data-widget-editbutton="false"
        data-widget-togglebutton="false"
        data-widget-deletebutton="false"
        data-widget-fullscreenbutton="false"
        data-widget-custombutton="false"
        data-widget-collapsed="false"
        data-widget-sortable="false"
      >
        <header>
          <span class="widget-icon"> <i class="fa fa-table"></i> </span>
          <h2>Alertas de Cumplimiento de Montos Máximos</h2>
        </header>
        <div>
          <div class="jarviswidget-editbox">
            <!-- This area used as dropdown edit box -->
          </div>
          <div class="widget-body no-padding">
            <div class="table-responsive">
              <table id="datatable" class="table table-striped table-bordered table-hover" width="100%">
                <thead>
                  <tr>
                    <th data-hide="phone">ID</th>
                    <th data-hide="phone,tablet">Fecha registro</th>
                    <th data-hide="phone,tablet">Tipo</th>
                    <th data-hide="phone,tablet">Param. cliente</th>
                    <th data-hide="phone,tablet">Param. moneda</th>
                    <th data-hide="phone,tablet">Param. monto max</th>
                    <th data-hide="phone,tablet">Cod Acceso</th>
                    <th data-hide="phone,tablet">Cliente</th>
                    <th data-hide="phone,tablet">Monto transacción</th>
                    <th data-hide="phone,tablet">Cuenta</th>
                    <th data-hide="phone,tablet">Operación</th>
                    <th data-hide="phone,tablet">Estatus</th>
                  </tr>
                  <tr>
                    <th>
                      <input type="text" id="txtId" class="form-control form-control-sm"
                        placeholder="Buscar ID" autocomplete="off"
                      />
                    </th>
                    <th>
                      <input type="text" id="txtFechaTransaccion" class="form-control form-control-sm"
                        placeholder="Buscar fecha registro" autocomplete="off"
                      />
                    </th>
                    <th>
                      <select id="lstTipoAlertaCumplimiento" class="form-control form-control-sm">
                        <option value="" selected>Todas</option>
                        @foreach ($tiposAlertaCumplimiento as $tac)
                          <option value="{{$tac->id}}">{!! $tac->nombre !!}</option>
                        @endforeach
                      </select>
                    </th>
                    <th>
                      <select id="lstTiposCliente" class="form-control form-control-sm">
                        <option value="" selected>Todos</option>
                        @foreach ($tiposClientes as $ktc => $vtc)
                          <option value="{{$ktc}}">{!! $vtc !!}</option>
                        @endforeach
                      </select>
                    </th>
                    <th>
                      <select id="lstMonedas" class="form-control form-control-sm">
                        <option value="" selected>Todos</option>
                        @foreach ($monedas as $km => $vm)
                          <option value="{{$km}}">{!! $vm !!}</option>
                        @endforeach
                      </select>
                    </th>
                    <th>
                      <input type="text" id="txtMontoMax" class="form-control form-control-sm"
                        placeholder="Buscar monto máximo" autocomplete="off"
                      />
                    </th>
                    <th>
                      <input type="text" id="txtCodAccesoCliente" class="form-control form-control-sm"
                        placeholder="Buscar código acceso" autocomplete="off"
                      />
                    </th>
                    <th>
                      <input type="text" id="txtNombreCliente" class="form-control form-control-sm"
                        placeholder="Buscar nombre cliente" autocomplete="off"
                      />
                    </th>
                    <th>
                      <input type="text" id="txtMontoTransaccion" class="form-control form-control-sm"
                        placeholder="Buscar monto transacción" autocomplete="off"
                      />
                    </th>
                    <th>
                      <input type="text" id="txtCuenta" class="form-control form-control-sm"
                        placeholder="Buscar cuenta" autocomplete="off"
                      />
                    </th>
                    <th>
                      <select id="lstTipoOperacion" class="form-control form-control-sm">
                        <option value="" selected>Todos</option>
                        @foreach ($tiposOperacion as $kto => $vto)
                          <option value="{{$kto}}">{!! $vto !!}</option>
                        @endforeach
                      </select>
                    </th>
                    <th>
                      <select id="lstEstatusAlertaCumplimiento" class="form-control form-control-sm">
                        <option value="" selected>Todos</option>
                        @foreach ($estatusAlertaCumplimiento as $eac)
                          <option value="{{$eac->id}}">{!! $eac->nombre !!}</option>
                        @endforeach
                      </select>
                    </th>
                  </tr>
                </thead>
                <tbody></tbody>
                <tfoot></tfoot>
              </table>
            </div>
          </div>
        </div>
      </div>
    </article>
  </div>
</section>
<!-- end widget grid -->

<!-- Mini Modal -->
<div class="modal fade modal-primary" id="remoteModal" tabindex="-1" role="dialog"
  aria-labelledby="remoteModal" aria-hidden="true"
>
  <div class="modal-dialog modal-lg">
    <div class="modal-content"></div>
  </div>
</div>
<!--  End Modal -->

<script>

  pageSetUp()

  /**
   * Creacion del objeto mod, con todos sus atributos
   *
   * @type
   */
  var mod = {
    modal: $("#remoteModal").modal({show: false}),
    modal_content: $("#remoteModal .modal-content"),
  };

  // pagefunction
  var pagefunction = function () {

    mod.getData = function () {
      var desde = $("#txtDesde").val();
      var hasta = $("#txtHasta").val();
      mod.table.ajax.url('{!! route('alertaMontoMaximo.records') !!}?d=' + desde + '&h=' + hasta).load();
    };

    mod.detalle = function () {
        if(mod.table.row({selected: true}).length == 0){
            $.smallBox({
                title: "Error",
                content: "<i class='fa fa-clock-o'></i> <i>Debe seleccionar una registro de la tabla...</i>",
                color: "#C46A69",
                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                timeout: 4000
            })
            return
        } else {
            id = mod.table.row({selected: true}).data().id
            mod.modal.modal({backdrop: 'static', keyboard: false});
            mod.modal.modal("show");
            loadURL("{!! route('alertaMontoMaximo.detalle') !!}/"+id, mod.modal_content);
        }
    }

    mod.Edit = function () {
      if(mod.table.row({selected: true}).length == 0){
        $.smallBox({
          title: "Error",
          content: "<i class='fa fa-clock-o'></i> <i>Debe seleccionar una registro de la tabla...</i>",
          color: "#C46A69",
          iconSmall: "fa fa-times fa-2x fadeInRight animated",
          timeout: 4000
        })
        return
      } else {
        id = mod.table.row({selected: true}).data().id
        this.modal.modal("show")
        loadURL("alertaMontoMaximo/" + id + "/edit", this.modal_content)
      }
    }

    mod.Auditoria = function(id) {
      if(mod.table.row({selected: true}).length == 0){
        $.smallBox({
          title: "Error",
          content: "<i class='fa fa-clock-o'></i> <i>Debe seleccionar una registro de la tabla...</i>",
          color: "#C46A69",
          iconSmall: "fa fa-times fa-2x fadeInRight animated",
          timeout: 4000
        })
        return
      }else{
        var data = mod.table.row({selected: true}).data()
        this.modal.modal({backdrop: 'static', keyboard: false})
        this.modal.modal("show")
        loadURL(`alertaMontoMaximo/auditoria/${data.id}`, this.modal_content)
      }
    }

    mod.VerOperacionesAfectadas = function(id) {
      if(mod.table.row({selected: true}).length == 0){
        $.smallBox({
          title: "Error",
          content: "<i class='fa fa-clock-o'></i> <i>Debe seleccionar una registro de la tabla...</i>",
          color: "#C46A69",
          iconSmall: "fa fa-times fa-2x fadeInRight animated",
          timeout: 4000
        })
        return
      }else{
        var data = mod.table.row({selected: true}).data()
        this.modal.modal({backdrop: 'static', keyboard: false})
        this.modal.modal("show")
        loadURL(`alertaMontoMaximo/transaccionesAfectadas/${data.id}`, this.modal_content)
      }
    }

    $("#txtId").bind('keyup', function (e) {
      if (e.keyCode == 13) {
        mod.table.column(0).search(this.value).draw()
      }
    })

    $("#txtFechaTransaccion").datepicker({
      dateFormat: "dd-mm-yy", changeMonth: true, numberOfMonths: 3
    }).on("change", function () {
      mod.table.ajax.url(
        '{!! route('alertaMontoMaximo.records') !!}?fechaTransaccion=' + $.datepicker.formatDate("dd.mm.yy", $("#txtFechaTransaccion").datepicker('getDate'))
      ).load();
    });

    $("#lstTipoAlertaCumplimiento").bind('change', function(e) {
      mod.table.column(2).search(this.value).draw()
    })

    $("#lstTiposCliente").bind('change', function(e) {
      mod.table.column(3).search(this.value).draw()
    })

    $("#lstMonedas").bind('change', function(e) {
      mod.table.column(4).search(this.value).draw()
    })

    $("#txtMontoMax").bind('keyup', function (e) {
      if (e.keyCode == 13) {
        mod.table.column(5).search(this.value).draw()
      }
    })

    $("#txtCodAccesoCliente").bind('keyup', function (e) {
      if (e.keyCode == 13) {
        mod.table.column(6).search(this.value).draw()
      }
    })

    $("#txtNombreCliente").bind('keyup', function (e) {
      if (e.keyCode == 13) {
        mod.table.column(7).search(this.value).draw()
      }
    })

    $("#txtMontoTransaccion").bind('keyup', function (e) {
      if (e.keyCode == 13) {
        mod.table.column(8).search(this.value).draw()
      }
    })

    $("#txtCuenta").bind('keyup', function (e) {
      if (e.keyCode == 13) {
        mod.table.column(9).search(this.value).draw()
      }
    })

    $("#lstTipoOperacion").bind('change', function(e) {
      mod.table.column(10).search(this.value).draw()
    })

    $("#lstEstatusAlertaCumplimiento").bind('change', function(e) {
      mod.table.column(11).search(this.value).draw()
    })

    mod.table = $('#datatable'). DataTable({
      processing: true,
      serverSide: true,
      responsive: true,
      orderCellsTop: true,
      fixedHeader: true,
      select: true,
      ajax: '{!! route('alertaMontoMaximo.records') !!}',
      lengthMenu: [[10, 25, 50, 100, 200, 300, -1], [10, 25, 50, 100, 200, 300, "Todos"]],
      order: [1, 'desc'],
      columns: [
        {
          data: 'id',
          name: 'id',
          title: 'Código',
          searchable: true,
          render: function (data) {
              return '<span class="txt-color-greenDark"><strong>' + data + '</strong></span>';
          }
        },
        {
          data: 'fecha_transaccion',
          name: 'fecha_transaccion',
          title: 'Fecha',
          searchable: true,
        },
        {
          data: 'tipo_alerta_cumplimiento_id',
          name: 'tipo_alerta_cumplimiento_id',
          title: 'Tipo',
          searchable: true,
          render: function(data, type, row) {
            return `${row.tipo_alerta.nombre}`;
          }
        },
        {
          data: 'tipo_cliente',
          name: 'tipo_cliente',
          title: 'Param. Cliente',
          searchable: true,
          render: function(data, type, row) {
            return `${row.tipo_cliente_label}`;
          }
        },
        {
          data: 'moneda',
          name: 'moneda',
          title: 'Moneda',
          searchable: true
        },
        {
          data: 'monto_maximo',
          name: 'monto_maximo',
          title: 'Monto Máximo',
          searchable: true
        },
        {
          data: 'acceso_cod_cli',
          name: 'acceso_cod_cli',
          title: 'Código Cliente',
          searchable: true
        },
        {
          data: 'nombre_cliente',
          name: 'nombre_cliente',
          title: 'Nombre Cliente',
          searchable: true
        },
        {
          data: 'monto_transaccion',
          name: 'monto_transaccion',
          title: 'Monto transacción',
          searchable: true
        },
        {
          data: 'cuenta_bancaria',
          name: 'cuenta_bancaria',
          title: 'Cuenta',
          searchable: true
        },
        {
          data: 'tipo_transaccion',
          name: 'tipo_transaccion',
          title: 'Transacción',
          searchable: true,
          render: function(data, type, row) {
            return `${row.tipo_transaccion_label}`;
          }
        },
        {
          data: 'estatus_alerta_cumplimiento_id',
          name: 'estatus_alerta_cumplimiento_id',
          title: 'Estatus',
          searchable: true,
          render: function(data, type, row) {
            return `${row.estatus_alerta.nombre}`;
          }
        }
      ],
      sDom: "<'dt-toolbar'<'col-md-6 text-left'l><'col-md-6 text-right'B>r>" +
        "t" +
        "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",
      buttons: [
        {
          className: 'btn btn-default', text: '<i class="fa fa-file-excel-o"></i> Ms-Excel',
          action: function(e, dt, node, config) {
            exportAll('xls')
          }
        },
        {
          className: 'btn btn-default', text: '<i class="fa fa-file-pdf-o"></i> Archivo PDF',
          action: function(e, dt, node, config) {
            exportAll('pdf')
          }
        }
      ],
      language: {
        "sProcessing": "Procesando...",
        "sLengthMenu": "Mostrar _MENU_ registros",
        "sZeroRecords": "No se encontraron resultados",
        "sEmptyTable": "Ningún dato disponible en esta tabla",
        "sInfo": "del _START_ al _END_ de un total de _TOTAL_ registros",
        "sInfoEmpty": "Mostrando registros del 0 al 0 de un total de 0 registros",
        "sInfoFiltered": "(filtrado de un total de _MAX_ registros)",
        "sInfoPostFix": "",
        "sSearch": "Buscar:",
        "sUrl": "",
        "sInfoThousands": ",",
        "sLoadingRecords": "Cargando...",
        "oPaginate": {
          "sFirst": "Primero",
          "sLast": "Último",
          "sNext": "Siguiente",
          "sPrevious": "Anterior"
        },
        "oAria": {
          "sSortAscending": ": Activar para ordenar la columna de manera ascendente",
          "sSortDescending": ": Activar para ordenar la columna de manera descendente"
        }
      },
      autoWidth: true,
      columnDefs: [
        {
          "className": "text-center", "targets": "_all"
        }
      ],
      initComplete: function (settings, json) {
        $('#datatable_filter input').unbind();
        $('#datatable_filter input').bind('keyup', function (e) {
          if (e.keyCode == 13) {
            mod.table.search(this.value).draw();
          }
        });
      }
    })


      function exportAll(type) {
          var desde = $("#txtDesde").val();
          var hasta = $("#txtHasta").val();
          var id = $("#txtId").val();
          var fechaTransaccion = $("#txtFechaTransaccion").val();
          var tipoAlerta = $("#lstTipoAlertaCumplimiento").val();
          var tiposCliente = $("#lstTiposCliente").val();
          var moneda = $("#lstMonedas").val();
          var montoMax = $("#txtMontoMax").val();
          var codAccesoCliente = $("#txtCodAccesoCliente").val();
          var nombreCliente = $("#txtNombreCliente").val();
          var montoTransaccion = $("#txtMontoTransaccion").val();
          var cuenta = $("#txtCuenta").val();
          var tipoOperacion = $("#lstTipoOperacion").val();
          var estatus = $("#lstEstatusAlertaCumplimiento").val();

          let url = `{!! route('alertaMontoMaximo.records_file_out') !!}`
          url = `${url}?type=${type}&d=${desde}&h=${hasta}&id=${id}&fechaTransaccion=${fechaTransaccion}&tipoAlerta=${tipoAlerta}&tiposCliente=${tiposCliente}&moneda=${moneda}&montoMax=${montoMax}&codAccesoCliente=${codAccesoCliente}&nombreCliente=${nombreCliente}&montoTransaccion=${montoTransaccion}&cuenta=${cuenta}&tipoOperacion=${tipoOperacion}&estatus=${estatus}`
          window.open(url, '_blank')
      }


  }

  loadScript("js/plugin/datatables/Select-1.3.0/js/dataTables.select.js", function () {
    pagefunction()
  })


</script>
