<div class="modal-header">
    <h2 class="modal-title text-center">{!! $titulo !!} </h2>
</div>

<div class="modal-body">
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
                        <h2>Tarjetas de usuarios relacionadas con el grupo de usuario "<b>{!! $item->nombre_grupo !!}</b>" </h2>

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
                                @foreach($tarjetas as  $td)
                                    @if($td->limite_especial != $item->id)
                                        <option value="{!! $td->id !!}">{!! $td->nombre_usuario !!} - {!! substr($td->tdc_num,-4) !!} </option>
                                    @else
                                        <option value="{!! $td->id !!}" selected="selected">{!! $td->nombre_usuario !!} - {!! substr($td->tdc_num,-4) !!} </option>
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
</div>

<div class="modal-footer botones">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
</div>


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

            var data = $(this).val();
            $.post('{!! route('tdp.grupos.asignarTarjetas') !!}', {
                group:'{!! $item->id !!}',
                td:data
            }, function(){

            });

            e.preventDefault();
        })
    }
</script>
