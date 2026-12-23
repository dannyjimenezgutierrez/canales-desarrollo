<?php

namespace App\Http\Controllers;

use App\Models\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use function Luepow\array_as_table;
use function Luepow\set_excel;
use Yajra\DataTables\DataTables;

class {{controllerName}} extends Controller
{


    public $pdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(PDF $pdf)
    {
        $this->pdf = $pdf;
        $this->title = '{{title}}';
        $this->description = '{{description}}';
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

        return view('{{folder}}.{{viewsFolderName}}.index', compact('title', 'description', 'privileges'));
    }


}
