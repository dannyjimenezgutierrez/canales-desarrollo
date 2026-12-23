<style>
    .star {
        color: #FB404B;
    }
</style>
<div class="modal-header">
    <h3 class="modal-title">{!! $title !!}</h3>
</div>
<div class="modal-body">

    <form id="documentos" method="POST" action="{!! route('Prime_trustContactos.upload_documents') !!}">
        @csrf
        <div class="row">
            @if($userPrime->contact_type == 'company')
                <div class="col-md-3">
                    @include('components.form.prime_trust.select', ['label' => 'Documento para', 'name' => 'file_to', 'required' => true, 'data' =>['Cliente'=>'company','Contacto Relacionado'=>'contacto'],'selected'=>'contacto'])
                </div>
            @else
                <input hidden value="contacto" id="file_to" name="file_to">
            @endif
            <div class="col-md-{{$userPrime->contact_type == 'company' ? 3 : 4}}">
                @include('components.form.prime_trust.select', ['label' => 'Tipo de documento', 'name' => 'document_type', 'required' => true, 'data' =>$types,'placeholder'=>'Seleccione una opción'])
            </div>
            <div class="col-md-{{$userPrime->contact_type == 'company' ? 3 : 4}}">
                @include('components.form.prime_trust.input', ['date_format' =>'yy-mm-dd' , 'class'=>'datepicker', 'label' => 'Fecha de expiracion', 'name' => 'expires_on', 'required' => false])
            </div>
            <div class="col-md-{{$userPrime->contact_type == 'company' ? 3 : 4}}">
                @include('components.form.prime_trust.select', ['label' => 'Pais Origen del Documento', 'name' => 'file_country', 'required' => true, 'data' =>$countries,'placeholder'=>'Escoja un país'])
            </div>
                <div class="col-md-12 p-2 m-2">
                    <span class=" documento" style="color: #ecc813;" hidden><strong>ATENCION: Para este tipo archivo  debe contener la cara <bold>Interior</bold> y <bold>Posterior</bold> del documento seleccionado</strong> </span>
                </div>

        </div>

        <div class="row" style="margin-top: 15px">
            @if($userPrime->contact_type == 'company')
                <div id="relatedContactsContainer" class="col-md-4">
                    @include('components.form.prime_trust.select', ['label' => 'Contacto Relacionado', 'name' => 'id_contact_related',  'data' =>$relatedContacts,'placeholder'=>'Escoja un contacto'])
                </div>
            @endif
            <div id="otherContainer" class="col-md-4" hidden>
                @include('components.form.prime_trust.input', ['label' => 'Tipo de Docuento', 'name' => 'other_type'])
            </div>
        </div>

        <div class="row" style="margin-top: 15px">
            <div class="col-md-6">
                <label for="document_1" id="label_doc1">Documento</label>
                <input type="file" name="document_1" class="form-control" accept="application/pdf, image/*" required>
            </div>
            <div class="col-md-6" id="cont_doc2" hidden>
                <label for="document_2">Parte Trasera</label>
                <input type="file" name="document_2" id="document_2" accept="application/pdf, image/*" class="form-control">
            </div>
        </div>

        <div class="row" style="margin-top: 15px">

            <div class="col-md-4">
                <label for="sms_phone_number">El Documento posee la foto del contacto?</label>
                <div>
                    <input class="ml-4" type="checkbox" name="identity_photo" id="identity_photo"
                           style="width: 21px; height: 21px; margin-left: 52px" value="1">
                </div>
            </div>
            <div class="col-md-4">
                <label for="document_1">El Documento posee la direccion del contacto?</label>
                <div>
                    <input class="ml-4" type="checkbox" name="proof_of_address" id="proof_of_address"
                           style="width: 21px; height: 21px; margin-left: 52px" value="1">
                </div>
            </div>
        </div>



        <input type="text" hidden value="{!! $id !!}" name="id">

    </form>


</div>
<div class="modal-footer">
    <button type="button" class="btn btn-danger" id="cerrar">
        <i class="fa fa-arrow-left"></i>
        Atrás
    </button>
    <button type="submit" class="btn btn-primary" id="cmdExe">
        <i class="fa fa-save"></i>
        Guardar
    </button>
</div>

<script>

    pageSetUp();

    var pagefunction = function () {

        $('#other_type').prop("required", false);

        $('#file_to').on('change',function (){
            var data = $(this).val();
            var documentos = []
            if (data == 'contacto'){
                documentos.push(['Licencia de Conducir','drivers_license'])
                documentos.push(['Identificacion Emitida por Pais','government_id'])
                documentos.push(['Pasaporte','passport'])
                @if($userPrime->contact_type == 'company')
                    $('#relatedContactsContainer').attr('hidden', false);
                @endif
            }

            if (data != 'contacto'){
                @if($userPrime->contact_type == 'company')
                    $('#relatedContactsContainer').attr('hidden', true);
                @endif
            }

            documentos.push(['Permiso de Residencia','residence_permit'] )
            documentos.push(['Factura de servicios publicos','utility_bill'])
            documentos.push(['Otro','other'])



            var selector = $('#document_type')
            selector.empty()
            selector.append('<option value=null disabled selected>Seleccione una opción</option>')
            for (var i = 0 ; i < documentos.length ; i++){
                selector.append('<option value="' + documentos[i][1] + '">'+ documentos[i][0]+'</option>')
            }
            $('#cont_doc2').attr('hidden', true);
            $('#document_2').prop("required",true);
            $('#other_type').prop("required", false);
            $('#otherContainer').attr('hidden', false)


        })

        $("#cmdExe").on('click', function () {
            $("form#documentos").submit();
        });

        $("#cerrar").on('click',function (){
            loadURL("{!! route('Prime_trustContactos.check_documento') !!}/{!! $id !!}" , mod.modal_content);
        })

        $('#document_type').change(function (){
            var valor = $('#document_type').val();
            if(valor === 'drivers_license' || valor === 'government_id'){
                $('#label_doc1').text('Parte Frontal')
                $('#cont_doc2').attr('hidden', false);
                $('#document_2').prop("required",true);
                $('#other_type').prop("required", false);
                $('#otherContainer').attr('hidden', true)
            }
            else{
                if (valor == 'other' && $('#file_to').val() == 'contacto'){
                    $('#other_type').prop('require',true)
                    $('#otherContainer').attr('hidden', false)
                }
                if (valor != 'other' ){
                    $('#other_type').prop("required", false);
                    $('#otherContainer').attr('hidden', true)
                }
                $('#label_doc1').text('Documento')
                $('#cont_doc2').attr('hidden', true);
                $('#document_2').prop("required", false);
            }

        });

        // Registration validation script
        $("form#documentos").validate({
            // Rules for form validation
            rules: {},
            // Ajax form submition
            submitHandler: function (form) {

                $('.modal-footer').attr('hidden', true)
                $(form).ajaxSubmit({
                    success: function (resp) {
                        if (resp.ok) {
                            $.smallBox({
                                title: "Exito",
                                content: "<i class='fa fa-clock-o'></i> <i> Archivo Subido correctamente</i>",
                                color: "#37c441",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                            loadURL("{!! route('Prime_trustContactos.check_documento') !!}/{!! $id !!}" , mod.modal_content);
                        }
                        else{
                            $('.modal-footer').attr('hidden', false)
                            $.smallBox({
                                title: "Error",
                                content: "<i class='fa fa-clock-o'></i> <i> "+ resp.message + "</i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }
                    },
                    error: function (data) {

                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>" + data.message + "...</i>",
                            color: "#C46A69",
                            iconSmall: "fa fa-times fa-2x fadeInRight animated",
                            timeout: 4000
                        });

                    }
                });
            },
            // Do not change code below
            errorPlacement: function (error, element) {
                error.insertAfter(element);
            }
        });
    };

    // Load form valisation dependency
    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);


</script>
