<div class="row">
    @include('components.header_title', ['title'=>$title])
    @include('components.sparks-saldos', ['saldos' => $saldos])
</div>

<!-- widget grid -->
<section id="" class="frmPpal">


</section>
<!-- end widget grid -->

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

    pageSetUp();

    /**
     * Creacion del objeto mod, con todos sus atributos
     *
     * @type
     */
    var mod = {
        modal: $("#remoteModal").modal({show: false}),
        modal_content: $("#remoteModal .modal-content"),
        frmPpal: $(".frmPpal")
    };
    // pagefunction
    var pagefunction = function () {

        mod.home = function () {
            loadURL('{!! route('saldos.view.home') !!}', mod.frmPpal);
        }

        mod.open = function (url) {
            mod.modal.modal('show');
            loadURL(url, mod.modal_content);
        }
        mod.home();
    };

    pagefunction();


</script>
