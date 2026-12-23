<div class="card">

    <div class="card-header ">
        <h4 class="card-title">{!! $title !!}</h4>
        <p class="card-category">{!! (isset($description)?$description:"") !!}</p>
        <div class="btn-group">

            <button class="btn btn-primary btn-link btn-sm" onclick="mod.Add();">
                <i class="fa fa-plus-circle"></i> Agregar
            </button>
            <button class="btn btn-primary btn-link btn-sm" onclick="mod.Edit();">
                <i class="fa fa-edit"></i> Modificar
            </button>
            <button class="btn btn-primary btn-link btn-sm" onclick="mod.Pdf();">
                <i class="fa fa-file-pdf-o"></i> Ver registro
            </button>
            <button class="btn btn-primary btn-link btn-sm" onclick="mod.PdfAll();">
                <i class="fa fa-file-pdf-o"></i> Ver Todos los registros
            </button>
            <button class="btn btn-primary btn-link btn-sm" onclick="mod.Xls();">
                <i class="fa fa-file"></i> Exportar a Xls
            </button>
            <button class="btn btn-primary btn-link btn-sm" onclick="mod.Delete();">
                <i class="fa fa-ban"></i> Borrar
            </button>
        </div>


    </div>


    <div class="card-body">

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

    /**
     * Creacion del objetp modal, con todos sus atributos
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

        mod.Add = function () {
            this.modal.modal("show");
            loadURL("{!! route('{{name}}.create')!!}", this.modal_content);
        };

        mod.Edit = function () {
            var data = mod.table.rows({selected: true}).data();
            if (data.length > 0) {
                this.modal.modal("show");
                loadURL("{{name}}/" + data[0].id + "/edit", this.modal_content);
            } else {
                swal('','Debe seleccionar una registro de la tabla','warning')
            }
        };

        mod.Pdf = function () {
            var data = mod.table.rows({selected: true}).data();
            if (data.length > 0) {
                window.open("{{name}}/pdf/" + data[0].id, '', '');
            } else {
                swal({
                    type: 'warning',
                    text: 'Debe seleccionar una fila de la tabla'
                });
            }
        };

        mod.PdfAll = function () {
            window.open("{{name}}/pdfall", '', '');
        };

        mod.Xls = function () {
            window.open("{{name}}/xls", '', '');
        };

        mod.Delete = function () {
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
                }).then(function(result){
                    if (result) {
                        $.ajax({
                            url: "{!! route('{{name}}.destroy',['']) !!}/" + data[0].id,
                            method: 'DELETE',
                            success: function () {
                                mod.table.ajax.reload();
                            }
                        });
                    }
                }, function(cancel){

                });

            } else {
                swal('', 'Debe seleccionar una registro de la tabla', 'warning')
            }
        };

        mod.table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            select: true,
            ajax: '{!! route('{{name}}.records') !!}',
            "order": [[0, 'desc']],
            columns: [
                //'imagen1, uuid, sku, nombre, meta, desde, hasta, status'
                {{columns}}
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
