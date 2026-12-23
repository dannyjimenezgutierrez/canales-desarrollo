@extends('layouts.app')

<!--

	TABLE OF CONTENTS.

	Use search to find needed section.

	===================================================================

	|  01. #CSS Links                |  all CSS links and file paths  |
	|  02. #FAVICONS                 |  Favicon links and file paths  |
	|  03. #GOOGLE FONT              |  Google font link              |
	|  04. #APP SCREEN / ICONS       |  app icons, screen backdrops   |
	|  05. #BODY                     |  body tag                      |
	|  06. #HEADER                   |  header tag                    |
	|  07. #PROJECTS                 |  project lists                 |
	|  08. #TOGGLE LAYOUT BUTTONS    |  layout buttons and actions    |
	|  09. #MOBILE                   |  mobile view dropdown          |
	|  10. #SEARCH                   |  search field                  |
	|  11. #NAVIGATION               |  left panel & navigation       |
	|  12. #MAIN PANEL               |  main panel                    |
	|  13. #MAIN CONTENT             |  content holder                |
	|  14. #PAGE FOOTER              |  page footer                   |
	|  15. #SHORTCUT AREA            |  dropdown shortcuts area       |
	|  16. #PLUGINS                  |  all scripts and plugins       |

	===================================================================

	-->

<!-- #BODY -->
<!-- Possible Classes

    * 'smart-style-{SKIN#}'
    * 'smart-rtl'         - Switch theme mode to RTL
    * 'menu-on-top'       - Switch to top navigation (no DOM change required)
    * 'no-menu'			  - Hides the menu completely
    * 'hidden-menu'       - Hides the main menu but still accessable by hovering over left edg
    * 'fixed-header'      - Fixes the header
    * 'fixed-navigation'  - Fixes the main menu
    * 'fixed-ribbon'      - Fixes breadcrumb
    * 'fixed-page-footer' - Fixes footer
    * 'container'         - boxed layout mode (non-responsive: will not work with fixed-navigation & fixed-ribbon)
-->

@section('content')

    <body class="smart-style-2">

    <!-- #HEADER -->
    <header id="header">
        <div id="logo-group">

            <!-- PLACE YOUR LOGO HERE -->
            <span id="logo"> <img src="{!! asset('img/compasslogo.png') !!}"
                                  alt="{{ config('app.name', 'Aplicacion') }}"> </span>
            <!-- END LOGO PLACEHOLDER -->

            {{--@include('components.ajax-dropdown')--}}

        </div>

    {{--@include('components.projects')--}}

    <!-- #TOGGLE LAYOUT BUTTONS -->
        <!-- pulled right: nav area -->`
        <div class="pull-right">

            <!-- collapse menu button -->
            <div id="hide-menu" class="btn-header pull-right">
                <span> <a href="javascript:void(0);" data-action="toggleMenu" title="Collapse Menu"><i
                            class="fa fa-reorder"></i></a> </span>
            </div>
            <!-- end collapse menu -->


            <!-- logout button -->
            <div id="logout" class="btn-header transparent pull-right">
                <span> <a href="{!! url('logout') !!}" title="{!! __('auth.logout') !!}" data-action="userLogout"
                          data-logout-msg="{!! __('auth.logout-mensaje') !!}"><i
                            class="fa fa-sign-out"></i></a> </span>
            </div>
            <!-- end logout button -->

        {{--<!-- search mobile button (this is hidden till mobile view port) -->--}}
        {{--<div id="search-mobile" class="btn-header transparent pull-right">--}}
        {{--<span> <a href="javascript:void(0)" title="Search"><i class="fa fa-search"></i></a> </span>--}}
        {{--</div>--}}
        {{--<!-- end search mobile button -->--}}

        <!-- #SEARCH -->
        {{--<!-- input: search field -->--}}
        {{--<form action="#ajax/search.html" class="header-search pull-right">--}}
        {{--<input id="search-fld" type="text" name="param" placeholder="Find reports and more">--}}
        {{--<button type="submit">--}}
        {{--<i class="fa fa-search"></i>--}}
        {{--</button>--}}
        {{--<a href="javascript:void(0);" id="cancel-search-js" title="Cancel Search"><i--}}
        {{--class="fa fa-times"></i></a>--}}
        {{--</form>--}}
        {{--<!-- end input: search field -->--}}

        <!-- fullscreen button -->
            <div id="fullscreen" class="btn-header transparent pull-right">
                <span> <a href="javascript:void(0);" data-action="launchFullscreen" title="Full Screen"><i
                            class="fa fa-arrows-alt"></i></a> </span>
            </div>
            <!-- end fullscreen button -->

            <!-- #Voice Command: Start Speech -->
            <!-- NOTE: Voice command button will only show in browsers that support it. Currently it is hidden under mobile browsers.
                       You can take off the "hidden-sm" and "hidden-xs" class to display inside mobile browser-->
            <div id="speech-btn" class="btn-header transparent pull-right hidden-sm hidden-xs">
                <div>
                    <a href="javascript:void(0)" title="Voice Command" data-action="voiceCommand"><i
                            class="fa fa-microphone"></i></a>
                    <div class="popover bottom">
                        <div class="arrow"></div>
                        <div class="popover-content">
                            <h4 class="vc-title">Voice command activated <br>
                                <small>Please speak clearly into the mic</small>
                            </h4>
                            <h4 class="vc-title-error text-center">
                                <i class="fa fa-microphone-slash"></i> Voice command failed
                                <br>
                                <small class="txt-color-red">Must <strong>"Allow"</strong> Microphone</small>
                                <br>
                                <small class="txt-color-red">Must have <strong>Internet Connection</strong></small>
                            </h4>
                            <a href="javascript:void(0);" class="btn btn-success" onclick="commands.help()">See
                                Commands</a>
                            <a href="javascript:void(0);" class="btn bg-color-purple txt-color-white"
                               onclick="$('#speech-btn .popover').fadeOut(50);">Close Popup</a>
                        </div>
                    </div>
                </div>
            </div>
            <!-- end voice command -->

            {{--@include('components.banderas')--}}

        </div>
        <!-- end pulled right: nav area -->

    </header>
    <!-- END HEADER -->

    <!-- #NAVIGATION -->
    <!-- Left panel : Navigation area -->
    <!-- Note: This width of the aside area can be adjusted through LESS/SASS variables -->
    <aside id="left-panel">

        <!-- User info -->
        <div class="login-info">
				<span> <!-- User image size is adjusted inside CSS, it should stay as is -->

					<a href="javascript:void(0);" id="show-shortcut" data-action="toggleShortcut">
						<img src="img/avatars/sunny.png" alt="me" class="online"/>
						<span>
							{!! Auth::user()->nombre !!} {!! Auth::user()->apellido !!}
						</span>
						<i class="fa fa-angle-down"></i>
					</a>

				</span>
        </div>
        <!-- end user info -->

        @include('components.navegacion')

        <span class="minifyme" data-action="minifyMenu"> <i class="fa fa-arrow-circle-left hit"></i> </span>

    </aside>
    <!-- END NAVIGATION -->

    <!-- #MAIN PANEL -->
    <div id="main" role="main">

        <!-- RIBBON -->
        <div id="ribbon">

				<span class="ribbon-button-alignment">
					<span id="refresh" class="btn btn-ribbon" data-action="resetWidgets" data-title="refresh"
                          rel="tooltip" data-placement="bottom"
                          data-original-title="{!! __('application.clear-storage-title') !!}"
                          data-html="true"
                          data-reset-msg="{!! __('application.clear-storage-msg') !!}"><i
                            class="fa fa-refresh"></i></span>
				</span>

            <!-- breadcrumb -->
            <ol class="breadcrumb">
                <!-- This is auto generated -->
            </ol>
            <!-- end breadcrumb -->

            <!-- You can also add more buttons to the
            ribbon for further usability

            Example below:

            <span class="ribbon-button-alignment pull-right" style="margin-right:25px">
                <a href="#" id="search" class="btn btn-ribbon hidden-xs" data-title="search"><i class="fa fa-grid"></i> Change Grid</a>
                <span id="add" class="btn btn-ribbon hidden-xs" data-title="add"><i class="fa fa-plus"></i> Add</span>
                <button id="search" class="btn btn-ribbon" data-title="search"><i class="fa fa-search"></i> <span class="hidden-mobile">Search</span></button>
            </span> -->

        </div>
        <!-- END RIBBON -->

        <!-- #MAIN CONTENT -->
        <div id="content">

        </div>

        <!-- END #MAIN CONTENT -->

    </div>
    <!-- END #MAIN PANEL -->

    <!-- #PAGE FOOTER -->
    <div class="page-footer">
        <div class="row">
            <div class="col-xs-12 col-sm-6">
                <span class="txt-color-white">made by luepow <span
                        class="hidden-xs"> - Web Application Framework</span> © 2009-2020</span>
            </div>

        {{--<div class="col-xs-6 col-sm-6 text-right hidden-xs">--}}
        {{--<div class="txt-color-white inline-block">--}}
        {{--<i class="txt-color-blueLight hidden-mobile">Last account activity <i class="fa fa-clock-o"></i>--}}
        {{--<strong>52 mins ago &nbsp;</strong> </i>--}}
        {{--<div class="btn-group dropup">--}}
        {{--<button class="btn btn-xs dropdown-toggle bg-color-blue txt-color-white" data-toggle="dropdown">--}}
        {{--<i class="fa fa-link"></i> <span class="caret"></span>--}}
        {{--</button>--}}
        {{--<ul class="dropdown-menu pull-right text-left">--}}
        {{--<li>--}}
        {{--<div class="padding-5">--}}
        {{--<p class="txt-color-darken font-sm no-margin">Download Progress</p>--}}
        {{--<div class="progress progress-micro no-margin">--}}
        {{--<div class="progress-bar progress-bar-success" style="width: 50%;"></div>--}}
        {{--</div>--}}
        {{--</div>--}}
        {{--</li>--}}
        {{--<li class="divider"></li>--}}
        {{--<li>--}}
        {{--<div class="padding-5">--}}
        {{--<p class="txt-color-darken font-sm no-margin">Server Load</p>--}}
        {{--<div class="progress progress-micro no-margin">--}}
        {{--<div class="progress-bar progress-bar-success" style="width: 20%;"></div>--}}
        {{--</div>--}}
        {{--</div>--}}
        {{--</li>--}}
        {{--<li class="divider"></li>--}}
        {{--<li>--}}
        {{--<div class="padding-5">--}}
        {{--<p class="txt-color-darken font-sm no-margin">Memory Load <span class="text-danger">*critical*</span>--}}
        {{--</p>--}}
        {{--<div class="progress progress-micro no-margin">--}}
        {{--<div class="progress-bar progress-bar-danger" style="width: 70%;"></div>--}}
        {{--</div>--}}
        {{--</div>--}}
        {{--</li>--}}
        {{--<li class="divider"></li>--}}
        {{--<li>--}}
        {{--<div class="padding-5">--}}
        {{--<button class="btn btn-block btn-default">refresh</button>--}}
        {{--</div>--}}
        {{--</li>--}}
        {{--</ul>--}}
        {{--</div>--}}
        {{--<!-- end btn-group-->--}}
        {{--</div>--}}
        {{--<!-- end div-->--}}
        {{--</div>--}}
        <!-- end col -->
        </div>
        <!-- end row -->
    </div>
    <!-- END FOOTER -->

    @include('components.shortcut')

    <!--================================================== -->

    <!-- PACE LOADER - turn this on if you want ajax loading to show (caution: uses lots of memory on iDevices)
    <script data-pace-options='{ "restartOnRequestAfter": true }' src="js/plugin/pace/pace.min.js"></script>-->


    <!-- #PLUGINS -->
    <!-- Link to Google CDN's jQuery + jQueryUI; fall back to local -->
    <script src="//ajax.googleapis.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
    <script>
        if (!window.jQuery) {
            document.write('<script src="{!! asset('js/libs/jquery-3.2.1.min.js') !!}"><\/script>');
        }
    </script>

    <script src="//ajax.googleapis.com/ajax/libs/jqueryui/1.12.1/jquery-ui.min.js"></script>
    <script>
        if (!window.jQuery.ui) {
            document.write('<script src="{!! asset('js/libs/jquery-ui.min.js') !!}"><\/script>');
        }
    </script>

    <script src="https://js.pusher.com/7.2/pusher.min.js"></script>

    <!-- IMPORTANT: APP CONFIG -->
    <script src="{!! asset('js/app.config.js') !!}"></script>

    <!-- JS TOUCH : include this plugin for mobile drag / drop touch events-->
    <script src="{!! asset('js/plugin/jquery-touch/jquery.ui.touch-punch.min.js') !!}"></script>

    <!-- BOOTSTRAP JS -->
    <script src="{!! asset('js/bootstrap/bootstrap.min.js') !!}"></script>

    <!-- CUSTOM NOTIFICATION -->
    <script src="{!! asset('js/notification/SmartNotification.min.js') !!}"></script>

    <!-- JARVIS WIDGETS -->
    <script src="{!! asset('js/smartwidgets/jarvis.widget.min.js') !!}"></script>

    <!-- EASY PIE CHARTS -->
    <script src="{!! asset('js/plugin/easy-pie-chart/jquery.easy-pie-chart.min.js') !!}"></script>

    <!-- SPARKLINES -->
    <script src="{!! asset('js/plugin/sparkline/jquery.sparkline.min.js') !!}"></script>

    <!-- JQUERY VALIDATE -->
    <script src="{!! asset('js/plugin/jquery-validate/jquery.validate.min.js') !!}"></script>

    <!-- JQUERY MASKED INPUT -->
    <script src="{!! asset('js/plugin/masked-input/jquery.maskedinput.min.js') !!}"></script>

    <!-- JQUERY SELECT2 INPUT -->
    <script src="{!! asset('js/plugin/select2/select2.min.js') !!}"></script>

    <!-- JQUERY UI + Bootstrap Slider -->
    <script src="{!! asset('js/plugin/bootstrap-slider/bootstrap-slider.min.js') !!}"></script>

    <!-- browser msie issue fix -->
    <script src="{!! asset('js/plugin/msie-fix/jquery.mb.browser.min.js') !!}"></script>

    <!-- FastClick: For mobile devices: you can disable this in app.js -->
    <script src="{!! asset('js/plugin/fastclick/fastclick.min.js') !!}"></script>

    <!--[if IE 8]>
    <h1>Your browser is out of date, please update your browser by going to www.microsoft.com/download</h1>
    <![endif]-->

    <!-- Demo purpose only -->
    {{--<script src="{!! asset('/demo.min.js') !!}"></script>--}}

    <!-- MAIN APP JS FILE -->
    <script src="{!! asset('js/app.min.js') !!}"></script>

    <!-- UTIL FUNCTION JS FILE -->
    <script src="{!! asset('js/utils.js') !!}"></script>

    <!-- ENHANCEMENT PLUGINS : NOT A REQUIREMENT -->
    <!-- Voice command : plugin -->
    <script src="{!! asset('js/speech/voicecommand.min.js') !!}"></script>

    <script src="{!! asset("js/plugin/fontawesome-iconpicker/fontawesome-iconpicker.js") !!}"></script>

    <!-- SmartChat UI : plugin -->
    <script src="{!! asset('js/smart-chat-ui/smart.chat.ui.min.js') !!}"></script>
    <script src="{!! asset('js/smart-chat-ui/smart.chat.manager.min.js') !!}"></script>

    <script src="{!! asset("js/plugin/x-editable/moment.min.js") !!}"></script>
    <script src="{!! asset("js/plugin/x-editable/jquery.mockjax.min.js") !!}"></script>
    <script src="{!! asset("js/plugin/x-editable/x-editable.min.js") !!}"></script>
    <script src="{!! asset("js/plugin/typeahead/typeahead.min.js") !!}"></script>


    <script type="text/javascript" language="javascript" src="https://cdn.datatables.net/1.10.18/js/jquery.dataTables.min.js"></script>
    <script type="text/javascript" language="javascript" src="https://cdn.datatables.net/1.10.18/js/dataTables.bootstrap.min.js"></script>

    <script type="text/javascript" language="javascript" src="https://cdn.datatables.net/responsive/2.2.2/js/dataTables.responsive.min.js"></script>
    <script type="text/javascript" language="javascript" src="https://cdn.datatables.net/buttons/1.5.6/js/dataTables.buttons.min.js"></script>

    <script type="text/javascript" language="javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
    <script type="text/javascript" language="javascript" src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script type="text/javascript" language="javascript" src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script type="text/javascript" language="javascript" src="https://cdn.datatables.net/buttons/1.5.6/js/buttons.html5.min.js"></script>



    <script type="text/javascript" language="javascript" src="https://cdn.datatables.net/buttons/1.5.6/js/buttons.colVis.min.js"></script>
    <script type="text/javascript" language="javascript" src="https://cdn.datatables.net/buttons/1.5.6/js/buttons.flash.min.js"></script>

    <script type="text/javascript" language="javascript" src="https://cdn.datatables.net/buttons/1.5.6/js/buttons.print.min.js"></script>


    <script src="{!! asset("js/plugin/datatables/datetime.js") !!}"></script>
    
    <script src="{!! asset("js/functions.js") !!}"></script>

    <script src="{!! asset("js/fn.js") !!}"></script>

    <script src="{!! asset('js/sweetalert2-11_26_3/sweetalert2.all.min.js') !!}"></script>

    <script>
        $(document).ready(function () {

            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });


            @if(isset($exito))
            $.smallBox({
                title: "Exito",
                content: "<i class='fa fa-clock-o'></i> <i>Contraseña Actualizada con exito</i>",
                color: "rgba(14,197,19,0.98)",
                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                timeout: 4000
            });
            @endif


        });
    </script>
    </body>
@endsection
