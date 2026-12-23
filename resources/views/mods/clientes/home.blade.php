<!-- row -->
<div class="row">

    <!-- NEW WIDGET START -->
    <article class="col-xs-12 col-sm-12 col-md-12 col-lg-12">

        <!-- Widget ID (each widget will need unique ID)-->
        <div class="jarviswidget jarviswidget-color-blue" id="wid-id-0"
             data-widget-editbutton="false"
             data-widget-colorbutton="false"
             data-widget-togglebutton="false"
             data-widget-deletebutton="false">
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
                <h2>Listado de lientes del core</h2>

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

                    <div class="widget-body-toolbar">

                        <div class="btn-group">

                        </div>

                    </div>
                    <table id="datatable" class="table table-condensed table-bordered" width="100%">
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

<script>

    pageSetUp();

    /**
     * Creacion del objeto mod, con todos sus atributos
     *
     * @type
     */
        // pagefunction
    var pagefunction = function () {

            mod.porfolio = function (id) {
                loadURL('{!! route('clientes.view.detail', []) !!}/' + id, mod.frmPpal);
            };

            mod.comentarios = function (cpersona) {
                this.modal.modal("show");
                loadURL('{!! route('clientes.view.comments', []) !!}/' + cpersona, this.modal_content);
            };


            mod.table = $('#datatable').DataTable({
                processing: true,
                serverSide: true,
                responsive: true,
                select: true,
                ajax: '{!! route('clientes.records') !!}',
                order: [[3, 'asc']],
                columns: [
                    {name: 'tpersona.cpersona', data: 'cpersona', title: 'Codigo de cliente'},
                    {name: 'tpersona.ctipopersona', data: 'ctipopersona', title: 'Tipo de cliente'},
                    {
                        name: 'tpersona.fdesde',
                        data: 'fdesde',
                        title: 'fecha de inicio',
                        render: $.fn.dataTable.render.moment('Do MMM YYYY')
                    },
                    {name: 'tpersona.nombrelegal', data: 'nombrelegal', title: 'Nombre Legal', className: 'text-left'},
                    {name: 'tpersona.identificacion', data: 'identificacion', title: 'Identificación'},
                    {name: 'tpersona.ctipoidentificacion', data: 'ctipoidentificacion', title: 'Tipo de identificación'},
                    {name: 'tpersonadirecciones.direccion', data: 'direccion', title: 'Correo'},
                    {name: 'tpersona.cpais', data: 'cpais', title: 'Pais'},
                    {name: 'tpersona.cidioma', data: 'cidioma', title: 'Idioma'},
                    {
                        data: 'exoneradoimpuesto', title: 'Exonerado de impuestos',
                        render: function (data, type, row) {
                            if (data == 1) {
                                return '<i class="fa fa-check-circle-o fa-2x txt-color-green" aria-hidden="true"></i>';
                            } else {
                                return '<i class="fa fa-circle-o fa-2x txt-color-red" aria-hidden="true"></i>';
                            }
                        }
                    },
                    {
                        data: null,
                        title: 'Acciones',
                        searchable: false,
                        className: "text-center",
                        render: function (data, type, row) {
                            var btn1 = "";

                            btn1 = '<a  href="javascript:mod.comentarios(' + row.cpersona + ');" class="btn btn-info">\n' +
                                '                <i class="fa fa-sticky-note"></i>Comentrarios ' +
                                '            </a>';


                            return "<div class='btn-group'>" + btn1 + "</div>";
                            return null;
                        }
                    }
                ],
                "sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-6 text-right'B>r>" +
                    "t" +
                    "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",
                "buttons": [
                    {extend: 'copy', className: 'btn btn-default', text: '<i class="fa fa-copy"></i>'},
                    {extend: 'csv', className: 'btn btn-default', text: '<i class="fa fa-file"></i>'},
                    {extend: 'excel', className: 'btn btn-default', text: '<i class="fa fa-file-excel-o"></i>'},
                    {extend: 'pdf', className: 'btn btn-default', text: '<i class="fa fa-file-pdf-o"></i>'},
                    {extend: 'print', className: 'btn btn-default', text: '<i class="fa fa-print"></i>'},
                ],
                "language": {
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
                "autoWidth": true,
                "columnDefs": [
                    {{--{--}}
                    {{--"render": function (data, type, row, meta) {--}}
                    {{--var titulo = $(mod.table.column(meta.col).header()).text();--}}
                    {{--return '<a class="xeditable" data-name="' + titulo + '" data-title="' + titulo + '" href="{!! route('Sysapps.qedit') !!}" data-url="{!! route('Sysapps.qedit') !!}" data-name="' + data + '" data-type="text"  data-pk="' + row.id + '">' + data + '</a>';--}}
                    {{--},--}}
                    {{--"targets": [2, 3, 4]--}}
                    {{--},--}}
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
                     */
                    // {"className": "text-center", "targets": "_all"},
                ],
                "initComplete": function (settings, json) {
                    $('#datatable_filter input').unbind();
                    $('#datatable_filter input').bind('keyup', function (e) {
                        if (e.keyCode == 13) {
                            mod.table.search(this.value).draw();
                        }
                    });
                }
            });
            mod.table.rows({selected: true});
            mod.table.on('draw', function () {
                $('.xeditable').editable({
                    mode: 'inline', //popup
                    ajaxOptions: {
                        type: 'post',
                        dataType: 'json'
                    }
                });

            });
        };


    pagefunction();


</script>
