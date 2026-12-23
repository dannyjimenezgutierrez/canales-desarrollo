<style>
    .star {
        color: #FB404B;
    }
</style>
<div class="modal-header">
    <h3 class="modal-title">{{ $title }} {!!  $contacto->name !!}</h3>
</div>

<div class="modal-body">
    <div class="navbar">
        <div class="container-fluid">

            @if($contacto->status == 2)
                <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.relatedOper('create_related');"
                        data-toggle="tooltip"
                        data-placement="top" title="Crear Persona Natural">
                    <i class="fa fa-user"></i> Crear Beneficiario
                </button>

                <button class="btn btn-danger navbar-btn" formtarget="_blank" onclick="mod.borrar('delete_related');"
                        data-toggle="tooltip"
                        data-placement="top" title="Borrar persona">
                    <i class="fa fa-user"></i> Borrar Beneficiario
                </button>
            @endif

            <button class="btn btn-default navbar-btn" formtarget="_blank" onclick="mod.relatedOper('edit_related');"
                    data-toggle="tooltip"
                    data-placement="top" title="Editar Persona Natural">
                <i class="fa fa-pencil"></i> Editar Contacto Relacionado
            </button>
        </div>
    </div>
    <section id="widget-grid" class="">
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
                        <h2>Contactos Relacionados</h2>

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
                            <table id="related-contact-datatable" class="table table-striped table-bordered table-hover"
                                   width="100%">
                            </table>
                        </div>
                    </div>
                </div>
            </article>
        </div>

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

    var pagefunction = function () {
        mod.relatedOper = function (action) {
            var data = mod.related.rows({selected: true}).data();

            if(data.length == 1){
                switch (action){
                    case 'edit_related':
                        if (data && data.length > 0 ) {
                            loadURL("{!! route('Prime_trust.editRelated.view') !!}/" +data[0].id, mod.modal_content);
                        }
                        break;


                    default:
                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> Esta accion no admite seleccionar registro<i></i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });
                        break;
                }
            }else{
                switch (action){
                    case 'create_related':
                        // if (data && data.length > 0 && data[0].contact_type != 'company') {
                        //     $.smallBox({
                        //         title: "Error",
                        //         content: "<i class='fa fa-clock-o'></i> <i>Esta opcion solo permite clientes de tipo Empresa</i>",
                        //         color: "#C46A69",
                        //         iconSmall: "fa fa-times fa-2x fadeInRight animated",
                        //         timeout: 4000
                        //     });
                        //     break;
                        // }
                        loadURL("{!! route('Prime_trust.createRelated.view') !!}/" + (data.length > 0 ? data[0].id: "{!! $mainContact !!}"), mod.modal_content);
                        break;
                    default:
                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> Debe seleccionar un registro<i></i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });

                        break;
                }
            }


        }

        mod.borrar= function(){
            var data = mod.related.rows({selected: true}).data();

            if(data.length == 1 ){

                if(data[0].label == 'Authorized Signature'){
                    $.smallBox({
                        title: "Error",
                        content: "<i class='fa fa-clock-o'></i> El firmante autorizado no se puede eliminar, solo modificar. <i></i>",
                        color: "#C46A69",
                        iconSmall: "fa fa-times fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                }else{
                    loadURL("{!! route('Prime_trust.deleteRelated.view') !!}/" +data[0].id, mod.modal_content);

                }



            }else{
                $.smallBox({
                    title: "Error",
                    content: "<i class='fa fa-clock-o'></i> Este boton solo permite un registro<i></i>",
                    color: "#C46A69",
                    iconSmall: "fa fa-times fa-2x fadeInRight animated",
                    timeout: 4000
                });
            }
        }

        mod.enviar= function(data){

            $.post('{!! route('Prime_trust.reenviar') !!}', {id:data}, function (response) {

                if(response.ok){
                    $.smallBox({
                        title: "Exito",
                        content: "<i class='fa fa-clock-o'></i> Usuario Mandado Correctamente<i></i>",
                        color: "#157e0e",
                        iconSmall: "fa fa-times fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                    mod.table.ajax.reload();
                    $(".cerrar").trigger("click");

                }else{
                    $.smallBox({
                        title: "Error",
                        content: "<i class='fa fa-clock-o'></i> " + response.message + "...<i></i>",
                        color: "#C46A69",
                        iconSmall: "fa fa-times fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                    $('.modal-footer').attr('hidden', false)
                }

            });

        }

        mod.related = $('#related-contact-datatable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            orderCellsTop: true,
            select: true,
            ajax: '{{$recordsRoute}}',
            columns: [
                {
                    data: 'id',
                    title: 'Ref.',
                    searchable: true,
                    visible: false
                },
                {
                    data: 'name',
                    title: 'Nombre',
                    searchable: true,
                    visible: true,
                },
                {
                    data: 'alias',
                    title: 'Contacto relacionado.',
                    searchable: true,
                    visible: true
                },
                {
                    data: 'email',
                    title: 'Email',
                    searchable: true,
                    visible: true
                },
                {
                    data: 'contact_type',
                    title: 'Tipo de Contacto',
                    searchable: true,
                    visible: true,
                    render:function (data){
                        return data == 'company' ? 'Empresa':'Contacto Natural'
                    }
                },
                {
                    data: 'label',
                    title: 'Descripción.',
                    searchable: true,
                    visible: true
                },
                {
                    data: 'percentage',
                    title: 'Porcentaje de Propiedad',
                    searchable: true,
                    visible: true,
                    render:function (data){
                        return (data ?? '0') +'%'
                    }
                },
                {
                    data: null,
                    title: 'Acciones',
                    searchable: true,
                    visible: true,
                    render:function (data, row){

                        if(data.status === '3' && data.subCompany_id === null ){
                            return '<button type="button" onclick="mod.enviar('+ data.id+')"  class="btn btn-primary btn-sm"> <i class="fa fa-reply"></i> Enviar de Nuevo</button>';
                        }

                        if(data.status === '3' ){
                            return '<span class="text-danger">El contacto no se mando Correctamente</span>';
                        }

                        if(data.status === '2'){
                            return '<span class="text-warning">El contacto no se ha mandado a prime trust</span>';
                        }else{
                            return '<span class="text-success">El contacto se mando correctamente</span>';

                        }

                    }
                },

            ],
            "sDom": "<'dt-toolbar'<'col-md-6 text-left'l><'col-md-6 text-right'B>r>" +
                "t" +
                "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",

            buttons: [
                // {extend: 'copy', className: 'btn btn-default', text: '<i class="fa fa-copy"></i> Copiar'},
                // // {extend: 'csv', className: 'btn btn-default', text: '<i class="fa fa-file"></i> Archivo CSV'},
                {
                    extend: 'excel', className: 'btn btn-default', text: '<i class="fa fa-file-excel-o"></i> Ms-Excel',
                    //     exportOptions: {
                    //         columns: [0, 1, 2, 3, 4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19, 20, 21, 21, 22, 23, 24, 25]
                }
                // },
                // {extend: 'pdf', className: 'btn btn-default', text: '<i class="fa fa-file-pdf-o"></i> Archivo PDF'},
                // {extend: 'print', className: 'btn btn-default', text: '<i class="fa fa-print"></i> Imprimir'},
                // {extend: 'colvis', className: 'btn btn-default', text: '<i class="fa fa-list"></i> Ver'},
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
                        mod.related.search(this.value).draw();
                    }
                });


            }

        });


    }

    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);

</script>
