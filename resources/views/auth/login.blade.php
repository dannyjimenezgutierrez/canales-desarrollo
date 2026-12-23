@extends('layouts.app')

@section('htmlid') id="extr-page" @endsection

@section('content')
    <body class="animated fadeInDown">

    <header id="header">

        <div id="logo-group">
            <span id="logo">  </span>
        </div>

        {{--<span id="extr-page-header-space"> <span class="hidden-mobile hidden-xs">{!! __('Necesita una cuenta') !!}</span> <a--}}
                {{--href="{!! url('register') !!}" class="btn btn-danger">{!! __('Crear una cuenta') !!}</a> </span>--}}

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
                        <form method="POST" action="{{ route('login') }}" id="login-form"
                              class="smart-form client-form">

                            @csrf

                            <header>
                                {!! __('Acceso al sistema') !!}
                            </header>

                            <fieldset>

                                <section>
                                    <label class="label">{!! __('Correo') !!}</label>
                                    <label class="input"> <i class="icon-append fa fa-user"></i>
                                        <input type="email" name="email">
                                        <b class="tooltip tooltip-top-right"><i
                                                class="fa fa-user txt-color-teal"></i> {!! __('Por favor, introduzca la dirección de correo electrónico / nombre de usuario') !!}
                                        </b></label>
                                    @if ($errors->has('email'))
                                        <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('email') }}</strong>
                                    </span>
                                    @endif
                                </section>

                                <section>
                                    <label class="label">{!! __('Clave de acceso') !!}</label>
                                    <label class="input"> <i class="icon-append fa fa-lock"></i>
                                        <input type="password" name="password">
                                        <b class="tooltip tooltip-top-right"><i class="fa fa-lock txt-color-teal"></i>
                                            {!! __('Ingresa tu contraseña') !!}</b> </label>
                                    {{--@if (Route::has('password.request'))--}}
                                        {{--<div class="note">--}}
                                            {{--<a href="{{ route('password.request') }}">{!! __('Olvido su clave') !!}</a>--}}
                                        {{--</div>--}}

                                    {{--@endif--}}

                                    @if ($errors->has('password'))
                                        <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('password') }}</strong>
                                    </span>
                                    @endif
                                </section>

                                {{--<section>--}}
                                    {{--<label class="checkbox">--}}
                                        {{--<input type="checkbox" name="remember" checked="">--}}
                                        {{--<i></i>{!! __('Mantenerme conectado') !!}</label>--}}
                                {{--</section>--}}
                            </fieldset>
                            <footer>
                                <button type="submit" class="btn btn-primary">
                                    {!! __('Ingresar') !!}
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
        runAllForms();

        $(function () {
            // Validation
            $("#login-form").validate({
                // Rules for form validation
                rules: {
                    email: {
                        required: true,
                        email: true
                    },
                    password: {
                        required: true,
                        minlength: 3,
                        maxlength: 20
                    }
                },

                // Messages for form validation
                messages: {
                    email: {
                        required: 'Por favor, introduzca su dirección de correo electrónico',
                        email: 'Por favor, introduce una dirección de correo electrónico válida'
                    },
                    password: {
                        required: 'Por favor, introduzca su contraseña'
                    }
                },

                // Do not change code below
                errorPlacement: function (error, element) {
                    error.insertAfter(element.parent());
                }
            });
        });
    </script>

    </body>
@endsection
@section('content-2')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">{{ __('Login') }}</div>

                    <div class="card-body">
                        <form method="POST" action="{{ route('login') }}">
                            @csrf

                            <div class="form-group row">
                                <label for="email"
                                       class="col-md-4 col-form-label text-md-right">{{ __('E-Mail Address') }}</label>

                                <div class="col-md-6">
                                    <input id="email" type="email"
                                           class="form-control{{ $errors->has('email') ? ' is-invalid' : '' }}"
                                           name="email" value="{{ old('email') }}" required autofocus>

                                    @if ($errors->has('email'))
                                        <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('email') }}</strong>
                                    </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group row">
                                <label for="password"
                                       class="col-md-4 col-form-label text-md-right">{{ __('Password') }}</label>

                                <div class="col-md-6">
                                    <input id="password" type="password"
                                           class="form-control{{ $errors->has('password') ? ' is-invalid' : '' }}"
                                           name="password" required>

                                    @if ($errors->has('password'))
                                        <span class="invalid-feedback" role="alert">
                                        <strong>{{ $errors->first('password') }}</strong>
                                    </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group row">
                                <div class="col-md-6 offset-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="remember"
                                               id="remember" {{ old('remember') ? 'checked' : '' }}>

                                        <label class="form-check-label" for="remember">
                                            {{ __('Remember Me') }}
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group row mb-0">
                                <div class="col-md-8 offset-md-4">
                                    <button type="submit" class="btn btn-primary">
                                        {{ __('Login') }}
                                    </button>

                                    @if (Route::has('password.request'))
                                        <a class="btn btn-link" href="{{ route('password.request') }}">
                                            {{ __('Forgot Your Password?') }}
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
