<style>
    .star {
        color: #FB404B;
    }
</style>

<div class="modal-header">
    <h3 class="modal-title">{{ $title }}</h3>
</div>

<div class="navbar" style="margin-bottom:0px ">
    <div class="container-fluid">
        <button class="btn btn-default navbar-btn" onclick="mod.oper('upload_document')" >
            <i class="fa fa-upload"></i> Subir Documento
        </button>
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
                        <h2>Documentos</h2>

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

                            <table id="document_table" class="table table-striped table-bordered table-hover"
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

    var pagefunction = function () {

        mod.documents = $('#document_table').DataTable({
            // processing: true,
            // serverSide: true,
            responsive: true,
            // fixedHeader: true,
            orderCellsTop: true,
            select: true,
            ajax: '{!! route('Prime_trustContactos.check_documento.records') !!}/{!! $id !!}',
            order: [0, 'desc'],
            columns: [
                @if($prime->contact_type == 'company')
                {
                    data: 'contact.name',
                    title: 'Fecha de creacion',
                    visible: true,
                },
                @endif
                {
                    data: 'file_type',
                    title: 'Tipo de documento',
                    visible: true,
                    render:function(data){
                        switch (data) {
                            case 'drivers_license':
                                return 'Licencia de Conducción'
                            case 'government_id':
                                return 'Identificación (ID)'
                            case 'passport':
                                return 'Pasaporte'
                            case 'residence_permit':
                                return 'Permiso de Residencia'
                            case 'utility_bill':
                                return 'Factura de Servicio'
                            case 'other':
                                return 'Otros'
                            default:
                                return ' '
                        }
                    }
                },
                {
                    data: 'file_check',
                    title: 'Tipo de Archivo',
                    searchable: true,
                    visible: true,
                    render: function (data){
                        switch(data){
                            case'pending':
                                return '<span  class="" style="color: #d7cb00;"><strong>PENDIENTE POR VERIFICAR</strong></span>'
                                break;
                            case 'verified':
                                return '<span class="" style="color: #00d704;"><strong>DOCUMENTO VERIFICADO</strong></span>'
                                break
                            case 'failed':
                                return '<span class="" style="color: #f60606;"><strong>DOCUMENTO RECHAZADO</strong></span>'
                                break
                            default:
                                return '<span  class="text-warning" style="color: #d7cb00;"><strog>PENDIENTE POR VERIFICAR</strog></span>'
                                break
                        }
                    }
                },
                {
                    data: 'created_at',
                    title: 'Fecha de creacion',
                    visible: true,
                }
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
            "columnDefs": [
                {
                    {{--"render": function (data, type, row, meta) {--}}
                    {{--    var titulo = $(mod.table.column(meta.col).header()).text();--}}
                    {{--    return '<a class="xeditable" data-name="' + titulo + '" data-title="' + titulo + '" href="{!! route('transferencias.qedit') !!}" data-url="{!! route('transferencias.qedit') !!}" data-name="' + data + '" data-type="text"  data-pk="' + row.id + '">' + data + '</a>';--}}
                    {{--},--}}
                    {{--"targets": "_all"--}}
                },

                {
                    "className": "text-center", "targets": "_all"
                }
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

    }

    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);

</script>
