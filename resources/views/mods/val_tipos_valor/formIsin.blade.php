<div class="modal-header">
    <h3 class="modal-title">Consulta de ISIN</h3>
</div>
<div class="modal-body">

    <div class="row">
        <div class="col col-4">
            <div class="form_group">
                <label for="">Código ISIN:</label>
                <label class="input">
                    <input class="form-control" type="text" name="isin" id="isin">
                </label>
                <button class="btn btn-primary" id="cmdBuscar"> Buscar Info.</button>
            </div>
        </div>
    </div>

    <div class="list-group" id="info"></div>

</div>
<div class="modal-footer">

    <button type="button" class="btn btn-danger" data-dismiss="modal">
        <i class="fa fa-times"></i>
        Cerrar
    </button>

</div>

<script>
    pageSetUp();
    var pagefunction = function () {

        $("#cmdBuscar").on("click", function () {
            var isin = $("#isin").val();
            $("#info").html("Cargando...");
            $.get(`{{ route('val_tipos_valor.blpapi.get') }}/${isin}`, function (json) {
                // Iterate over the JSON object and create a list of `<li>` elements
                const listItems = [];
                for (const key in json) {
                    listItems.push(`<div class='list-group-item'>${key}: ${json[key]}</div>`);
                }
// Append the list of `<li>` elements to the `#info` element
                $("#info").append(listItems.join(""));

            })
        })

    };
    pagefunction();


</script>
