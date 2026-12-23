<style>
    .imagen {
        width: 100%;
        padding: 50px;
    }
    #back{
        background: #fff;
        background-image: url("../img/bg/1456.jpg");
        margin: 0;
        background-position: center;
        background-size: cover;
        padding: 0;
        padding-bottom: 52px;
        min-height: 700px;
        position: relative;
    }
</style>

    @if($noti != null)
        <div class="row">
            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-8 ">
                <h1 class="d-flex justify-content-between "><i class="fa-fw fa fa-home"></i>
                    <span>Bienvenido {!! $user->nombre !!} {!! $user->apellido !!}</span>
                </h1>
            </div>
            <div class=" col-sm-6 col-md-6 col-lg-4 text-md-right text-right hidden-xs hidden-sm">
                <h3 class="">
                    <span><b>{!! $date !!}</b></span>
                </h3>
            </div>

        </div>

        <div class="row" >
            <img src="{!! $noti->file_name !!}" alt="imagen" class="img-fluid imagen" style="" >
        </div>

    @else
        <div class="row">
            <div class="col-xs-12 col-sm-6 col-md-6 col-lg-8 ">
                <h1 class="d-flex justify-content-between "><i class="fa-fw fa fa-home"></i>
                    <span>Bienvenido {!! $user->nombre !!} {!! $user->apellido !!}</span>
                </h1>
            </div>
            <div class=" col-sm-6 col-md-6 col-lg-4 text-md-right text-right hidden-xs hidden-sm">
                <h3 class="">
                    <span><b>{!! $date !!}</b></span>
                </h3>
            </div>

        </div>
        <div id="back" class="container-fluid">

                <div class="col-xs-12 col-sm-12 col-md-7 col-lg-8 hidden-xs hidden-sm">
                    <img src="{!! asset('img/compasslogo.png') !!}"  alt="" >
                    <div class="">
                        <div class="pull-left login-desc-box-l">
                            <h4 class="paragraph-header txt-color-white"></h4>
                        </div>
                    </div>

                </div>
        </div>
    @endif
