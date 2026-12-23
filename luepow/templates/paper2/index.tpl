<div class="card">

    <div class="card-header ">
        <h4 class="card-title">{!! $title !!}</h4>
        {{--<p class="card-category">{!! (isset($description)?$description:"") !!}</p>--}}

    </div>


    <div class="card-body">
        <div class="toolbar">

            @if($privileges['add'] == true)
            <button class="btn btn-primary btn-link btn-sm" onclick="mod.Add();" data-toggle="tooltip"
                    data-placement="top" title="Agregar un registro">
                <i class="fa fa-plus-circle"></i> Agregar
            </button>
            @endif
            @if($privileges['edit'] == true)
            {{--<button class="btn btn-primary btn-link btn-sm" onclick="mod.Edit();" data-toggle="tooltip"--}}
            {{--data-placement="top" title="Modificar un registro">--}}
            {{--<i class="fa fa-edit"></i> Modificar--}}
            {{--</button>--}}
            @endif
            @if($privileges['delete'] == true)
            {{--<button class="btn btn-primary btn-link btn-sm" onclick="mod.Delete();" data-toggle="tooltip"--}}
            {{--data-placement="top" title="Borrar registro">--}}
            {{--<i class="fa fa-ban"></i> Borrar--}}
            {{--</button>--}}
            @endif
            @if($privileges['pdf'] == true)
            {{--<button class="btn btn-primary btn-link btn-sm" onclick="mod.Pdf();" data-toggle="tooltip"--}}
            {{--data-placement="top" title="Ver el registro seleccionado">--}}
            {{--<i class="fa fa-file-pdf-o"></i> Ver--}}
            {{--</button>--}}
            @endif
            @if($privileges['pdfall'] == true)
            <button class="btn btn-primary btn-link btn-sm" onclick="mod.PdfAll();" data-toggle="tooltip"
                    data-placement="top" title="Ver Todos los registros">
                <i class="fa fa-file-pdf-o"></i> Ver Todos
            </button>
            @endif
            @if($privileges['xls'] == true)
            <button class="btn btn-primary btn-link btn-sm" onclick="mod.Xls();" data-toggle="tooltip"
                    data-placement="top" title=" Exportar registros a Xls">
                <i class="fa fa-file"></i> Excel
            </button>
            @endif

        </div>
        <table id="datatable" class="table table-striped table-bordered" cellspacing="0" width="100%">
            <thead></thead>
            <tbody></tbody>
        </table>


    </div>

</div>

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
        table: {}
    };

    // pagefunction
    var pagefunction = function () {

    @if($privileges['add'] == true)
        /**
         * Funcion para ver en el Formulario de creacion de un registro para la tabla
         */
        mod.Add = function (e) {
            this.modal.modal("show");
            loadURL("{!! route('{{model}}.create')!!}", this.modal_content);
        };
    @endif

    @if($privileges['edit'] == true)
        /**
         * Funcion para ver en el Formulario de edicion del registro de la tabla dado un ID
         * @param id
         */
        mod.Edit = function (id) {
            if (id != null) {
                this.modal.modal("show");
                loadURL("{{model}}/" + id + "/edit", this.modal_content);
            } else {

                var data = mod.table.rows({selected: true}).data();
                if (data.length > 0) {
                    this.modal.modal("show");
                    loadURL("{{model}}/" + data[0].id + "/edit", this.modal_content);
                } else {
                    swal('', 'Debe seleccionar una registro de la tabla', 'warning')
                }
            }
        };
    @endif

    @if($privileges['pdf'] == true)
        /**
         * Funcion para ver en formato PDF un registro de la tabla dado su ID
         * @param id
         */
        mod.Pdf = function (id) {
            if (id != null) {
                window.open("{{model}}/pdf/" + id, '', '');
            } else {

                var data = mod.table.rows({selected: true}).data();
                if (data.length > 0) {
                    window.open("{{model}}/pdf/" + data[0].id, '', '');
                } else {
                    swal({
                        type: 'warning',
                        text: 'Debe seleccionar una fila de la tabla'
                    });
                }
            }
        };
    @endif

    @if($privileges['pdfall'] == true)
        /**
         * Funcion para crear un informe en PDF de todos los elementos de la tabla
         */
        mod.PdfAll = function () {
            window.open("{{model}}/pdfall", '', '');
        };
    @endif

    @if($privileges['xls'] == true)
        /**
         * Funcion para crear un informe en excel de todos los elementos de la tabla
         */
        mod.Xls = function () {
            window.open("{{model}}/xls", '', '');
        };
    @endif

    @if($privileges['delete'] == true)
        /**
         * Funcion para eliminar un registro de la tabla
         * @param id
         */
        mod.Delete = function (id) {
            if (id != null) {
                swal({
                    text: "¿Desea eliminar el registro seleccionado?",
                    type: 'warning',
                    showCancelButton: true,
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    allowEnterKey: false,
                    confirmButtonText: 'Si',
                    cancelButtonText: 'No'
                }).then(function (result) {
                    if (result) {
                        $.ajax({
                            url: "{!! route('{{model}}.destroy',['']) !!}/" + id,
                            method: 'DELETE',
                            success: function () {
                                mod.table.ajax.reload();
                            }
                        });
                    }
                }, function (cancel) {

                });
            } else {
                var data = mod.table.rows({selected: true}).data();
                if (data.length > 0) {

                    swal({
                        text: "¿Desea eliminar el registro seleccionado?",
                        type: 'warning',
                        showCancelButton: true,
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        allowEnterKey: false,
                        confirmButtonText: 'Si',
                        cancelButtonText: 'No'
                    }).then(function (result) {
                        if (result) {
                            $.ajax({
                                url: "{!! route('{{model}}.destroy',['']) !!}/" + data[0].id,
                                method: 'DELETE',
                                success: function () {
                                    mod.table.ajax.reload();
                                }
                            });
                        }
                    }, function (cancel) {

                    });

                } else {
                    swal('', 'Debe seleccionar una registro de la tabla', 'warning')
                }
            }

        };
    @endif

        /**
         * Constructor del Datatable
         * @type {*|jQuery}
         */
        mod.table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            // select: true,
            ajax: '{!! route('{{model}}.records') !!}',
            "order": [[0, 'desc']],
            columns: [


                {{columns}},
                {
                    data: null,
                    title:
                        'Acciones',
                    searchable: false,
                    className: "text-right",
                    render: function (data, type, row) {
                        var btnEdit = "";
                        var btnDelete = "";
                        var btnPrint = "";

                    @if($privileges['edit'] == true)
                        btnEdit = '<button class="btn btn-primary btn-link  btn-sm" onclick="mod.Edit(\'' + data.id + '\');" data-toggle="tooltip"\n' +
                            '                    data-placement="top" title="Modificar un registro">\n' +
                            '                <i class="fa fa-edit"></i>\n' +
                            '            </button>';
                    @endif

                    @if($privileges['delete'] == true)
                        btnDelete = '<button class="btn btn-danger btn-link btn-sm" onclick="mod.Delete(\'' + data.id + '\');" data-toggle="tooltip"\n' +
                            '                    data-placement="top" title="Borrar registro">\n' +
                            '                <i class="fa fa-ban"></i> \n' +
                            '            </button>\n';
                    @endif
                    @if($privileges['pdf'] == true)
                        btnPrint = '<button class="btn btn-info btn-link btn-sm" onclick="mod.Pdf(\'' + data.id + '\');" data-toggle="tooltip"\n' +
                            '                    data-placement="top" title="Ver el registro seleccionado">\n' +
                            '                <i class="fa fa-file-pdf-o"></i> \n' +
                            '            </button>\n';
                    @endif

                    return btnEdit + btnDelete + btnPrint;
                    }
                }
            ],
            "initComplete": function () {
                pageSetUp();
            },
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
            "columnDefs": [
                /*
                 {
                 "render": function (data, type, row) {
                 return '<img src="/img/data/' + data + '" at="' + data + '" width="30">';
                 },
                 "targets": [0]
                 },
                 {
                 "render": function (data, type, row) {
                 var icon = 'check';
                 var color = 'green-text';
                 if (data == "") {
                 icon = 'times';
                 color = 'red-text';
                 }
                 return '<i class="fa fa-' + icon + ' ' + color + '"></i>';
                 },
                 "targets": [7]
                 },
                {"className": "text-center", "targets": [0, 1, 2, 3]},
                 */
            ],
            "drawCallback": function (settings) {
            }
        });

        mod.table.rows({selected: true});

    };
    pagefunction();

</script>
