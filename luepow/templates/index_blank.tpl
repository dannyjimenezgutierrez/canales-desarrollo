<div class="card data-tables">

    <div class="card-header ">

        <div class="row">
            <div class="col-md-6">
                <h4 class="card-title">{{title}}</h4>
                <p class="card-category">{{description}}</p>
            </div>
            <div class="col-md-6">
                <div class="pull-right">

                    <button class="btn btn-outline btn-sm" onclick="mod.Add();">
                        <i class="fa fa-plus-circle"></i> Agregar
                    </button>

                    <button class="btn btn-outline btn-sm" onclick="mod.Edit();">
                        <i class="fa fa-edit"></i> Modificar
                    </button>

                    <button class="btn btn-outline btn-sm" onclick="mod.Delete();">
                        <i class="fa fa-ban"></i> Borrar
                    </button>

                </div>

            </div>
        </div>

    </div>

    <div class="card-body dataTable dtr-inline table-full-width">
        <div class="fresh-datatables">
            <table id="datatable" class="table table-striped table-no-bordered table-hover " cellspacing="0" width="100%"
                   style="width:100%">
                <thead>
                </thead>
                <tbody>
                </tbody>
            </table>
        </div>
    </div>

</div>


<!-- Classic Modal -->
<div class="modal fade" id="remoteModal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel"
     aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">

        </div>
    </div>
</div>
<!--  End Modal -->


<script>


    pageSetup();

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
                }, function (result) {
                    if (result) {
                        $.ajax({
                            url: "{!! route('{{name}}.destroy',[''])!!}/" + data[0].id,
                            method: 'DELETE',
                            success:function(){
                                mod.table.ajax.reload();
                            }
                        });
                    }
                });

            } else {
                swal('','Debe seleccionar una registro de la tabla','warning')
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
