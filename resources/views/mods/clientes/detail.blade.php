<div class="row margin-bottom-5">
    <article class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
        <a href="javascript:mod.home()" class="btn btn-default">
            <i class="fa fa-arrow-left" aria-hidden="true"></i>
            Volver
        </a>
    </article>


</div>

<!-- row -->
<div class="row">

    <!-- NEW WIDGET START -->
    <article class="col-xs-12 col-sm-12 col-md-12 col-lg-12">

        <!-- Widget ID (each widget will need unique ID)-->
        <div class="jarviswidget jarviswidget-color-white" id="wid-id-0" data-widget-editbutton="false">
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
                <h2>{!! $cliente->nombrelegal !!}</h2>

                <ul class="nav nav-tabs pull-right in" id="myTab">
                    <li class="active">
                        <a data-toggle="tab" href="#s1"><i class="fa fa-clock-o"></i> <span
                                class="hidden-mobile hidden-tablet">Portafolios (Carteras)</span></a>
                    </li>

                    <li>
                        <a data-toggle="tab" href="#s2"><i class="fa fa-facebook"></i> <span
                                class="hidden-mobile hidden-tablet">tab2 </span></a>
                    </li>

                    <li>
                        <a data-toggle="tab" href="#s3"><i class="fa fa-dollar"></i> <span
                                class="hidden-mobile hidden-tablet">tab3</span></a>
                    </li>
                </ul>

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

                    <!-- content -->
                    <div id="myTabContent" class="tab-content">
                        <div class="tab-pane fade active in padding-10 no-padding-bottom" id="s1">

                            <table class="table table-bordered table-striped">
                                <thead>
                                <tr>
                                    <th>Numero</th>
                                    <th>Tipo de cuenta</th>
                                    <th>Divisa</th>
                                    <th>Nro de cuenta</th>
                                    <th>Posiciones</th>
                                    <th></th>
                                </tr>
                                </thead>
                                <tbody>
                                @foreach($carteras as $row)
                                    <tr>
                                        <td>{!! $row['numero'] !!}</td>
                                        <td>{!! $row['tipo_cuenta'] !!}</td>
                                        <td>{!! $row['divisa'] !!}</td>
                                        <td>{!! $row['numero_cuenta'] !!}</td>
                                        <td>{!! count($row['posiciones']) !!}</td>
                                        <td>
                                            <a href="javascript:mod.nav('{!! route('clientes.view.portfolio', [$row['numero']]) !!}')" class="btn btn-default">
                                                <i class="fa fa-search" aria-hidden="true"></i>
                                                Ver detalle
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>


                        </div>
                        <div class="tab-pane fade padding-10 " id="s2">
                            Dos
                        </div>

                        <div class="tab-pane fade padding-10 " id="s3">
                            Tres
                        </div>

                    </div>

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

    var pagefunction = function () {



    };

    pagefunction();

</script>
