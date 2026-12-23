<?php

namespace App\Http\Controllers;

use App\Models\GroupApp;
use App\Models\Groups;
use App\users_transfers_status;
use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;
use function Luepow\array_as_table;
use function Luepow\set_excel;

class UserTransfersStatusController extends Controller
{


    public $fpdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Permisos de usuarios transferencias';
        $this->description = 'Permisos de transferenvias';

        $this->privileges['add'] = false;
        $this->privileges['edit'] = false;
        $this->privileges['delete'] = false;
        $this->privileges['pdf'] = false;
        $this->privileges['pdfall'] = false;
        $this->privileges['xls'] = false;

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

        $data_status = [
            "Registrada" => "0",
            "Confirmada" => "1",
            "Compliance" => "C",
            "Ejecutada" => "A",
            "Rechazada" => "X",
            "proceso" => "6",
            "Pendiente por autorizar"=> "5",
            "Pendiente por ejecutar"=>"4",
            "En revision" => "K",
            "Pendiente por enviar" => "Q",
            "Pendiente por soportes" => "S",
            "Autorizado"=>"T",
            "Lista para enviar "=>"L",
//            "Ejecutada" => "7",
            "Débito en proceso " => "O",
            "Debitado core" => "P",
        ];

        return view('mods.user_transfers_status.index', compact('title', 'description', 'privileges', 'data_status'));
    }

    public function set(Request $request)
    {

        $item = users_transfers_status::where('user_id', $request->user_id)->where('status', $request->status)->first();
        if ($item != null) {
            $item->activo = ($request->activo == 'true');
            $item->save();
        } else {
            $item = new users_transfers_status();
            $item->user_id = $request->user_id;
            $item->status = $request->status;
            $item->activo = ($request->activo == 'true');
            $item->save();
        }


        return $item;
    }


}
