<div class="row">
    @include('components.header_title', ['title'=>$title])
    {{--@include('components.sparks-saldos', ['saldos' => $saldos])--}}
</div>


<!-- widget grid -->
<section id="widget-grid" class="contenedor">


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
        frmPpal: $(".contenedor")
    };
    // pagefunction
    var pagefunction = function () {

        mod.home = function () {
            loadURL('{!! route('clientes.view.list') !!}', mod.frmPpal);
        }

        mod.nav = function(url){
            loadURL(url, mod.frmPpal);
        }


        mod.home();
    };

    pagefunction();

</script>
