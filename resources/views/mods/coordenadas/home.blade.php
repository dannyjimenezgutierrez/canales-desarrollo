<div class="margin-bottom-5">

    <button class="btn btn-default" onclick="mod.Add()">
        <i class="fa fa-plus-square" aria-hidden="true"></i>
        Agregar nueva corrdenada
    </button>
</div>

<!-- row -->
<div class="row">

    <!-- NEW WIDGET START -->
    <article class="col-xs-12 col-sm-et will need unique ID)-->
        <div class=" jarviswidge12 col-md-12 col-lg-12
    ">

    <header>
        <span class="widget-icon"> <i class="fa fa-table"></i> </span>
        <h2>{!! $description !!}</h2>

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

            mod.goto = function (url) {
                $("nav a[href='" + url + "']").trigger('click');
            };

            mod.Add = function (id) {
                mod.modal.modal("show");
                loadURL("{!! route('coordenadas.create') !!}", mod.modal_content);
            };

            mod.detalle = function (id) {
                mod.modal.modal("show");
                loadURL("coordenadas/" + id + "/edit", mod.modal_content);
            };


            mod.table = $('#datatable').DataTable({
                processing: true,
                serverSide: true,
                responsive: true,
                select: true,
                ajax: '{!! route('coordenadas.records') !!}',
                order: [[0, 'asc']],
                columns: [

                    {data: 'coord_cod', name: 'coord_cod', title: 'Código', hidden: true},
                    {data: 'coord_moneda', name: 'coord_moneda', title: 'Moneda'},
                    {data: 'coord_benef_nomb', name: 'coord_benef_nomb', title: 'Nombre de Beneficiario'},
                    {data: 'coord_benef_cuenta', name: 'coord_benef_cuenta', title: 'Cuenta Beneficiario'},
                    {data: 'coord_benef_iban', name: 'coord_benef_iban', title: 'IBAN'},
                    {data: 'coord_benef_aba', name: 'coord_benef_aba', title: 'ABA'},
                    {data: 'coord_benef_swift', name: 'coord_benef_swift', title: 'SWIFT'},
                    {data: 'coord_bco1_nomb', name: 'coord_bco1_nomb', title: 'Banco 1'},
                    {data: 'coord_bco2_nomb', name: 'coord_bco2_nomb', title: 'Banco 2'},
                    {
                        data: 'coord_status', name: 'coord_status', title: 'Status', render: function (data) {
                            return (data == 1) ? '<i class="fa fa-2x txt-color-green fa-check-circle" aria-hidden="true"></i>' : '<i class="fa fa-2x txt-color-redx fa-ban" aria-hidden="true"></i>';
                        }
                    },
                    {
                        data: 'cmu_coord_jurisdictions',
                        name: 'cmu_coord_jurisdictions',
                        title: 'Juridicción',
                        render: function (data) {
                            return (data == true) ? '<i class="fa fa-2x txt-color-green fa-check-circle" aria-hidden="true"></i>' : '<i class="fa fa-2x txt-color-redx fa-ban" aria-hidden="true"></i>';
                        }
                    },
                    {
                        data: null,
                        title: 'Acciones',
                        searchable: false,
                        visible: true,
                        className: "text-center",
                        render: function (data, type, row) {
                            var btn1 = "";

                            btn1 = '<a  href="javascript:mod.detalle(' + row.coord_cod + ');" class="btn btn-info">\n' +
                                '                <i class="fa fa-search-plus"></i> Detalles ' +
                                '            </a>';


                            return "<div class='btn-group'>" + btn1 + "</div>";
                        }
                    }
                ],
                "sDom": "<'dt-toolbar'<'col-xs-12 col-sm-6'f><'col-sm-6 col-xs-6 text-right'B>r>" +
                    "t" +
                    "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",
                "buttons": [
                    {extend: 'copy', className: 'btn btn-default', text: '<i class="fa fa-copy"></i> Copiar'},
                    {extend: 'csv', className: 'btn btn-default', text: '<i class="fa fa-file"></i> Archivo CSV'},
                    {extend: 'excel', className: 'btn btn-default', text: '<i class="fa fa-file-excel-o"></i> Ms-Excel'},
                    {extend: 'pdf', className: 'btn btn-default', text: '<i class="fa fa-file-pdf-o"></i> Archivo PDF'},
                    {extend: 'print', className: 'btn btn-default', text: '<i class="fa fa-print"></i> Imprimir'},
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

                    {"className": "text-center", "targets": "_all"},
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
