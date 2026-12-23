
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
                    <h2>Aplicaciones relacionadas con el grupo de usuario "{!! $item->nombre !!}" </h2>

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

                        <select multiple="multiple" size="10" name="lstAplicaciones" id="lstAplicaciones">
                            @foreach(\App\Models\Sysapps::all() as $app)

                                @if(\App\Models\GroupApp::where('group_id', $item->id)->where('app_id', $app->id)->first() != null)
                                    <option value="{!! $app->id !!}" selected="selected">{!! $app->nombre !!}</option>
                                @else
                                    <option value="{!! $app->id !!}">{!! $app->nombre !!}</option>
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
            loadURL('{!! route('Groups.home') !!}', $("#appContent"));
            e.preventDefault();
        });

        var initializeDuallistbox = $('#lstAplicaciones').bootstrapDualListbox({
            nonSelectedListLabel: 'Disponible',
            selectedListLabel: 'Asignado',
            preserveSelectionOnMove: 'moved',
            moveOnSelect: false,
            nonSelectedFilter: ''
        });

        $('#lstAplicaciones').on('change',function (e) {

            console.log($(this).val());

            var data = $(this).val();
            $.post('{!! route('Groups.setApps') !!}', {
                group:'{!! $item->id !!}',
                apps:data
            }, function(){

            });

            e.preventDefault();
        })
    }
</script>
