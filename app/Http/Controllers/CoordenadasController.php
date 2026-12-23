<?php

namespace App\Http\Controllers;

use App\Models\Pais;
use App\Models\Pdf;
use App\Models\tbl_coord_bcos;
use App\Models\tbl_itt_pais;
use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;

class CoordenadasController extends Controller
{


    public $fpdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Coordenadas';
        $this->description = 'Administración de coordenadas';

        $this->privileges['add'] = true;
        $this->privileges['edit'] = true;
        $this->privileges['delete'] = true;
        $this->privileges['pdf'] = true;
        $this->privileges['pdfall'] = true;
        $this->privileges['xls'] = true;

    }


    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $title = $this->title;
        $description = $this->description;
        $privileges = $this->privileges;

        return view('mods.coordenadas.index', compact('title', 'description', 'privileges'));
    }

    public function home()
    {

        $title = $this->title;
        $description = $this->description;
        $privileges = $this->privileges;

        return view('mods.coordenadas.home', compact('title', 'description', 'privileges'));

    }

    public function create()
    {
        $title = $this->title;

        $route = route('coordenadas.store');
        $oper = 'add';

        $paises = Pais::select(DB::raw('cpais as value, descripcion as label'))->get();

        return view('mods.coordenadas.form', compact('title', 'route', 'oper', 'paises'));

    }

    /**
     * @param $id
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function edit($id)
    {
        $title = $this->title;
        $description = $this->description;
        $privileges = $this->privileges;

        $item = tbl_coord_bcos::find($id);
        $route = route('coordenadas.update', ['id' => $id]);
        $oper = 'edit';

//        $paises = Pais::select(DB::raw('cpais as value, descripcion as label'))->get();
        $paises = tbl_itt_pais::select(DB::raw('zpa_scodigo as value, zpa_snombre as label'))->get();

        return view('mods.coordenadas.form', compact('title', 'description', 'privileges', 'item', 'route', 'oper', 'paises'));
    }

    /**
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request)
    {

        try {
            $item = tbl_coord_bcos::findorfail($request->coord_cod);
            $item->coord_moneda = $request->coord_moneda;
            $item->coord_benef_nomb = $request->coord_benef_nomb;
            $item->coord_benef_dir = $request->coord_benef_dir;
            $item->coord_benef_zipcode = $request->coord_benef_zipcode;
            $item->coord_benef_ciudad = $request->coord_benef_ciudad;
            $item->coord_benef_pais = $request->coord_benef_pais;
            $item->coord_benef_ref = $request->coord_benef_ref;
            $item->coord_benef_cuenta = $request->coord_benef_cuenta;
            $item->coord_benef_iban = $request->coord_benef_iban;
            $item->coord_benef_aba = $request->coord_benef_aba;
            $item->coord_benef_swift = $request->coord_benef_swift;
            $item->coord_bco1_nomb = $request->coord_bco1_nomb;
            $item->coord_bco1_dir = $request->coord_bco1_dir;
            $item->coord_bco1_zipcode = $request->coord_bco1_zipcode;
            $item->coord_bco1_ciudad = $request->coord_bco1_ciudad;
            $item->coord_bco1_pais = $request->coord_bco1_pais;
            $item->coord_bco1_iban = $request->coord_bco1_iban;
            $item->coord_bco1_aba = $request->coord_bco1_aba;
            $item->coord_bco1_swift = $request->coord_bco1_swift;
            $item->coord_bco2_nomb = $request->coord_bco2_nomb;
            $item->coord_bco2_dir = $request->coord_bco2_dir;
            $item->coord_bco2_zipcode = $request->coord_bco2_zipcode;
            $item->coord_bco2_ciudad = $request->coord_bco2_ciudad;
            $item->coord_bco2_pais = $request->coord_bco2_pais;
            $item->coord_bco2_aba = $request->coord_bco2_aba;
            $item->coord_bco2_swift = $request->coord_bco2_swift;
            $item->coord_status = $request->coord_status;
            $item->coord_bco2_cuenta = $request->coord_bco2_cuenta;
            $item->coord_bco1_cuenta = $request->coord_bco1_cuenta;
            $item->cmu_coord_jurisdictions = (!is_null($request->cmu_coord_jurisdictions) && $request->cmu_coord_jurisdictions == '1');
            $item->save();
            return response()->json(['ok' => true, 'data' => $item]);

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()]);
        }

    }

    /**
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {

        try {
            $item = new tbl_coord_bcos();
            $item->coord_moneda = $request->coord_moneda;
            $item->coord_benef_nomb = $request->coord_benef_nomb;
            $item->coord_benef_dir = $request->coord_benef_dir;
            $item->coord_benef_zipcode = $request->coord_benef_zipcode;
            $item->coord_benef_ciudad = $request->coord_benef_ciudad;
            $item->coord_benef_pais = $request->coord_benef_pais;
            $item->coord_benef_ref = $request->coord_benef_ref;
            $item->coord_benef_cuenta = $request->coord_benef_cuenta;
            $item->coord_benef_iban = $request->coord_benef_iban;
            $item->coord_benef_aba = $request->coord_benef_aba;
            $item->coord_benef_swift = $request->coord_benef_swift;
            $item->coord_bco1_nomb = $request->coord_bco1_nomb;
            $item->coord_bco1_dir = $request->coord_bco1_dir;
            $item->coord_bco1_zipcode = $request->coord_bco1_zipcode;
            $item->coord_bco1_ciudad = $request->coord_bco1_ciudad;
            $item->coord_bco1_pais = $request->coord_bco1_pais;
            $item->coord_bco1_iban = $request->coord_bco1_iban;
            $item->coord_bco1_aba = $request->coord_bco1_aba;
            $item->coord_bco1_swift = $request->coord_bco1_swift;
            $item->coord_bco2_nomb = $request->coord_bco2_nomb;
            $item->coord_bco2_dir = $request->coord_bco2_dir;
            $item->coord_bco2_zipcode = $request->coord_bco2_zipcode;
            $item->coord_bco2_ciudad = $request->coord_bco2_ciudad;
            $item->coord_bco2_pais = $request->coord_bco2_pais;
            $item->coord_bco2_aba = $request->coord_bco2_aba;
            $item->coord_bco2_swift = $request->coord_bco2_swift;
            $item->coord_status = $request->coord_status;
            $item->coord_bco2_cuenta = $request->coord_bco2_cuenta;
            $item->coord_bco1_cuenta = $request->coord_bco1_cuenta;
            $item->cmu_coord_jurisdictions = (!is_null($request->cmu_coord_jurisdictions) && $request->cmu_coord_jurisdictions == '1');
            $item->save();
            return response()->json(['ok' => true, 'data' => $item]);

        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'error' => $e->getMessage()]);
        }

    }

    public function records(Request $request)
    {
        try {
            $model = tbl_coord_bcos::select(DB::raw('*'));
            return Datatables::of($model)->make();
        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }
    }


}
