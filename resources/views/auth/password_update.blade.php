@extends('layouts.app')

@section('htmlid')
    id="extr-page"
@endsection

@section('content')
    <body class="animated fadeInDown">

    <header id="header">

        <div id="logo-group">
            <span id="logo">  </span>
        </div>

    </header>

    <div id="main" role="main">

        <!-- MAIN CONTENT -->
        <div id="content" class="container">

            <div class="row">
                <div class="col-xs-12 col-sm-12 col-md-7 col-lg-8 hidden-xs hidden-sm">
                    <img src="{!! asset('img/compasslogo.png') !!}" alt="">
                    <div class="">
                        <div class="pull-left login-desc-box-l">
                            <h4 class="paragraph-header txt-color-white"></h4>
                        </div>
                    </div>

                </div>
                <div class="col-xs-12 col-sm-12 col-md-5 col-lg-4">
                    <div class="well no-padding">
                        <form method="POST" action="{{ isset($action) ? $action : route('password_update') }}" id="login-form"
                              class="smart-form client-form">

                            @csrf

                            <header>
                                {!! __('Contraseña Expirada, Actualizar Contraseña') !!}
                            </header>

                            <fieldset>

                                <section>
                                    <label class="label">{!! __('Clave de Anterior') !!}</label>
                                    <label class="input"> <i class="icon-append fa fa-lock"></i>
                                        <input type="password" name="password">
                                        <b class="tooltip tooltip-top-right"><i class="fa fa-lock txt-color-teal"></i>
                                            {!! __('Ingresa tu contraseña anterior') !!}</b> </label>

                                    @if ($errors)
                                        <span class="invalid-feedback" role="alert">
                                        <strong class="text'danger">Contraseña anterior Invalida</strong>
                                    </span>
                                    @endif
                                </section>

                                <section>
                                    <label class="label">{!! __('Nueva clave de acceso') !!}</label>
                                    <label class="input"> <i class="icon-append fa fa-lock"></i>
                                        <input type="password" name="passwordNew">
                                        <b class="tooltip tooltip-top-right"><i class="fa fa-lock txt-color-teal"></i>
                                            {!! __('Ingresa tu nueva contraseña') !!}</b> </label>

                                    @if(isset($pass))
                                        <span class="invalid-feedback" role="alert">
                                        <strong class="text'danger">Las contraseñas no son iguales</strong>
                                    </span>
                                    @endif
                                </section>
                                <section>
                                    <label class="label">{!! __('Repita clave de acceso') !!}</label>
                                    <label class="input"> <i class="icon-append fa fa-lock"></i>
                                        <input type="password" name="passwordNewAgain">
                                        <b class="tooltip tooltip-top-right"><i class="fa fa-lock txt-color-teal"></i>
                                            {!! __('Ingresa tu nueva contraseña') !!}</b> </label>

                                    @if(isset($pass))
                                    <span class="invalid-feedback" role="alert">
                                        <strong class="text'danger">Las contraseñas no son iguales</strong>
                                    </span>
                                    @endif
                                </section>

                            </fieldset>
                            <footer>
                                <button type="submit" class="btn btn-primary">
                                    {!! __('Actualizar') !!}
                                </button>
                            </footer>
                        </form>

                    </div>

                </div>
            </div>
        </div>

    </div>

    <!--================================================== -->

    <!-- PACE LOADER - turn this on if you want ajax loading to show (caution: uses lots of memory on iDevices)-->
    <script src="{!! asset('js/plugin/pace/pace.min.js') !!}"></script>

    <!-- Link to Google CDN's jQuery + jQueryUI; fall back to local -->
    <script src="//ajax.googleapis.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
    <script> if (!window.jQuery) {
            document.write('<script src="{!! asset('js/libs/jquery-3.2.1.min.js') !!}"><\/script>');
        } </script>

    <script src="//ajax.googleapis.com/ajax/libs/jqueryui/1.12.1/jquery-ui.min.js"></script>
    <script> if (!window.jQuery.ui) {
            document.write('<script src="{!! asset('js/libs/jquery-ui.min.js') !!}"><\/script>');
        } </script>

    <!-- IMPORTANT: APP CONFIG -->
    <script src="{!! asset('js/app.config.js') !!}"></script>

    <!-- JS TOUCH : include this plugin for mobile drag / drop touch events
    <script src="{!! asset('js/plugin/jquery-touch/jquery.ui.touch-punch.min.js') !!}"></script> -->

    <!-- BOOTSTRAP JS -->
    <script src="{!! asset('js/bootstrap/bootstrap.min.js') !!}"></script>

    <!-- JQUERY VALIDATE -->
    <script src="{!! asset('js/plugin/jquery-validate/jquery.validate.min.js') !!}"></script>

    <!-- JQUERY MASKED INPUT -->
    <script src="{!! asset('js/plugin/masked-input/jquery.maskedinput.min.js') !!}"></script>

    <!--[if IE 8]>

    <h1>Su navegador no está actualizado, actualícelo en www.microsoft.com/download</h1>

    <![endif]-->

    <!-- MAIN APP JS FILE -->
    <script src="{!! asset('js/app.min.js') !!}"></script>

    <script>

    </script>

    </body>
@endsection

