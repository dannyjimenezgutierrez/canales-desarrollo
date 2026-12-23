
<!-- COMPONENTE PARA UTILIZAR EL ELEMENTO SELEC2 DE JS -->
<div class="form-group">

    <label for="{!! $name !!}" class="label">{!! $label !!}:</label>

    <select class="select2" name="{!! $name !!}" id="{!! $name !!}"
            {!! (isset($required) && $required=='true')?'required':'' !!}
            style="width: 100%;"></select>

    @if(isset($note) && $note != "")
        <div class="note">
            <strong>Nota:</strong> {!! $note !!}
        </div>
    @endif

</div>


<script>

    loadScript("js/plugin/select2/select2.min.js", function () {
        loadScript("js/plugin/mustache/mustache.min.js", function () {
            $("#{!! $name !!}").select2({
                ajax: {
                    delay: 250,
                    url: '{!! $route !!}',
                    dataType: 'json',
                    data: function (params) {
                        var query = {
                            search: params.term,
                        };
                        return query;
                    },
                    processResults: function (data, params) {
                        params.page = params.page || 1;
                        return {
                            results: data.items,
                        };
                    },
                    cache: true
                },
                dropdownParent: $('#remoteModal'),
                placeholder: '{!! $placeholder !!}',
                minimumInputLength: 1,
                templateResult: function (repo) {
                    if (repo.loading) {
                        return repo.text;
                    }
                    var output = Mustache.render("{!! $template !!}", repo);
                    var $container = $(output);
                    return $container;
                },
                templateSelection: function (repo) {
                    return repo.text;
                }
            });
        });
    });

</script>
