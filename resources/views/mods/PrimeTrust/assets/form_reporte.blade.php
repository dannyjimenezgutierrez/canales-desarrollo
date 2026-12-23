<style>
    .star{
        color: #FB404B;
    }
</style>

<div class="modal-header">
    <h3 class="modal-title">{{ $title }}</h3>
</div>
<div class="modal-body">
    <form id="interna" action="" method="POST">
        <div class="row">

            <div class="col-md-4">
            </div>

            <div class="col-md-4">
                <label for="fecha">Fecha de reporte</label>
                <input type="date" class="form-control" name="fecha" id="fecha">
            </div>

            <div class="col-md-4">
            </div>

        </div>

    </form>

</div>
<div class="modal-footer">
    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>
    <button type="button" class="btn btn-success" id="cmdSave">
        <i class="fa fa-check"></i>
        Crear
    </button>
</div>

<script>
    pageSetUp();

    $('#cmdSave').on('click',function (e){

        var fecha = $('#fecha').val();

        if (fecha) {
            window.open("{!! route('Prime_trust.reporte_asset') !!}/" + fecha);
            mod.modal.modal('hide')
        }else{
            $.smallBox({
                title: "Error",
                content: "<i class='fa fa-clock-o'></i> <i>No ha seleccionado una fecha</i>",
                color: "#C46A69",
                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                timeout: 4000
            });
        }
    })

    var pagefunction = function () {

        $("#interna").validate({

            // Rules for form validation
            rules: {
                monto:{
                    min:0.01
                }
            },
            // messages:{
            //     usuario:'Ingrese un usuario',
            //     cartera:'Ingrese un número de cartera',
            //     monto:{
            //         required:'Ingrese un monto valido',
            //         min:'Ingrese un monto mayor a 0'
            //     },
            //     descripcion:'Ingrese una descripción',
            //     nombreBenef:'Ingrese el nombre del Beneficiario',
            //     numeroCuentaBenef:'Ingrese el número de cuenta del beneficiario',
            //     tran_benef_country:'Ingrese el país del beneficiario',
            //     direccionBenef:'Ingrese la dirección del beneficiario'
            // },
            // Ajax form submition
            submitHandler: function (form) {

                $(form).ajaxSubmit({
                    success: function (resp) {
                        if (resp.ok) {
                            $("#remoteModal").modal("hide");
                            $.smallBox({
                                title: "Exito",
                                content: "<i class='fa fa-clock-o'></i> <i> Transferencia creada exitosamente</i>",
                                color: "#37c441",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                            mod.table.ajax.reload();
                        }
                        else{
                            $.smallBox({
                                title: "Error",
                                content: "<i class='fa fa-clock-o'></i> <i>" + resp.message + "...</i>",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }
                    },
                    error: function (data) {

                        $.smallBox({
                            title: "Error",
                            content: "<i class='fa fa-clock-o'></i> <i>" + resp.message + "...</i>",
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
    }

    // Load form valisation dependency
    loadScript("js/plugin/jquery-form/jquery-form.min.js", pagefunction);

    pagefunction();
</script>
