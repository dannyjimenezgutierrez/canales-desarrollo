<table class="table">

    <thead>
    <tr>
        <th>Tipo de producto</th>
        <td>Creditos</td>
        <td>Debitos</td>
        <td>Saldo</td>
    </tr>
    </thead>

    <tbody>
    @foreach($saldos as $saldo)
        <tr>
            <td>{!! \App\Models\Productos::where('cproducto',$saldo->producto)->where('fhasta', \App\Extentions\Utils::FNCFHASTA())->first()->descripcion !!}</td>
            <td class="text-right txt-color-red">{!! number_format($saldo->creditos, 2) !!}</td>
            <td class="text-right txt-color-greenDark">{!! number_format($saldo->debitos,2) !!}</td>
            @if($saldo->saldo < 0)
                <td class="text-right txt-color-red ">{!! number_format($saldo->saldo, 2) !!}</td>
            @else
                <td class="text-right txt-color-greenDark">{!! number_format($saldo->saldo, 2) !!}</td>
            @endif
        </tr>
    @endforeach
    </tbody>

</table>
