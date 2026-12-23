<div class="modal-header">
    <button type="button" class="close text-danger" data-dismiss="modal" aria-hidden="true">
        ×
    </button>
    <h4 class="modal-title">{!! $title !!} <span class="pull-right">Transferencia numero: {!! $id !!}</span></h4>
</div>
<div class="modal-body">

    <form id="formulario" action="" class="smart-form" novalidate="novalidate">

        <header>
            Transfer Request
        </header>
        <fieldset>

            <div class="row">

                <section class="col col-4 ">
                    <label class="label" for="tran_moneda">Currency</label>
                    <label class="input">
                        <input name="tran_moneda" id="tran_moneda" style="resize: none; "
                               value="{!! (isset($item->tran_moneda)?$item->tran_moneda:'') !!}">
                    </label>
                </section>

                <section class="col col-4 ">
                    <label class="label" for="tran_monto">Amount</label>
                    <label class="input">
                        <input type="text" name="tran_monto" id="tran_monto"
                               value="{!! (isset($item->tran_monto)?number_format($item->tran_monto, 2,'.',''):'') !!}">
                    </label>
                </section>

                <section class="col col-4 ">
                    <label class="label" for="monto_letra">Amount in lettler</label>
                    <label class="input">
                        <input required type="text" name="monto_letra" id="monto_letra" value="{!! $montoLetra !!}">
                    </label>
                </section>


            </div>
        </fieldset>

        <header>
            Final Beneficiary
        </header>

        <fieldset>
            <div class="row">
                <section class="col col-4 ">
                    <label class="label">Beneficiary name</label>
                    <label class="input">
                        <input type="text" name="tran_benef_nomb" id="tran_benef_nomb"
                               value="{!! (isset($item->tran_benef_nomb)?$item->tran_benef_nomb:'') !!}">

                    </label>
                </section>
                <section class="col col-4 ">
                    <label class="label"> Physical addres</label>
                    <label class="textarea">
                    <textarea name="tran_benef_dir" id="tran_benef_dir" style="resize: none; "
                              maxlength="170">{!! (isset($item->tran_benef_dir)?$item->tran_benef_dir:'') !!}</textarea>
                    </label>
                </section>
                <section class="col col-4 ">
                    <label class="label">Account number</label>
                    <label class="input">
                        <input type="text" name="tran_benef_cta" id="tran_benef_cta"
                               value="{!! (isset($item->tran_benef_cta)?$item->tran_benef_cta:'') !!}">

                    </label>
                </section>
            </div>

            <div class="row">
                <section class="col col-4 ">
                    <label class="label">Payment Description</label>
                    <label class="input">
                        <input type="text" name="tran_prop_otros" id="tran_prop_otros"
                               value="{!! (isset($item->tran_prop_otros)?$item->tran_prop_otros:'') !!}">
                    </label>
                </section>


                <section class="col col-4 ">
                    <label class="label">Originator</label>
                    <label class="input">
                        <input type="text" name="originator" id="originator"
                               value="{!! (isset($cln->per_sncorto)?$cln->per_sncorto:'') !!}">
                    </label>
                </section>


            </div>
        </fieldset>

        <header>Beneficiary Bank</header>
        <fieldset>

            <div class="row">
                <section class="col col-4 ">
                    <label class="label">Name bank</label>
                    <label class="input">
                        <input type="text" name="tran_bco1_nomb" id="tran_bco1_nomb"
                               value="{!! (isset($item->tran_bco1_nomb)?$item->tran_bco1_nomb:'') !!}"/>
                    </label>
                </section>

                <section class="col col-4 ">
                    <label class="label">SWIFT code</label>
                    <label class="input">
                        <input type="text" name="tran_bco1_swift" id="tran_bco1_swift"
                               value="{!! (isset($item->tran_bco1_swift)?$item->tran_bco1_swift:'') !!}"/>
                    </label>
                </section>

                <section class="col col-4 ">
                    <label class="label">ABA code</label>
                    <label class="input">
                        <input type="text" name="tran_bco1_aba" id="tran_bco1_aba"
                               value="{!! (isset($item->tran_bco1_aba)?$item->tran_bco1_aba:'') !!}"/>
                    </label>
                </section>

            </div>

            <div class="row">
                <section class="col col-6 ">
                    <label class="label">Physical Adress Bank</label>
                    <label class="textarea">
                    <textarea name="tran_bco1_dir" id="tran_bco1_dir" style="resize: none; "
                              maxlength="170">{!! (isset($item->tran_bco1_dir)?$item->tran_bco1_dir:'') !!}</textarea>
                    </label>
                </section>

                <section class="col col-6 ">
                    <label class="label">IBAN NUMBER</label>
                    <label class="input">
                        <input name="tran_bco1_iban" id="tran_bco1_iban"
                               value="{!! (isset($item->tran_bco1_iban)?$item->tran_bco1_iban:'') !!}"/>
                    </label>
                </section>

            </div>
        </fieldset>

        <header>Intermediary Bank</header>
        <fieldset>

            <div class="row">
                <section class="col col-4 ">
                    <label class="label">Name </label>
                    <label class="input">
                        <input type="text" name="tran_bco2_nomb" id="tran_bco2_nomb"
                               value="{!!(isset( $item->tran_bco2_nomb)? $item->tran_bco2_nomb:'') !!}"/>
                    </label>
                </section>

                <section class="col col-4 ">
                    <label class="label">Physical Adress </label>
                    <label class="input">
                        <input type="text" class="form-control" name="tran_bco2_dir" maxlength="170" id="tran_bco2_dir"
                               value="{!! (isset($item->tran_bco2_dir)?$item->tran_bco2_dir:'') !!}"/>
                    </label>
                </section>

                <section class="col col-4 ">
                    <label class="label">SWIFT</label>
                    <label class="input">
                        <input type="text" name="tran_bco2_swift" id="tran_bco2_swift"
                               value="{!! (isset($item->tran_bco2_swift)?$item->tran_bco2_swift:'') !!}"/>
                    </label>
                </section>

            </div>

            <div class="row">

                <section class="col col-4 ">
                    <label class="label">ABA </label>
                    <label class="input">
                        <input type="text" name="tran_bco2_aba" id="tran_bco2_aba"
                               value="{!! (isset($item->tran_bco2_aba)?$item->tran_bco2_aba:'') !!}"/>
                    </label>
                </section>

            </div>
        </fieldset>

    </form>


</div>
<div class="modal-footer">

    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>

    <button type="button" class="btn btn-success" id="CreatePdf">
        <i class="fa fa-check-circle" aria-hidden="true"></i>
        Crear PDF
    </button>
</div>

<script>
    // Load form valisation dependency

    pageSetUp();

    var pagefunction = function () {

        var errorClass = 'invalid';
        var errorElement = 'em';

        $('#tran_monto, #tran_bco1_cta, #tran_bco2_aba, #tran_bco1_aba ').on('input', function () {
            this.value = this.value.replace(/[^0-9 .]/g, '');
        });

        $('#monto_letra').on('input', function () {
            this.value = this.value.replace(/[^A-Za-zÑñ ]/g, '');
        });

        $("#CreatePdf").on("click", function () {
            $("form#formulario").submit();
        });

        // Registration validation script
        $("form#formulario").validate({
            // Rules for form validation
            rules: {},
            // Ajax form submition
            submitHandler: function (form) {

                var c = false;
                data = '';

                var cmp = $('input, textarea');

                for (const cmpKey of cmp) {

                    if (cmpKey.value != '') {

                        if (!c) {
                            data += cmpKey.name + '=' + cmpKey.value;
                        } else {
                            data += '&' + cmpKey.name + '=' + cmpKey.value;
                        }
                        c = true;
                    }
                }
                window.open("transferencias/{{ $id }}/wire_request?" + data);
            },
            // Do not change code below
            errorPlacement: function (error, element) {
                error.insertAfter(element.parent());
            },
            errorClass		: errorClass,
            errorElement	: errorElement,
            highlight: function(element) {
                $(element).parent().removeClass('state-success').addClass("state-error");
                $(element).removeClass('valid');
            },
            unhighlight: function(element) {
                $(element).parent().removeClass("state-error").addClass('state-success');
                $(element).addClass('valid');
            },
            // Rules for form validation
        });

    };

    // Load form valisation dependency
    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);

</script>

