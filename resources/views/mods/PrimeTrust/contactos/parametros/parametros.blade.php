<div class="modal-header">
    <h3 class="modal-title">{{ $title }}</h3>
</div>

<div class="navbar" style="margin-bottom:0px; margin-left: 19px ">
    <div class="row">
        <div class="container-fluid col-md-2">
            <button class="btn btn-default navbar-btn" onclick="mod.crearParametro()" >
                <i class="fa fa-upload"></i> Crear Parametros
            </button>
        </div>
        <div class="container-fluid col-md-2">
            <button class="btn btn-default navbar-btn" onclick="mod.operParam('editParam')" >
                <i class="fa fa-upload"></i> Editar Parametros
            </button>
        </div>
    </div>
</div>
<div class="modal-body">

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

                    <header>
                        <span class="widget-icon"> <i class="fa fa-table"></i> </span>
                        <h2>Comisiones</h2>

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

                            <table id="parametros" class="table table-striped table-bordered table-hover"
                                   width="100%">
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

</div>
<div class="modal-footer">
    <button type="button" class="btn btn-danger cerrar" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
</div>
<script>
    pageSetUp();

    $('#cmdSave').on('click', function (e) {
        e.preventDefault()
        $("#contacto").submit()
    })

    mod.crearParametro = function (){
        loadURL("{!! route('Prime_trust.parameters.create') !!}", this.modal_content);
    }

    var pagefunction = function () {

        mod.operParam = function (action) {

            var data = mod.parametros.rows({selected: true}).data();

            if (data.length == 1) {
                switch (action) {
                    case 'editParam':
                        this.modal.modal({backdrop: 'static', keyboard: false});
                        this.modal.modal("show");
                        loadURL("{!! route('Prime_trust.parameters.edit') !!}/"+data[0].id, this.modal_content);
                        break;
                }
            }
        }

        mod.parametros = $('#parametros').DataTable({
            // processing: true,
            // serverSide: true,
            responsive: true,
            // fixedHeader: true,
            orderCellsTop: true,
            select: true,
            ajax: '{!! route('Prime_trust.parameters.records') !!}',
            order: [0, 'desc'],
            columns: [
                {
                    data: 'id',
                    title: 'Referencia',
                },
                {
                    data: 'nombre',
                    title: 'Nombre',
                },
                {
                    data: 'valor',
                    title: 'Valor',
                },
                {
                    data: 'tipo',
                    title: 'Tipo',
                },
                {
                    data: 'created_at',
                    title: 'Fecha de creacion',
                },
            ],
            "sDom": "<'dt-toolbar'<'col-md-6 text-left'l><'col-md-6 text-right'B>r>" +
                "t" +
                "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",

            buttons: [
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

    }

    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);

</script>
