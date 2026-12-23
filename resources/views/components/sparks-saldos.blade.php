<div class="col-xs-12 col-sm-5 col-md-5 col-lg-8">
    <ul id="sparks" class="">

        @foreach($saldos as $k => $data)
            @if($data->saldo > 0)
                <li class="sparks-info">
                    <h5> {!! $data->moneda !!} <span
                            class="txt-color-blue">{!! number_format($data->saldo, 2) !!}</span></h5>
                </li>
            @endif
        @endforeach
    </ul>
</div>
