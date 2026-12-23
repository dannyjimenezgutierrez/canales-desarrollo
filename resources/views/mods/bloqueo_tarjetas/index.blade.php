<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-18">
        <h1 class="page-title txt-color-blueDark">
            <i class="fa fa-table fa-fw "></i>
            {!! ucfirst($title) !!} @if(isset($description))
                <span> > {!! $description !!}</span>
            @endif
        </h1>
    </div>

</div>

<div class="navbar">
    <div class="container-fluif">
        <button class="btn btn-default navbar-btn" onclick="mod.oper('cuenta')"
                data-toggle="tooltip"
                data-placement="top" title="Agregar Cuenta">
            <i class="fa fa-pencil"></i>Agregar Cuenta
        </button>
    </div>
</div>

<!-- widget grid -->
<section id="widget-grid" class="">

    <!-- row -->
    <div class="row">

        <!-- NEW WIDGET START -->
        <article class="col-xs-12 col-sm-12 col-md-12 col-lg-12">

            <!-- Widget ID (each widget will need unique ID)-->
            <div class="jarviswidget jarviswidget-color-blueDark" id="wid-id-0"
                 data-widget-colorbutton="false"
                 data-widget-editbutton="false"
                 data-widget-togglebutton="false"
                 data-widget-deletebutton="false"
                 data-widget-fullscreenbutton="false"
                 data-widget-custombutton="false"
                 data-widget-collapsed="false"
                 data-widget-sortable="false">
                <!-- widget options:
				usage: <div class="jarviswidget" id="wid-id-0" data-widget-editbutton="false">

				data-widget-colorbutton="false"
				data-widget-editbutton="false"
				data-widget-togglebutton="false"
				data-widget-deletebutton="false"
				data-widget-fullscreenbutton="false"
				data-widget-custombutton="false"
				data-widget-collapsed="true"
				data-widget-sortable="false"

				-->
                <header>
                    <span class="widget-icon"> <i class="fa fa-table"></i> </span>
                    <h2></h2>

                </header>

                <!-- widget div-->
                <div>

                    <!-- widget edit box -->
                    <div class="jarviswidget-editbox">
                        <!-- This area used as dropdown edit box -->

                    </div>
                    <!-- end widget edit box -->

                    <!-- widget content -->
                    <div class="widget-body no-padding">

                        <table id="datatable" class="table table-striped table-bordered table-hover" width="100%">
                            <thead></thead>
                            <tbody></tbody>
                        </table>

                    </div>
                    <!-- end widget content -->

                </div>
                <!-- end widget div -->

            </div>
            <!-- end widget -->

        </article>
        <!-- WIDGET END -->

    </div>

    <!-- end row -->

    <!-- end row -->

</section>
<!-- end widget grid -->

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


        /**
         * Funcion para ver en el Formulario de edicion del registro de la tabla dado un ID
         * @param id
         */
        mod.Edit = function (id) {
            if (id != null) {
                this.modal.modal("show");
                loadURL("{!! route('bloqueos.editar') !!}/"+id, this.modal_content);
            } else {

                var data = mod.table.rows({selected: true}).data();
                if (data.length > 0) {
                    this.modal.modal("show");
                    loadURL("{!! route('bloqueos.editar') !!}/"+data[0].id, this.modal_content);
                } else {
                    $.smallBox({
                        title: "Error",
                        content: "<i class='fa fa-clock-o'></i> <i>Debe seleccionar una registro de la tabla...</i>",
                        color: "#C46A69",
                        iconSmall: "fa fa-times fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                }
            }
        };

        /**
         * Funcion para ver en el historial de Modificacion de la solicitud de la tabla dado un ID
         * @param id
         */

        mod.historico = function (id) {
            if (id != null) {
                this.modal.modal("show");
                loadURL("soltdc/" + id + "/historico", this.modal_content);
            } else {

                var data = mod.table.rows({selected: true}).data();
                if (data.length > 0) {
                    this.modal.modal("show");
                    loadURL("soltdc/" + data[0].id + "/historico", this.modal_content);
                } else {
                    $.smallBox({
                        title: "Error",
                        content: "<i class='fa fa-clock-o'></i> <i>Debe seleccionar un registro de la tabla...</i>",
                        color: "#C46A69",
                        iconSmall: "fa fa-times fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                }
            }
        };

        /**
         * Funcion para crear un informe en excel de todos los elementos de la tabla
         */
        mod.oper = function (action) {
            // var data = mod.table.rows({selected: true}).data();
            var data = 0;
            if (data.length == 1) {

            } else {
                switch (action) {
                    case'cuenta':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('bloqueos.create') !!}", this.modal_content);
                        break;

                }
            }

        }

        mod.table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            select: true,

            ajax: '{!! route('bloqueos.records') !!}',
            "order": [[0, 'desc']],
            columns: [
                {data: 'created_at', title: 'Fecha', searchable: true, visible: true, type: "date"},
                {data: 'cuenta', title: 'cuenta', searchable: true, visible: true, type: "num"},
                {data: 'usuario_nombre', title: 'Cliente', searchable: true, visible: true},
                {data: 'bloqueo', title: 'Bloqueo', searchable: true, visible: true,
                    render: function (data) {
                        switch (data) {
                            case "0":
                                return "<span class='label label-success'>Desbloqueado</span>";
                            case "1":
                                return "<span class='label label-danger'>Bloqueado</span>";
                        }
                    }
                },
                {
                    data: null,
                    title: 'Acciones',
                    searchable: false,
                    className: "text-center",
                    render: function (data, type, row) {
                        var btnEdit = "";

                        btnEdit = '<a  href="javascript:mod.Edit(' + data.id + ');" class="btn btn-default txt-color-teal" data-toggle="tooltip"\n' +
                            '                    data-placement="top" title="Modificar un registro">\n' +
                            '                <i class="fa fa-pencil"></i>\n' +
                            '            </a>';

                        return '<div class="btn-group">' + btnEdit + '</div>';
                    }
                }
            ],
            "sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-6 text-right'B>r>" +
                "t" +
                "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",
            "buttons": [
                // {extend: 'copy', className: 'btn btn-default', text: '<i class="fa fa-copy"></i>'},
                {extend: 'csv', className: 'btn btn-default', text: '<i class="fa fa-file"></i>'},
                {extend: 'excel', className: 'btn btn-default', text: '<i class="fa fa-file-excel-o"></i>'},
                // {extend: 'pdf', className: 'btn btn-default', text: '<i class="fa fa-file-pdf-o"></i>'},
                // {extend: 'print', className: 'btn btn-default', text: '<i class="fa fa-print"></i>'},
            ],
            "language": {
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
            "autoWidth": true,
            "initComplete": function (settings, json) {
                $('#datatable_filter input').unbind();
                $('#datatable_filter input').bind('keyup', function (e) {
                    if (e.keyCode == 13) {
                        mod.table.search(this.value).draw();
                    }
                });
            }

        });

    };
    pagefunction();


</script>
