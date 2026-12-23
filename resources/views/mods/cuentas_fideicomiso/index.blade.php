<style>
    /* En tu archivo CSS */
    .dt-toolbar .centrar-columna {
        display: flex;
        justify-content: center; /* Centrar horizontalmente */
    }
</style>

<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-18">
        <h1 class="page-title txt-color-blueDark">
            <i class="fa fa-table fa-fw "></i>
            {!! ucfirst($title) !!} @if(isset($description))
                <span>  {!! $description !!}</span>
            @endif
        </h1>
    </div>

</div>

<div class="navbar navbar-default">
    <div class="container-fluid">
        <button class="btn navbar-btn btn-default" onclick="mod.Add()">
            <i class="fa fa-plus-square" aria-hidden="true"></i>
            Crear Nueva Cuenta
        </button>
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
                    <h2>Cuentas de Fideicomiso</h2>
                </header>
                <div>
                    <div class="jarviswidget-editbox">
                    </div>
                    <div class="widget-body no-padding">
                        <table id="datatable" class="table table-striped table-bordered table-hover" width="100%">
                            <thead></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </article>
    </div>
</section>

<!-- Mini Modal -->
<div class="modal fade modal-primary" id="remoteModal" tabindex="-1" role="dialog"
     aria-labelledby="remoteModal" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
        </div>
    </div>
</div>
<!--  End Modal -->

<script>

    pageSetUp();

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

        mod.Add = function () {
            mod.modal.modal({backdrop: 'static', keyboard: false});
            mod.modal.modal("show");
            loadURL("{!! route('ctafideicomiso.create') !!}", mod.modal_content);
        }

        mod.Edit = function(id) {
            if (id != null) {
                this.modal.modal("show")
                loadURL("ctafideicomiso/" + id + "/edit", this.modal_content);
            } else {
                $.smallBox({
                    title: "Error",
                    content: "<i class='fa fa-clock-o'></i> <i>Debe seleccionar una registro de la tabla...</i>",
                    color: "#C46A69",
                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                    timeout: 4000
                })
            }
        }

        mod.auditoria = function(id) {
            if (id != null) {
                this.modal.modal("show")
                loadURL(`ctafideicomiso/auditoria/${id}`, this.modal_content);
            } else {
                $.smallBox({
                    title: "Error",
                    content: "<i class='fa fa-clock-o'></i> <i>Debe seleccionar una registro de la tabla...</i>",
                    color: "#C46A69",
                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                    timeout: 4000
                })
            }
        }

        /**
         * Constructor del Datatable de cuentas de fideicomiso
         * @type {*|jQuery}
         */
        mod.table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            ajax: `{!! route('ctafideicomiso.records') !!}`,
            order: [[0, 'desc']],
            columns: [
                {
                    data: 'id', name: 'id', title: 'ID', visible: false
                },
                {
                    data: 'cod_cli', name: 'cod_cli', title: 'Código cliente'
                },
                {
                    data: 'cta_ccuenta', name: 'cta_ccuenta', title: 'Código cuenta'
                },
                {
                    data: 'nombre_cuenta', name: 'nombre_cuenta', title: 'Nombre',
                    render: function (data, type, row) {
                        return data != undefined && data != null ? data.nombre : '[sin asignar]'
                    }
                },
                {
                    data: 'tpersona_identificacion',
                    name: 'tpersona_identificacion',
                    title: 'Identificación',
                    searchable: false
                },
                {
                    data: 'tpersona_acceso_nombres',
                    name: 'tpersona_acceso_nombres',
                    title: 'Cliente',
                    searchable: false
                },
                {
                    data: 'descripcion',
                    name: 'descripcion',
                    title: 'Usuario',
                    render: function (data, type, row) {
                        return data != undefined && data != null ? data : '[no tiene]'
                    }
                },
                {
                    data: 'fecha_apertura_dmy', name: 'fecha_apertura', title: 'Apertura'
                },
                {
                    data: 'estado_cuenta', name: 'estado_cuenta', title: 'Estatus',
                    render: function (data, type, row) {
                        if(data === 'inactiva'){
                            return `<span class="label label-danger text-uppercase">${data}</span>`
                        }else if (data === 'activa'){
                            return `<span class="label label-success text-uppercase">${data}</span>`
                        }else if (data === 'bloqueada'){
                            return `<span class="label label-warning text-uppercase">${data}</span>`
                        }
                    }
                },
                {
                    data: 'divisa', name: 'divisa', title: 'Moneda'
                },
                {
                    data: 'monto', name: 'monto', title: 'Monto',
                    render: function (data) {
                        return $.fn.dataTable.render.number(',', '.', 2, '').display(data)
                    }
                },
                {
                    data: null,
                    title: 'Acciones',
                    searchable: false,
                    className: "text-center",
                    render: function (data, type, row) {
                        var btnEdit = ""

                        @if($privileges['edit'] == true)
                            btnEdit += `<a  href="javascript:mod.Edit(${data.id});" class="btn btn-default txt-color-teal" data-toggle="tooltip"
                                                data-placement="top" title="Modificar cuenta fideicomiso de cliente" style="margin-right: 15px;">
                                            <i class="fa fa-pencil"></i>
                                        </a>`
                        @endif

                        btnEdit += `<a href="javascript:mod.auditoria(${data.id});" class="btn btn-default txt-color-teal"
                                        data-toggle="tooltip" data-placement="top" title="Ver auditoria de cuenta de fideicomiso">
                                        <i class="fa fa-search"></i>
                                    </a>`

                        return `<div class="btn-group">${btnEdit}</div>`
                    }
                }
            ],
            initComplete: function () {
                pageSetUp();
            },
            sDom: "<'dt-toolbar'<'col-md-4 text-left'f><'col-md-4 centrar-columna'l><'col-md-4 text-right'B>r>" +
                "t" +
                "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",
            buttons: [
                {extend: 'excel', className: 'btn btn-default', text: '<i class="fa fa-file-excel-o"></i> Ms-Excel'},
            ],
            language: {
                "sProcessing": " <img src='{!! asset('img/ajax-loader.gif') !!}' alt='...'/>    Procesando...",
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
                {"className": "text-center", "targets": "_all"},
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
        mod.table.rows({selected: true})
        mod.table.on('draw', function () {
            $('.xeditable').editable({
                mode: 'inline', //popup
                ajaxOptions: {
                    type: 'post',
                    dataType: 'json'
                }
            });
        })

    };

    pagefunction();
</script>
