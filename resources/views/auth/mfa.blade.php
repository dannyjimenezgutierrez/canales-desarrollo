@extends('layouts.app')

@section('htmlid') id="extr-page" @endsection

@section('content')
    <body class="animated fadeInDown">

    <header id="header">
        <div id="logo-group">
            <span id="logo">  </span>
        </div>
    </header>

    <div id="main" role="main">
        <div id="content" class="container">
            <div class="row">
                <div class="col-xs-12 col-sm-12 col-md-6 col-lg-7 hidden-xs hidden-sm">
                    <img src="{!! asset('img/compasslogo.png') !!}" alt="">
                </div>
                <div class="col-xs-12 col-sm-12 col-md-6 col-lg-5">
                    <div class="well no-padding">
                        @if($mode === 'recovery')
                            <form method="POST" action="{{ route('mfa.continue') }}" id="mfa-form" class="smart-form client-form">
                                @csrf
                                <header>Guarde las frases de recuperación</header>
                                <fieldset>
                                    <section class="mfa-copy">
                                        <p>
                                            Estas frases no inician sesión. Si pierde el teléfono, llame a atención al cliente
                                            y díctelas en este orden. No las envíe por correo ni por mensaje.
                                            No se volverán a mostrar. Si cancela, tendrá que escanear el código otra vez.
                                        </p>
                                        <ol class="mfa-codes">
                                            @foreach($phrases as $phrase)
                                                <li><code>{{ $phrase }}</code></li>
                                            @endforeach
                                        </ol>
                                    </section>
                                </fieldset>
                                <footer>
                                    <button type="submit" class="btn btn-primary">Ya los guardé, continuar</button>
                                    <button type="submit" class="btn btn-default" formaction="{{ route('mfa.cancel') }}">Cancelar</button>
                                </footer>
                            </form>
                        @else
                            <form method="POST" action="{{ $mode === 'enroll' ? route('mfa.enroll') : route('mfa.verify') }}" id="mfa-form" class="smart-form client-form">
                                @csrf
                                <header>
                                    @if($mode === 'enroll')
                                        Active la verificación en dos pasos
                                    @else
                                        Código de verificación
                                    @endif
                                </header>
                                <fieldset>
                                    <section class="mfa-copy">
                                        <label class="label">{{ $email }}</label>
                                    </section>

                                    @if($mode === 'enroll')
                                        <section class="mfa-copy">
                                            <p>
                                                En Microsoft Authenticator elija <strong>Agregar cuenta</strong> y luego
                                                <strong>Otra cuenta</strong>. Escanee el código o escriba la clave.
                                                Ingrese el código que se ve ahora y, cuando cambie, el siguiente.
                                            </p>
                                            <div class="mfa-qr">{!! $qr !!}</div>
                                            <p class="mfa-secret">{{ $secret }}</p>
                                        </section>
                                        <section>
                                            <label class="label">Código actual</label>
                                            <label class="input">
                                                <i class="icon-append fa fa-lock"></i>
                                                <input type="text" name="otp" inputmode="numeric" autocomplete="one-time-code" autofocus required maxlength="6">
                                            </label>
                                            @if ($errors->has('otp'))
                                                <span class="invalid-feedback" role="alert">
                                                    <strong>{{ $errors->first('otp') }}</strong>
                                                </span>
                                            @endif
                                        </section>
                                        <section>
                                            <label class="label">Siguiente código</label>
                                            <label class="input">
                                                <i class="icon-append fa fa-lock"></i>
                                                <input type="text" name="otp_next" inputmode="numeric" autocomplete="one-time-code" required maxlength="6">
                                            </label>
                                            @if ($errors->has('otp_next'))
                                                <span class="invalid-feedback" role="alert">
                                                    <strong>{{ $errors->first('otp_next') }}</strong>
                                                </span>
                                            @endif
                                        </section>
                                    @else
                                        <section class="mfa-copy">
                                            <p>Abra Microsoft Authenticator e ingrese el código de 6 dígitos.</p>
                                        </section>
                                        <section>
                                            <label class="label">Código</label>
                                            <label class="input">
                                                <i class="icon-append fa fa-lock"></i>
                                                <input type="text" name="otp" inputmode="numeric" autocomplete="one-time-code" autofocus required maxlength="6">
                                            </label>
                                            @if ($errors->has('otp'))
                                                <span class="invalid-feedback" role="alert">
                                                    <strong>{{ $errors->first('otp') }}</strong>
                                                </span>
                                            @endif
                                        </section>
                                    @endif
                                </fieldset>
                                <footer>
                                    <button type="submit" class="btn btn-primary">Verificar</button>
                                    <button type="submit" class="btn btn-default" formaction="{{ route('mfa.cancel') }}">Cancelar</button>
                                </footer>
                            </form>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <style>
        .mfa-copy,
        .mfa-copy p,
        .mfa-copy .label {
            text-align: center;
        }
        .mfa-qr {
            background: #fff;
            display: inline-block;
            padding: 8px;
            margin: 12px auto;
        }
        .mfa-qr svg {
            display: block;
            width: 180px;
            height: 180px;
        }
        .mfa-secret {
            font-family: monospace;
            letter-spacing: 1px;
            font-size: 16px;
            margin-top: 8px;
            text-align: center;
        }
        .mfa-codes {
            text-align: center;
            list-style-position: inside;
            padding-left: 0;
        }
        .mfa-codes li {
            font-size: 16px;
            margin-bottom: 4px;
        }
    </style>

    </body>
@endsection
