
<button class="btn btn-default navbar-btn" id="cmdBack">
    <i class="fa fa-arrow-left"></i> Regresar
</button>

<!-- widget grid -->
<section id="widget-grid" class="">

    <!-- START ROW -->

    <div class="row">

        <!-- NEW COL START -->
        <article class="col-sm-12 col-md-12 col-lg-12">

            <!-- Widget ID (each widget will need unique ID)-->
            <div class="jarviswidget jarviswidget-color-darken" id="wid-id-2" data-widget-colorbutton="false"
                 data-widget-editbutton="false" data-widget-custombutton="false">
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
                    <span class="widget-icon"> <i class="fa fa-edit"></i> </span>
                    <h2>Aplicaciones relacionadas con el grupo de usuario "({!! $item->acceso_cod_cli !!}) {!! $item->acceso_nombres !!}" </h2>

                </header>

                <!-- widget div-->
                <div>

                    <!-- widget edit box -->
                    <div class="jarviswidget-editbox">
                        <!-- This area used as dropdown edit box -->

                    </div>
                    <!-- end widget edit box -->

                    <!-- widget content -->
                    <div class="widget-body">


                        <select multiple="multiple" size="10" name="lst1" id="lst1">
                            @foreach(\App\Models\tbl_coord_bcos::all() as $row)

                                @if(\App\Models\tbl_coord_cli::where('coord2_cod_cli', $item->acceso_cod_cli)->where('coord2_cod_coord', $row->coord_cod)->first() != null)
                                    <option value="{!! $row->coord_cod !!}" selected="selected"> {!! $row->coord_benef_nomb !!} ({!! $row->coord_moneda !!})  {!! $row->coord_bco1_nomb !!}</option>
                                @else
                                    <option value="{!! $row->coord_cod !!}">{!! $row->coord_benef_nomb !!} ({!! $row->coord_moneda !!}) {!! $row->coord_bco1_nomb !!}</option>
                                @endif

                            @endforeach

                        </select>

                    </div>
                    <!-- end widget content -->

                </div>
                <!-- end widget div -->

            </div>
            <!-- end widget -->


        </article>

    </div>


</section>


<script>

    loadScript("js/plugin/bootstrap-duallistbox/jquery.bootstrap-duallistbox.min.js", initializeDuallistbox);

    function initializeDuallistbox() {

        $("#cmdBack").click(function(e){
            loadURL('{!! route('coordcli.home') !!}', mod.frmPpal);
            e.preventDefault();
        });

        var initializeDuallistbox = $('#lst1').bootstrapDualListbox({
            nonSelectedListLabel: 'Disponible',
            selectedListLabel: 'Asignado',
            preserveSelectionOnMove: 'moved',
            moveOnSelect: false,
            nonSelectedFilter: ''
        });

        $('#lst1').on('change',function (e) {

            var data = $(this).val();
            $.post('{!! route('coordcli.setRelacion') !!}', {
                cliente:'{!! $item->acceso_cod_cli !!}',
                ids:data
            }, function(){

            });

            e.preventDefault();
        })
    }
</script>
