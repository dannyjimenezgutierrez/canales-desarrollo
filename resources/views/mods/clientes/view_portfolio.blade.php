<div class="row margin-bottom-5">
    <article class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
        <a href="javascript:mod.nav('{!! route('clientes.view.detail', [ $cartera->car_cb_cliente]) !!}')"
           class="btn btn-default">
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
                <h2>Portafolio de cliente nro. {!! $cartera->car_inumero !!}</h2>

                <ul class="nav nav-tabs pull-right in" id="myTab">
                    <li class="active">
                        <a data-toggle="tab" href="#s1"><i class="fa fa-clock-o"></i> <span
                                class="hidden-mobile hidden-tablet">Posiciones</span></a>
                    </li>

                    <li>
                        <a data-toggle="tab" href="#s2"><i class="fa fa-facebook"></i> <span
                                class="hidden-mobile hidden-tablet">Cuentas</span></a>
                    </li>

                    <li>
                        <a data-toggle="tab" href="#s3"><i class="fa fa-dollar"></i> <span
                                class="hidden-mobile hidden-tablet">Movimientos</span></a>
                    </li>
                    <li>
                        <a data-toggle="tab" href="#s4"><i class="fa fa-dollar"></i> <span
                                class="hidden-mobile hidden-tablet">Estado de cuenta</span></a>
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
                                <tehad>
                                    <tr>
                                        <th>Instrumento</th>
                                        <th>Descripción</th>
                                        <th>Custodio</th>
                                        <th>ID Custodio</th>
                                        <th>Posición</th>
                                    </tr>
                                </tehad>
                                <tbody>
                                @foreach($posiciones as $k => $row)
                                    <?php
                                    $saldo = 0;
                                    foreach ($saldos as $item) {
                                        if ($item->trv_svalor == $row->cuv_svalor) {
                                            $saldo += $item->bono_saldo;
                                        }
                                    }
                                    ?>
                                    <tr>
                                        <td>{!! $row->cuv_svalor !!}</td>
                                        <td>{!! $row->val_sdescripcion !!}</td>
                                        <td>{!! $row->nombre_titular !!}</td>
                                        <td>{!! $row->cuv_icustodio !!}</td>
                                        <td>{!! number_format($saldo,2) !!}</td>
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

                        <div class="tab-pane fade padding-10 " id="s4">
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
