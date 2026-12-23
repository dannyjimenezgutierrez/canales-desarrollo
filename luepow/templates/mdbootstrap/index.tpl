<div class="card data-tables">
    <div class="card-header">
        <h3 class="card-title">
            {{title}}
        </h3>
        <p class="card-category">{{description}}</p>
        <div class="btn-group pull-right">
            <button class="btn btn-primary btn-sm" onclick="mod.Add();">
                <i class="fa fa-plus-circle"></i> Agregar
            </button>

            <button class="btn btn-primary btn-sm pull-right" onclick="mod.Edit();">
                <i class="fa fa-pencil"></i> Modificar
            </button>

            <button class="btn btn-primary btn-sm pull-right" onclick="mod.Delete();">
                <i class="fa fa-trash-o"></i> Borrar
            </button>
        </div>

    </div>

    <div class="card-body">
        <table id="datatable" class="table table-no-bordered table-hover" cellspacing="0"
               width="100%" style="width:100%">
            <thead>
            </thead>
            <tbody>
            </tbody>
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
                loadURL("{!! route('{{name}}.show',[''])!!}/" + data[0].id, this.modal_content);
            } else {
                alert('Debe seleccionar una fila de la tabla');
            }
        };

        mod.Delete = function () {
            var data = mod.table.rows({selected: true}).data();
            if (data.length > 0) {
                if (confirm("Desea eliminar el registro seleccionado")) {
                    $.ajax({
                        url: "{!! route('{{name}}.destroy',[''])!!}/" + data[0].id,
                        method: 'DELETE'
                    });
                }
            } else {
                alert('Debe seleccionar una fila de la tabla');
            }
        };

        mod.trx = function (url) {
            this.modal.modal("show");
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
