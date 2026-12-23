<?php
krsort($saldos);
?>
<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-4">
        <h1 class="page-title txt-color-blueDark"><i class="fa-fw fa fa-home"></i> Dashboard
        </h1>
    </div>
    @include('components.sparks-saldos', ['saldos' => $saldos])
</div>
<!-- widget grid -->
<section id="widget-grid" class="">

    <!-- row -->
    <div class="row">
        <article class="col-sm-12">
            <!-- new widget -->
            <div class="jarviswidget" id="wid-id-0" data-widget-togglebutton="false" data-widget-editbutton="false"
                 data-widget-fullscreenbutton="false" data-widget-colorbutton="false" data-widget-deletebutton="false">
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
                    <span class="widget-icon"> <i class="glyphicon glyphicon-stats txt-color-darken"></i> </span>
                    <h2>Movimientos por monedas </h2>

                    <ul class="nav nav-tabs pull-right in" id="myTab">

                        @foreach($saldos as $k => $data)

                            <li class="{!! ($loop->index == 0)?"active":"" !!}">
                                <a data-toggle="tab" href="#s{!! $loop->index !!}"><i class="fa fa-clock-o"></i> <span
                                        class="hidden-mobile hidden-tablet">{!! $data->moneda !!} </span></a>
                            </li>

                        @endforeach

                    </ul>

                </header>

                <!-- widget div-->
                <div class="no-padding">
                    <!-- widget edit box -->
                    <div class="jarviswidget-editbox">
                        test
                    </div>
                    <!-- end widget edit box -->

                    <div class="widget-body">
                        <!-- content -->
                        <div id="myTabContent" class="tab-content">


                            @foreach($saldos as $k => $data)

                                <div
                                    class="tab-pane fade {!! ($loop->index == 0)?"active in ":"" !!}padding-10 no-padding-bottom"
                                    id="s{!! $loop->index !!}">
                                    <div class="row no-space">
                                        <div class="col-md-12">
                                            <div id="{!! $data->moneda !!}-chart" class="chart-large txt-color-blue"
                                                 style="width: 100%;height: 500px;"></div>
                                        </div>
                                    </div>
                                    @if( $loop->index == 100)
                                        <div class="show-stat-microcharts">
                                            <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3">

                                                <div class="easy-pie-chart txt-color-orangeDark" data-percent="33"
                                                     data-pie-size="50">
                                                    <span class="percent percent-sign">35</span>
                                                </div>
                                                <span class="easy-pie-title"> Server Load <i
                                                        class="fa fa-caret-up icon-color-bad"></i> </span>
                                                <ul class="smaller-stat hidden-sm pull-right">
                                                    <li>
                                                    <span class="label bg-color-greenLight"><i
                                                            class="fa fa-caret-up"></i> 97%</span>
                                                    </li>
                                                    <li>
                                                    <span class="label bg-color-blueLight"><i
                                                            class="fa fa-caret-down"></i> 44%</span>
                                                    </li>
                                                </ul>
                                                <div
                                                    class="sparkline txt-color-greenLight hidden-sm hidden-md pull-right"
                                                    data-sparkline-type="line" data-sparkline-height="33px"
                                                    data-sparkline-width="70px" data-fill-color="transparent">
                                                    130, 187, 250, 257, 200, 210, 300, 270, 363, 247, 270, 363, 247
                                                </div>
                                            </div>
                                            <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3">
                                                <div class="easy-pie-chart txt-color-greenLight" data-percent="78.9"
                                                     data-pie-size="50">
                                                    <span class="percent percent-sign">78.9 </span>
                                                </div>
                                                <span class="easy-pie-title"> Disk Space <i
                                                        class="fa fa-caret-down icon-color-good"></i></span>
                                                <ul class="smaller-stat hidden-sm pull-right">
                                                    <li>
                                                        <span class="label bg-color-blueDark"><i
                                                                class="fa fa-caret-up"></i> 76%</span>
                                                    </li>
                                                    <li>
                                                <span class="label bg-color-blue"><i
                                                        class="fa fa-caret-down"></i> 3%</span>
                                                    </li>
                                                </ul>
                                                <div class="sparkline txt-color-blue hidden-sm hidden-md pull-right"
                                                     data-sparkline-type="line" data-sparkline-height="33px"
                                                     data-sparkline-width="70px" data-fill-color="transparent">
                                                    257, 200, 210, 300, 270, 363, 130, 187, 250, 247, 270, 363, 247
                                                </div>
                                            </div>
                                            <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3">
                                                <div class="easy-pie-chart txt-color-blue" data-percent="23"
                                                     data-pie-size="50">
                                                    <span class="percent percent-sign">23 </span>
                                                </div>
                                                <span class="easy-pie-title"> Transfered <i
                                                        class="fa fa-caret-up icon-color-good"></i></span>
                                                <ul class="smaller-stat hidden-sm pull-right">
                                                    <li>
                                                        <span class="label bg-color-darken">10GB</span>
                                                    </li>
                                                    <li>
                                                        <span class="label bg-color-blueDark"><i
                                                                class="fa fa-caret-up"></i> 10%</span>
                                                    </li>
                                                </ul>
                                                <div class="sparkline txt-color-darken hidden-sm hidden-md pull-right"
                                                     data-sparkline-type="line" data-sparkline-height="33px"
                                                     data-sparkline-width="70px" data-fill-color="transparent">
                                                    200, 210, 363, 247, 300, 270, 130, 187, 250, 257, 363, 247, 270
                                                </div>
                                            </div>
                                            <div class="col-xs-12 col-sm-3 col-md-3 col-lg-3">
                                                <div class="easy-pie-chart txt-color-darken" data-percent="36"
                                                     data-pie-size="50">
                                                <span class="percent degree-sign">36 <i
                                                        class="fa fa-caret-up"></i></span>
                                                </div>
                                                <span class="easy-pie-title"> Temperature <i
                                                        class="fa fa-caret-down icon-color-good"></i></span>
                                                <ul class="smaller-stat hidden-sm pull-right">
                                                    <li>
                                                <span class="label bg-color-red"><i
                                                        class="fa fa-caret-up"></i> 124</span>
                                                    </li>
                                                    <li>
                                                        <span class="label bg-color-blue"><i
                                                                class="fa fa-caret-down"></i> 40 F</span>
                                                    </li>
                                                </ul>
                                                <div class="sparkline txt-color-red hidden-sm hidden-md pull-right"
                                                     data-sparkline-type="line" data-sparkline-height="33px"
                                                     data-sparkline-width="70px" data-fill-color="transparent">
                                                    2700, 3631, 2471, 2700, 3631, 2471, 1300, 1877, 2500, 2577, 2000,
                                                    2100,
                                                    3000
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </div>

                            @endforeach

                        </div>

                        <!-- end content -->
                    </div>

                </div>
                <!-- end widget div -->
            </div>
            <!-- end widget -->

        </article>
    </div>

    <!-- end row -->

    <div class="row">

        <article class="col-md-12">
            <!-- new widget -->
            <div class="jarviswidget" id="wid-id-1" data-widget-load="{!! route('dashboard.getlstSaldos') !!}"
                 data-widget-togglebutton="false" data-widget-editbutton="false"
                 data-widget-fullscreenbutton="false" data-widget-colorbutton="false" data-widget-deletebutton="false">
                <!-- widget options:
                usage: <div class="jarviswidget" id="wid-id-0" data-widget-editbutton="false">

                data-widget-load="ajax/demowidget.php"
				data-widget-colorbutton="false"
				data-widget-colorbutton="false"
				data-widget-editbutton="false"
				data-widget-togglebutton="false"
				data-widget-deletebutton="false"
				data-widget-fullscreenbutton="false"
				data-widget-custombutton="false"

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
                    <span class="widget-icon"> <i class="glyphicon glyphicon-stats txt-color-darken"></i> </span>
                    <h2>Saldos por tipo de producto</h2>

                </header>

                <!-- widget div-->
                <div class="no-padding">
                    <!-- widget edit box -->
                    <div class="jarviswidget-editbox">
                        test
                    </div>
                    <!-- end widget edit box -->

                    <div class="widget-body">


                    </div>

                </div>
                <!-- end widget div -->
            </div>
            <!-- end widget -->
        </article>

    </div>


</section>
<!-- end widget grid -->

<script type="text/javascript">
    /* DO NOT REMOVE : GLOBAL FUNCTIONS!
     *
     * pageSetUp(); WILL CALL THE FOLLOWING FUNCTIONS
     *
     * // activate tooltips
     * $("[rel=tooltip]").tooltip();
     *
     * // activate popovers
     * $("[rel=popover]").popover();
     *
     * // activate popovers with hover states
     * $("[rel=popover-hover]").popover({ trigger: "hover" });
     *
     * // activate inline charts
     * runAllCharts();
     *
     * // setup widgets
     * setup_widgets_desktop();
     *
     * // run form elements
     * runAllForms();
     *
     ********************************
     *
     * pageSetUp() is needed whenever you load a page.
     * It initializes and checks for all basic elements of the page
     * and makes rendering easier.
     *
     */

    var flot_updating_chart, flot_statsChart, flot_multigraph, calendar;

    pageSetUp();

    /*
     * PAGE RELATED SCRIPTS
     */

    // pagefunction

    var pagefunction = function () {

        $(".js-status-update a").click(function () {
            var selText = $(this).text();
            var $this = $(this);
            $this.parents('.btn-group').find('.dropdown-toggle').html(selText + ' <span class="caret"></span>');
            $this.parents('.dropdown-menu').find('li').removeClass('active');
            $this.parent().addClass('active');
        });

        /*
         * TODO: add a way to add more todo's to list
         */

        // initialize sortable

        $("#sortable1, #sortable2").sortable({
            handle: '.handle',
            connectWith: ".todo",
            update: countTasks
        }).disableSelection();


        // check and uncheck
        $('.todo .checkbox > input[type="checkbox"]').click(function () {
            var $this = $(this).parent().parent().parent();

            if ($(this).prop('checked')) {
                $this.addClass("complete");

                // remove this if you want to undo a check list once checked
                //$(this).attr("disabled", true);
                $(this).parent().hide();

                // once clicked - add class, copy to memory then remove and add to sortable3
                $this.slideUp(500, function () {
                    $this.clone().prependTo("#sortable3").effect("highlight", {}, 800);
                    $this.remove();
                    countTasks();
                });
            } else {
                // insert undo code here...
            }

        })

        // count tasks
        function countTasks() {

            $('.todo-group-title').each(function () {
                var $this = $(this);
                $this.find(".num-of-tasks").text($this.next().find("li").size());
            });

        }

        /*
         * RUN PAGE GRAPHS
         */


        loadScript("https://www.amcharts.com/lib/4/core.js", function () {
            loadScript("https://www.amcharts.com/lib/4/charts.js", function () {
                loadScript("https://www.amcharts.com/lib/4/themes/animated.js", generatePageGraphs);
            });
        });

        function generatePageGraphs() {

            am4core.ready(function () {

                @foreach($saldos as $k => $data)
                setChart("{!! $data->moneda !!}-chart", "{!! route('dashboard.getMovimientos', [$data->moneda]) !!}");
                @endforeach

            }); // end am4core.ready()


            function setChart(id, route) {

                //am4core.useTheme(am4themes_animated);

                var chart = am4core.create(id, am4charts.XYChart);

                chart.colors.step = 2;
                chart.maskBullets = false;
                chart.paddingRight = 20;

                chart.dataSource.url = route;

                var dateAxis = chart.xAxes.push(new am4charts.DateAxis());
                dateAxis.renderer.grid.template.location = 0;
                dateAxis.renderer.minGridDistance = 50;
                dateAxis.tooltipDateFormat = "d MMMM";

                var creditoAxis = chart.yAxes.push(new am4charts.ValueAxis());
                creditoAxis.title.text = "Creditos";
                creditoAxis.renderer.grid.template.disabled = true;

                var debitoAxis = chart.yAxes.push(new am4charts.ValueAxis());
                debitoAxis.title.text = "Debitos";
                debitoAxis.renderer.grid.template.disabled = true;
                debitoAxis.renderer.opposite = true;

                var creditoSeries = chart.series.push(new am4charts.LineSeries());
                creditoSeries.dataFields.dateX = "fcontable";
                creditoSeries.dataFields.valueY = "credito";
                creditoSeries.yAxis = creditoAxis;
                creditoSeries.tooltipText = "Creditos: [bold]{valueY}[/]";
                creditoSeries.name = "Créditos";
                creditoSeries.strokeWidth = 2;
                creditoSeries.tensionX = 0.9;
                creditoSeries.tensionY = 1;
                // creditoSeries.clustered = false;
                creditoSeries.stroke = am4core.color("#F06292");
                // creditoSeries.fill = creditoSeries.stroke;

                var debitoSeries = chart.series.push(new am4charts.ColumnSeries());
                debitoSeries.dataFields.dateX = "fcontable";
                debitoSeries.dataFields.valueY = "debito";
                debitoSeries.yAxis = debitoAxis;
                debitoSeries.name = "Débitos";
                debitoSeries.tooltipText = "Debitos: [bold]{valueY}[/]";
                // debitoSeries.strokeWidth = 2;
                // debitoSeries.tensionX = 0.9;
                // debitoSeries.tensionY = 1;
                debitoSeries.stroke = am4core.color("#4DD0E1");
                debitoSeries.clustered = false;
                debitoSeries.columns.template.width = am4core.percent(50);
                debitoSeries.fill = debitoSeries.stroke;

                debitoSeries.propertyFields.strokeDasharray = "dashLength";
                //
                // var debitoBullet = debitoSeries.bullets.push(new am4charts.CircleBullet());
                // debitoBullet.stroke = am4core.color("#fff")
                // debitoBullet.strokeWidth = 2;
                // debitoBullet.fill = debitoSeries.stroke;
                //
                // var creditoBullet = creditoSeries.bullets.push(new am4charts.CircleBullet());
                // creditoBullet.stroke = am4core.color("#fff")
                // creditoBullet.strokeWidth = 2;
                // creditoBullet.fill = creditoSeries.stroke;

                // Add legend
                chart.legend = new am4charts.Legend();

                // chart.cursor = new am4charts.XYCursor();
                // chart.cursor.fullWidthLineX = true;
                // chart.cursor.xAxis = dateAxis;
                // chart.cursor.lineX.strokeOpacity = 0;
                // chart.cursor.lineX.fill = am4core.color("#000");
                // chart.cursor.lineX.fillOpacity = 0.1;
                //
                chart.cursor = new am4charts.XYCursor();
                // chart.cursor.lineY.opacity = 0;
                chart.cursor.lineX.disabled = true;
                chart.cursor.lineY.disabled = true;

                chart.scrollbarX = new am4charts.XYChartScrollbar();
                chart.scrollbarX.series.push(creditoSeries);

                chart.events.on("datavalidated", function () {
                    dateAxis.zoom({start: 0.8, end: 1});
                });

            }

        }

    };

    // end destroy

    // run pagefunction on load
    pagefunction();


</script>
