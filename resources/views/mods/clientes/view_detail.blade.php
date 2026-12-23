<div class="row margin-bottom-5">
    <article class="col-xs-12 col-sm-12 col-md-12 col-lg-12">
        <a href="javascript:mod.home()" class="btn btn-default">
            <i class="fa fa-arrow-left" aria-hidden="true"></i>
            Volver
        </a>
        <a href="javascript:mod.nav('{!! route('clientes.view.detail', [$cliente->cpersona]) !!}')"
           class="btn btn-default">
            <i class="fa fa-refresh" aria-hidden="true"></i>
            Refresh
        </a>
    </article>


</div>

<!-- row -->
<div class="row">

    <!-- NEW WIDGET START -->
    <article class="col-xs-12 col-sm-12 col-md-12 col-lg-12">

        <!-- Widget ID (each widget will need unique ID)-->
        <div class="jarviswidget jarviswidget-color-white" id="wid-id-0"
             data-widget-editbutton="false"
             data-widget-colorbutton="false"
             data-widget-togglebutton="false"
             data-widget-deletebutton="false"
        >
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
            </header>

            <!-- widget div-->
            <div>

                <!-- widget content -->
                <div class="widget-body">

                    <ul id="widget-tab-1" class="nav nav-tabs bordered">

                        <li class="active">
                            <a data-toggle="tab" href="#s1"><i class="fa fa-clock-o"></i> <span
                                    class="hidden-mobile hidden-tablet">Portafolios (Carteras)</span></a>
                        </li>

                        <li>
                            <a data-toggle="tab" href="#s2"><i class="fa fa-facebook"></i> <span
                                    class="hidden-mobile hidden-tablet">Detalle </span></a>
                        </li>

                        <li>
                            <a data-toggle="tab" href="#s3"><i class="fa fa-dollar"></i> <span
                                    class="hidden-mobile hidden-tablet">Correos</span></a>
                        </li>
                        <li>
                            <a data-toggle="tab" href="#s4"><i class="fa fa-dollar"></i> <span
                                    class="hidden-mobile hidden-tablet">Direcciones</span></a>
                        </li>
                        <li>
                            <a data-toggle="tab" href="#s5"><i class="fa fa-dollar"></i> <span
                                    class="hidden-mobile hidden-tablet">Atributos</span></a>
                        </li>
                        <li>
                            <a data-toggle="tab" href="#s6"><i class="fa fa-dollar"></i> <span
                                    class="hidden-mobile hidden-tablet">Relaciones</span></a>
                        </li>
                        <li>
                            <a data-toggle="tab" href="#s7"><i class="fa fa-dollar"></i> <span
                                    class="hidden-mobile hidden-tablet">Documentos</span></a>
                        </li>
                        <li>
                            <a data-toggle="tab" href="#s8"><i class="fa fa-dollar"></i> <span
                                    class="hidden-mobile hidden-tablet">Cuentas</span></a>
                        </li>
                    </ul>


                    <!-- content -->
                    <div id="myTabContent" class="tab-content">
                        <div class="tab-pane fade active in padding-10 no-padding-bottom" id="s1">

                            <table class="table table-condensed table-bordered">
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
                                            <a href="javascript:mod.nav('{!! route('clientes.view.portfolio', [$row['numero']]) !!}')"
                                               class="btn btn-info">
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

                            <table class="table table-condensed table-bordered">

                                <tbody>
                                <tr class="css_lbl_1">
                                    <td width="25%" align="right">Código:</td>
                                    <td width="25%">{!! $cliente->cpersona !!}</td>
                                    <td width="25%" align="right">Tipo de Persona:</td>
                                    <td width="25%">{!! $cliente->ctipopersona !!}</td>
                                </tr>
                                <tr class="css_lbl_2">
                                    <td align="right">País:</td>
                                    <td>{!! $cliente->cpais !!}</td>
                                    <td align="right">Identificación:</td>
                                    <td>{!! $cliente->identificacion !!}</td>
                                </tr>
                                <tr class="css_lbl_1">
                                    <td align="right">Nombre Corto:</td>
                                    <td colspan="3">{!! $cliente->nombrepreferido !!}
                                    </td>
                                </tr>
                                <tr class="css_lbl_2">
                                    <td align="right">Teléfonos(s):</td>
                                    <td><input type="text" name="Txt_Telefonos" size="20" maxlength="20" value="0"></td>
                                    <td align="right">NIT:</td>
                                    <td><input type="text" name="Txt_Id_Otro" size="20" maxlength="20" value="">&nbsp;
                                    </td>
                                </tr>
                                <tr class="css_lbl_1">
                                    <td align="right">Encargado Cuenta:</td>
                                    <td>
                                        <select name="Cmb_Encargado_Cta">
                                            <option value="1257" selected="">CLIENTES</option>
                                            <option value="1013">PROVEEDORES</option>
                                        </select>
                                    </td>
                                    <td colspan="2"><input type="checkbox" name="Chk_Especial" value="1">Cliente
                                        Especial
                                    </td>
                                </tr>
                                <tr class="css_lbl_2">
                                    <td align="right">Apoderado:</td>
                                    <td colspan="3">
                                        <!--  -->
                                        <table width="100%" cellspacing="1" cellpadding="1" border="0">
                                            <tbody>
                                            <tr>
                                                <td width="1%"><input type="text" name="Txt_Cod_Apoderado"
                                                                      id="Txt_Cod_Apoderado" size="5" maxlength="5"
                                                                      value="0"></td>
                                                <td width="90%">
                                                    <input type="text" name="Txt_Nomb_Apoderado" id="Txt_Nomb_Apoderado"
                                                           size="65" maxlength="100" class="sin_bordes_cli" readonly=""
                                                           value="">
                                                    <input type="hidden" name="hdd_cod_apoderado" value="">
                                                </td>
                                                <td width="10%" nowrap="">
                                                    <input type="button" value="Buscar" name="CmdBuscar1"
                                                           class="cmd_input" onclick="javascript: fl_buscar_apod();">
                                                    <input type="button" value="Limpiar" name="CmdClear1"
                                                           class="cmd_input" onclick="javascript: fl_limpiar_apod();">
                                                </td>
                                            </tr>
                                            </tbody>
                                        </table>
                                        <!--  -->
                                    </td>
                                </tr>
                                <tr class="css_lbl_1">
                                    <td align="right">Observaciones:</td>
                                    <td colspan="3"><textarea name="Txt_Notas" cols="80" rows="5"
                                                              class="css_textarea"></textarea></td>
                                </tr>


                                <tr class="css_lbl_2">
                                    <td align="right">Nombre Completo:</td>
                                    <td colspan="3"><input type="text" name="Txt_NombreCompleto" size="80"
                                                           maxlength="80" value="100 CONCEPTS CORP"></td>
                                </tr>
                                <tr class="css_lbl_1">
                                    <td align="right">Fecha de registro:</td>
                                    <td colspan="3"><input type="text" name="Txt_Fch_Reg" id="datepicker" size="15"
                                                           value="" class="hasDatepicker">&nbsp;&nbsp;<input type="text"
                                                                                                             id="alternate"
                                                                                                             size="40"
                                                                                                             class="sin_bordes"
                                                                                                             readonly=""
                                                                                                             value="">
                                    </td>
                                </tr>
                                <tr class="css_lbl_2">
                                    <td align="right">Datos Registro:</td>
                                    <td colspan="3"><textarea name="Txt_DatosRegistro" cols="80" rows="5"
                                                              class="css_textarea"></textarea></td>
                                </tr>

                                <tr>
                                    <td colspan="4" class="header" align="center">
                                        <input type="submit" name="CmdMod" value="Actualizar" class="cmd_submit">
                                    </td>
                                </tr>
                                </tbody>
                            </table>

                        </div>

                        <div class="tab-pane fade padding-10 " id="s3">

                            @foreach($direcciones as $direccion)
                                @if($direccion->ctipodireccion == 'CE')
                                    <address><strong>direccion</strong>
                                        <br> {!! $direccion->direccion !!}</address>
                                    <br>
                                @endif
                            @endforeach

                        </div>

                        <div class="tab-pane fade padding-10 " id="s4">
                            <div class="tabs-left">

                                <ul class="nav nav-tabs in" id="myDirTab">
                                    @foreach($direcciones as $direccion)
                                        @if($direccion->ctipodireccion == 'MA' ||$direccion->ctipodireccion == 'DO' || $direccion->ctipodireccion == 'HA' || $direccion->ctipodireccion == 'OF'  )
                                            <li class="{!! ($loop->index == 1)?"active":"" !!}">
                                                <a data-toggle="tab"
                                                   href="#{!! $direccion->numerodireccion . "-" . $direccion->cpersona !!}"><i
                                                        class="fa fa-clock-o"></i> <span
                                                        class="hidden-mobile hidden-tablet">
                                                    {!! \App\Extentions\Utils::getTipoDireccion($direccion->ctipodireccion) !!}
                                                </span></a>
                                            </li>
                                        @endif

                                    @endforeach
                                </ul>

                                <!-- content -->
                                <div id="myDirTabContent" class="tab-content">
                                    @foreach($direcciones as $direccion)
                                        @if($direccion->ctipodireccion == 'MA' ||$direccion->ctipodireccion == 'DO' || $direccion->ctipodireccion == 'HA' || $direccion->ctipodireccion == 'OF'  )
                                            <div
                                                class="tab-pane fade {!! ($loop->index == 1)?"active in":"" !!} padding-10"
                                                id="{!! $direccion->numerodireccion . "-" . $direccion->cpersona !!}">

                                                <div class="row">
                                                    <div class="col-md-4">
                                                        <address>
                                                            <strong>Pais</strong><br>
                                                            {!! $direccion->cpais !!}
                                                        </address>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <address>
                                                            <strong>Provincia</strong><br>
                                                            {!! $direccion->cprovincia !!}
                                                        </address>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <address>
                                                            <strong>Ciudad</strong><br>
                                                            {!! $direccion->cciudad !!}
                                                        </address>
                                                    </div>
                                                </div>
                                                <div class="row">

                                                    <div class="col-md-4">
                                                        <address><strong>calle</strong> <br> {!! $direccion->calle !!}
                                                        </address>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <address><strong>numero</strong> <br> {!! $direccion->numero !!}
                                                        </address>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <address><strong>inmueble</strong>
                                                            <br> {!! $direccion->inmueble !!}
                                                        </address>
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-4">
                                                        <address><strong>departamento</strong>
                                                            <br> {!! $direccion->departamento !!}</address>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <address><strong>urbanizacion</strong>
                                                            <br> {!! $direccion->urbanizacion !!}</address>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <address><strong>codigobarras</strong>
                                                            <br> {!! $direccion->codigobarras !!}</address>
                                                    </div>
                                                </div>
                                                <div class="row">
                                                    <div class="col-md-4">
                                                        <address><strong>creparto</strong>
                                                            <br> {!! $direccion->creparto !!}
                                                        </address>
                                                    </div>
                                                    <div class="col-md-4">
                                                        <address><strong>direccion</strong>
                                                            <br> {!! $direccion->direccion !!}</address>
                                                    </div>
                                                </div>

                                            </div>
                                        @endif
                                    @endforeach
                                </div>

                            </div>

                            <div class="tab-pane fade padding-10 " id="s5">
                                Tres
                            </div>

                            <div class="tab-pane fade padding-10 " id="s6">
                                Tres
                            </div>

                            <div class="tab-pane fade padding-10 " id="s7">
                                Tres
                            </div>

                            <div class="tab-pane fade padding-10 " id="s8">
                                Tres
                            </div>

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
