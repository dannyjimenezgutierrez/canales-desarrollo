<div class="row">
    <div class="col-xs-12 col-sm-7 col-md-7 col-lg-18">
        <h1 class="page-title txt-color-blueDark">
            <i class="fa fa-table fa-fw "></i>
            {!! ucfirst($title) !!} @if(isset($description)) <span> > {!! $description !!}</span>@endif
        </h1>
    </div>
</div>

<div class="table-responsive">

    <table class="table table-striped table-condensed">
        <thead>
        <tr>
            <th>Usuario</th>
            @foreach($data_status as $status => $status_id)
                <th>{!! $status !!}</th>
            @endforeach

        </tr>
        </thead>


        <tbody>
        @foreach(\App\User::all() as $user)

            <tr>
                <td>{!! $user->nombre . " ". $user->apellido  !!}</td>
                @foreach($data_status as $status => $status_id)
                    <td>
                        <?php
                        $checked = \App\users_transfers_status::where('user_id', $user->id)->where('status', $status_id)->first();
                        $checked_c = false;
                        if ($checked != null)
                            $checked_c = $checked->activo;
                        ?>
                        @include('components.form.onoffswitch', ['name' => $status_id.'-'.$user->id, 'attr' => 'data-user="'.$user->id.'" data-status="'.$status_id.'"', 'checked' => ($checked_c)?'true':'false'])
                    </td>
                @endforeach

            </tr>
        @endforeach
        </tbody>
    </table>


</div>

<!-- Mini Modal -->
<div class="modal fade modal-primary" id="remoteModal" tabindex="-1" role="dialog"
     aria-labelledby="remoteModal" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">

        </div>
    </div>
</div>
<!--  End Modal -->


<script>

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

        $("input[type=checkbox]").on('change', function (e) {

            var data = $(this).is(':checked');
            var user = $(this).data('user');
            var status = $(this).data('status');

            console.log(data);

            $.post('{!! route('ustrx.set') !!}', {
                user_id: user,
                status: status,
                activo: data
            }, function (res) {

                console.log(res);

            });

            e.preventDefault();
        });

    }

    pagefunction();

</script>
