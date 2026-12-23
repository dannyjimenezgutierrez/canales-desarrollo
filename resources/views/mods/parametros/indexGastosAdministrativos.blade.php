<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-18">
        <h1 class="page-title txt-color-blueDark">
            <i class="fa fa-table fa-fw "></i>
            {!! ucfirst($title) !!} @if(isset($description))
                <span>  {!! $description !!}</span>
            @endif
        </h1>
    </div>
</div>
<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-18">
        <h3 class="txt-color-teal">
            Cliente para gastos administrativos
            <button class="btn navbar-btn btn-primary" onclick="mod.edit();">
                <i class="fa fa-pencil" aria-hidden="true"></i> Editar
            </button>
        </h3>
        <dl class="row">
            <dt class="col-sm-6">Código:</dt>
            <dd class="col-sm-6">{!! $parametroConfig->valor->per_personas->per_icodigo !!}</dd>
        </dl>
        <dl class="row">
            <dt class="col-sm-6">Nombre:</dt>
            <dd class="col-sm-6 data-parametro" id="data-per_sncorto"></dd>
        </dl>
        <dl class="row">
            <dt class="col-sm-6">País:</dt>
            <dd class="col-sm-6 data-parametro" id="data-per_spais"></dd>
        </dl>
        <dl class="row">
            <dt class="col-sm-6">Tipo persona:</dt>
            <dd class="col-sm-6 data-parametro" id="data-per_ctipo"></dd>
        </dl>
    </div>
</div>

<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-18">
        <h3 class="txt-color-teal">
            Cuentas para gastos administrativos
            <button class="btn navbar-btn btn-primary" onclick="mod.createCuenta();">
                <i class="fa fa-plus-square" aria-hidden="true"></i> Crear
            </button>
        </h3>
        <table class="table table-condensed table-bordered table-striped order" id="tabla">
            <thead>
                <tr>
                    <th>Moneda</th>
                    <th>Nro cuenta</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody class="data-parametro" id="data-cuentas"></tbody>
        </table>
    </div>
</div>

<div class="modal fade modal-primary" id="remoteModal" tabindex="-1" role="dialog"
     aria-labelledby="remoteModal" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

        </div>
    </div>
</div>

<script>

    pageSetUp();

    /**
     * Creacion del objeto mod, con todos sus atributos
     *
     * @type
     */
    var mod = {
        modal: $("#remoteModal").modal({show: false}),
        modal_content: $("#remoteModal .modal-content"),
    };
    // pagefunction
    var pagefunction = function () {

        loadData = function(){
            $(`.data-parametro`).empty()
            $.ajax({
                url: "{!! route('parametros-gastoadministrativo.data') !!}",
                method: 'GET',
                success: function (data){
                    $(`#data-per_sncorto`).text(data.parametroConfig.valor.per_personas.per_sncorto)
                    $(`#data-per_spais`).text(data.parametroConfig.valor.per_personas.per_spais)
                    var tipoStr = ''
                    switch (data.parametroConfig.valor.per_personas.per_ctipo) {
                        case 'J':
                            tipoStr = 'JURÍDICO'
                            break;
                        case 'N':
                            tipoStr = 'NATURAL'
                            break;
                    }
                    $(`#data-per_ctipo`).text(tipoStr)
                    data.countries.forEach(e => {
                        if(e.zpa_scodigo == data.parametroConfig.valor.per_personas.per_spais){
                            $(`#data-per_spais`).text(e.zpa_snombre)
                        }
                    })
                    data.parametroConfig.valor.CPERSONA_CLIENTE.forEach(e => {
                        $(`#data-cuentas`).append(`
                            <tr>
                                <td>${e.moneda}</td>
                                <td>${e.ccuenta}</td>
                                <td>
                                    <button class="btn btn-default" onclick="mod.editCuenta('${e.moneda}','${e.ccuenta}');" style="margin-right: 20px;">
                                        <i class="fa fa-pencil" aria-hidden="true"></i>
                                    </button>
                                    <button class="btn btn-danger" onclick="mod.deleteCuenta('${e.moneda}','${e.ccuenta}');">
                                        <i class="fa fa-trash-o" aria-hidden="true"></i>
                                    </button>
                                </td>
                            </tr>
                        `)
                    })

                },
                error: function (data) {
                    $.smallBox({
                        title: "Error Inesperado",
                        content: "Ocurrió un error en el servidor. Por favor, intente más tarde.",
                        color: "#C46A69",
                        iconSmall: "fa fa-times fa-2x fadeInRight animated",
                        timeout: 4000
                    });
                }
            });
        }

        mod.edit = function () {
            this.modal.modal("show");
            loadURL("{!! route('parametros-gastoadministrativo.editar_view') !!}", this.modal_content);
        };

        mod.createCuenta = function () {
            this.modal.modal("show");
            loadURL("{!! route('parametros-gastoadministrativo.crearcuenta_view') !!}", this.modal_content);
        }

        mod.editCuenta = function (moneda, ccuenta){
            this.modal.modal("show");
            loadURL(
                `{!! route('parametros-gastoadministrativo.editarcuenta_view') !!}/${ccuenta}/${moneda}`,
                this.modal_content
            );
        }

        mod.deleteCuenta = function (moneda, ccuenta){

            Swal.fire({
                html: "¿Está seguro de eliminar la cuenta de gastos administrativos?",
                icon: 'warning',
                showCancelButton: true,
                allowOutsideClick: false,
                allowEscapeKey: false,
                confirmButtonText: 'Si',
                cancelButtonText: 'No'
            }).then(function (result) {
                if (result.isConfirmed) {
                    
                    $.ajax({
                        url: `{!! route('parametros-gastoadministrativo.eliminarcuenta') !!}/${ccuenta}/${moneda}`,
                        method: 'POST',
                        success: function (data){
                            Swal.fire({
                                html: "Cuenta para gastos administrativos eliminada con éxito",
                                icon: 'success',
                                showCancelButton: false,
                                allowOutsideClick: false,
                                allowEscapeKey: false,
                                confirmButtonText: 'Ok',
                            }).then(function (result) {
                                if (result.isConfirmed) {
                                    //
                                }
                            })
                            loadData()
                        },
                        error: function (data) {
                            $.smallBox({
                                title: "Error Inesperado",
                                content: "Ocurrió un error en el servidor. Por favor, intente más tarde.",
                                color: "#C46A69",
                                iconSmall: "fa fa-times fa-2x fadeInRight animated",
                                timeout: 4000
                            });
                        }
                    });
                }
            });

        }


        loadData();

    };

    loadScript("https://cdn.datatables.net/select/1.3.0/js/dataTables.select.min.js", pagefunction);

</script>
