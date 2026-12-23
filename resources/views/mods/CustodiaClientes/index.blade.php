<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-18">
        <h1 class="page-title txt-color-blueDark">
            <i class="fa fa-table fa-fw "></i>
            {!! ucfirst($title) !!} @if(isset($description)) <span> > {!! $description !!}</span>@endif
        </h1>
    </div>
    {{--<div class="co.l-xs-12 col-sm-5 col-md-5 col-lg-8">--}}
    {{--<ul id="sparks" class="">--}}
    {{--<li class="sparks-info">--}}
    {{--<h5> My Income <span class="txt-color-blue">$47,171</span></h5>--}}
    {{--<div class="sparkline txt-color-blue hidden-mobile hidden-md hidden-sm">--}}
    {{--1300, 1877, 2500, 2577, 2000, 2100, 3000, 2700, 3631, 2471, 2700, 3631, 2471--}}
    {{--</div>--}}
    {{--</li>--}}
    {{--<li class="sparks-info">--}}
    {{--<h5> Site Traffic <span class="txt-color-purple"><i class="fa fa-arrow-circle-up" data-rel="bootstrap-tooltip" title="Increased"></i>&nbsp;45%</span></h5>--}}
    {{--<div class="sparkline txt-color-purple hidden-mobile hidden-md hidden-sm">--}}
    {{--110,150,300,130,400,240,220,310,220,300, 270, 210--}}
    {{--</div>--}}
    {{--</li>--}}
    {{--<li class="sparks-info">--}}
    {{--<h5> Site Orders <span class="txt-color-greenDark"><i class="fa fa-shopping-cart"></i>&nbsp;2447</span></h5>--}}
    {{--<div class="sparkline txt-color-greenDark hidden-mobile hidden-md hidden-sm">--}}
    {{--110,150,300,130,400,240,220,310,220,300, 270, 210--}}
    {{--</div>--}}
    {{--</li>--}}
    {{--</ul>--}}
    {{--</div>--}}
</div>


<!-- widget grid -->
<section id="widget-grid" class="frmPpal">


    <!-- row -->
    <div class="row">

        <!-- NEW WIDGET START -->
        <article class="col-xs-12 col-sm-12 col-md-12 col-lg-12">

            <!-- Widget ID (each widget will need unique ID)-->
            <div class="jarviswidget jarviswidget-color-blueDark" id="wid-id-0"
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

                        <!-- end widget grid -->
                        <table id="datatable" class="table table-condensed table-bordered" width="100%">
                            <thead>
                            <tr>
                                <th>CARTERA</th>
                                <th>CLIENTE</th>
                                <th>TITULO TIPO</th>
                                <th>TITULO ISIN</th>
                                <th>TITULO VENCE</th>
                                <th>TITULO</th>
                                <th>TITULO ULT. PRECIO</th>
                                <th>TITULO FECHA ULT. PRECIO</th>
                                <th>TITULO DIVISA</th>
                                <th>SALDO</th>
                            </tr>
                            </thead>
                            <tbody>

{{--                            @foreach($data  as $datum)--}}

{{--                                <tr>--}}
{{--                                    <td>{!! $datum['carteraInfo']->car_inumero ?? '' !!}</td>--}}
{{--                                    <td>{!! $datum['carteraInfo']->cliente->per_sncorto ?? '' !!}</td>--}}
{{--                                    @if(isset($datum['tituloInfo']->tipoGenerico))--}}
{{--                                    <td>{!! $datum['tituloInfo']->tipoGenerico->descripcion ?? '' !!}</td>--}}
{{--                                    @else--}}
{{--                                        <td>NO EXISTE</td>--}}
{{--                                    @endif--}}
{{--                                    <td>{!! $datum['tituloInfo']->val_isin ?? '' !!}</td>--}}
{{--                                    <td>{!! $datum['tituloInfo']->vrf_fvencimiento ?? '' !!}</td>--}}
{{--                                    <td>{!! $datum['tituloInfo']->val_sdescripcion ?? '' !!}</td>--}}
{{--                                    <td class="text-right">{!! number_format($datum['tituloInfo']->val_ult_precio ?? '', 2) !!}</td>--}}
{{--                                    <td>{!! $datum['tituloInfo']->val_ult_fecha ?? '' !!}</td>--}}
{{--                                    <td>{!! $datum['tituloInfo']->val_sdiv_emision ?? '' !!}</td>--}}
{{--                                    <td class="text-right">{!! number_format($datum['saldo'] ?? '', 2) !!}</td>--}}
{{--                                </tr>--}}
{{--                            @endforeach--}}
                            </tbody>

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

</section>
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
     * Creacion del objeto mod, con todos sus atributos
     *
     * @type
     */
    var mod = {
        modal: $("#remoteModal").modal({show: false}),
        modal_content: $("#remoteModal .modal-content"),
        frmPpal: $(".frmPpal")
    };
    // pagefunction
    var pagefunction = function () {

        mod.open = function (url) {
            mod.modal.modal('show');
            loadURL(url, mod.modal_content);
        }

        mod.table = $('#datatable').DataTable({
            processing: true,
            serverSide: true,
            responsive: true,
            orderCellsTop: true,
            fixedHeader: true,
            select: true,
            ajax: '{!! route('custodiaClientes.records') !!}',

            columns:[

                { data:'trv_icartera', title:'CARTERA' ,searchable:false, className:'text-center'},
                { data:'per_sncorto', title:'CLIENTE' ,searchable:false},
                { data:'tipo_generico', title:'TITULO TIPO', searchable:false},
                { data:'val_isin', title:'TITULO ISIN', searchable:false, className:'text-center'},
                { data:'vrf_fvencimiento',searchable:false, title:'TITULO VENCE', className:'text-center', render:function (data) {
                        try {
                            var date = Date.parse(data);
                            return new Intl.DateTimeFormat('en-EN').format(date);
                        } catch (e) {
                            return data;
                        }
                    }},
                { data:'val_sdescripcion', title:'TITULO',searchable:false},
                { data:'val_ult_precio',searchable:false , title:'TITULO ULT. PRECIO', className:'text-center', render:function (data) {
                        try {
                            return new Intl.NumberFormat('en-EN').format(data);
                        } catch (e) {
                            return data;
                        }
                    }},
                { data:'val_ult_fecha', title:'TITULO FECHA ULT. PRECIO', searchable:false, className:'text-center', render:function (data) {
                        try {
                            var date = Date.parse(data);
                            return new Intl.DateTimeFormat('en-EN').format(date);
                        } catch (e) {
                            return data
                        }
                    }},
                { data:'val_sdiv_emision', title:'TITULO DIVISA',searchable:false, className:'text-center'},
                { data:'bono_saldo', title:'SALDO',searchable:false, className:'text-right', render:function (data) {
                        try {
                            return new Intl.NumberFormat('en-EN').format(data);
                        } catch (e) {
                            return data;
                        }
                    }},
            ]   ,

            "sDom": "<'dt-toolbar'<'col-md-4'f><'col-md-4 text-center'l><'col-md-4 text-right'B>r>" +
                "t" +
                "<'dt-toolbar-footer'<'col-sm-6 col-xs-12 hidden-xs'i><'col-sm-6 col-xs-12'p>>",
            "buttons": [
                {extend: 'copy', className: 'btn btn-default', text: '<i class="fa fa-copy"></i>'},
                {extend: 'csv', className: 'btn btn-default', text: '<i class="fa fa-file"></i>'},
                {extend: 'excel', className: 'btn btn-default', text: '<i class="fa fa-file-excel-o"></i>'},
                {extend: 'pdf', className: 'btn btn-default', text: '<i class="fa fa-file-pdf-o"></i>'},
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
        });

    };

    pagefunction();


</script>
