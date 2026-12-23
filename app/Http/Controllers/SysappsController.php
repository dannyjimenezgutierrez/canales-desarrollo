<?php

namespace App\Http\Controllers;

use App\Models\GroupApp;

use App\Models\sys_apps;
use App\Models\sys_areas;
use App\Models\Sysapps;
use Carbon\Carbon;
use Codedge\Fpdf\Fpdf\Fpdf;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;
use function Luepow\array_as_table;
use function Luepow\set_excel;

class SysappsController extends Controller
{


    public $fpdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Sys Apps';
        $this->description = 'Sys Apps';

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

        return view('mods.Sysapps.index', compact('title', 'description', 'privileges'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {

        if ($request->t == 1) {
            return view('mods.Sysapps.form')->with([
                'oper' => 'add',
                'item' => null,
                'title' => 'Nuevo registro simple',
                'route' => route('Sysapps.store'),
            ]);

        } else {

            $tablas = DB::select('SHOW TABLES');
            $tablas = array_map('current', $tablas);

            return view('mods.Sysapps.frmNew')->with([
                'oper' => 'add2',
                'item' => null,
                'title' => 'Nuevo registro de DB',
                'route' => route('Sysapps.store'),
                'tablas' => $tablas,
            ]);
        }
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        try {

            $item = new Sysapps();
            $item->areaid = $request->areaid;
            $item->nombre = $request->nombre;
            $item->descripcion = $request->descripcion;
            $item->status = ($request->status == 'S');
            $item->icon = $request->icon;
            $item->version = ($request->version != null) ? $request->version : 1;
            $item->route = $request->route;
            $item->grupo = $request->grupo;
            $item->color = $request->color;

            $item->save();


            GroupApp::create([
                'group_id' => 1, 'app_id' => $item->id
            ]);


            return response()->json(['message' => 'Registro almacenado'], 200);

        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }
    }

    /**
     * Display the specified resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $item = Sysapps::find($id);
        return view('mods.Sysapps.form')->with([
            'oper' => 'info',
            'item' => $item,
            'title' => 'Información de registro',
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $item = Sysapps::find($id);
        return view('mods.Sysapps.form')->with([
            'oper' => 'edit',
            'item' => $item,
            'title' => 'Modificacion de registro',
            'route' => route('Sysapps.update', ['id' => $id])
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $item = Sysapps::find($id);
        if ($item !== null) {

            $item->areaid = $request->areaid;
            $item->nombre = $request->nombre;
            $item->descripcion = $request->descripcion;
            $item->status = ($request->status == 'S');
            $item->icon = $request->icon;
            $item->version = ($request->version != null) ? $request->version : 1;
            $item->route = $request->route;
            $item->grupo = $request->grupo;
            $item->color = $request->color;
            $item->save();

            /**
             * Agregar la aplicacion al grupo de adminsitracion
             */


            return response()->json(['message' => 'Registro almacenado'], 200);
        } else {
            return response()->json(['message' => 'Registro no encontrado'], 404);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $item = Sysapps::find($id);
        if ($item !== null) {

            $item->delete();

            return response()->json(['message' => 'Registro eliminado'], 200);
        } else {
            return response()->json(['message' => 'Registro no encontrado'], 404);
        }
    }


    /**
     * Trabajo para interactuar con datatable en forma de ajax
     *
     * @return \Illuminate\Http\Response
     */
    public function records()
    {
        try {

            $model = Sysapps::select(DB::raw('
sys_apps.areaid,
sys_areas.nombre as area_nombre,
sys_apps.color,
sys_apps.created_at,
sys_apps.descripcion,
sys_apps.grupo,
sys_apps.icon,
sys_apps.id,
sys_apps.nombre,
sys_apps.route,
sys_apps.status,
sys_apps.updated_at,
sys_apps.version
            '))
                ->join('sys_areas', 'sys_areas.id', 'sys_apps.areaid');
            return Datatables::of($model)->make();

        } catch (\Exception $e) {
            return response()->json($e->getMessage());
        }
    }


    /**
     * Impresion de un registro en PDF
     * es necesario importar la clase PDF
     * Fecha: 26-01-2019
     * @param $id
     */
    public function pdf_id($id)
    {
        try {

            $item = Sysapps::findorfail($id);
            $attributes = array_keys($item->getOriginal());

            $h = 6;
            $w = 35;
            $border = 0;

            $font = 'Arial';

            $this->pdf->title = "Información de registro";
            $this->pdf->footerText = "";
            $this->pdf->font = $font;
            $this->pdf->AliasNbPages(false);
            $this->pdf->SetAutoPageBreak(false);
            $this->pdf->SetMargins(5, 10, 10);
            $this->pdf->AddPage('P', 'letter');
            $this->pdf->SetMargins(45, 5);

            $this->pdf->ln();

            // ----------------------------------------------
            // Field: id
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'id');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->id);
            // ----------------------------------------------
            // Field: areaid
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'areaid');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->areaid);
            // ----------------------------------------------
            // Field: nombre
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'nombre');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->nombre);
            // ----------------------------------------------
            // Field: descripcion
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'descripcion');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->descripcion);
            // ----------------------------------------------
            // Field: status
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'status');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->status);
            // ----------------------------------------------
            // Field: icon
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'icon');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->icon);
            // ----------------------------------------------
            // Field: version
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'version');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->version);
            // ----------------------------------------------
            // Field: route
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'route');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->route);
            // ----------------------------------------------
            // Field: grupo
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'grupo');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->grupo);
            // ----------------------------------------------
            // Field: color
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'color');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->color);
            // ----------------------------------------------
            // Field: created_at
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'created_at');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->created_at->format('d-m-Y H:i a'));
            // ----------------------------------------------
            // Field: updated_at
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'updated_at');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->updated_at->format('d-m-Y H:i a'));


            $this->pdf->Output('I', $this->pdf->title, true);

        } catch (Exception $e) {
            dd("No se encuentra el registro");
        }

    }

    /**
     * Impresion de todos los registro de PDF
     * Fecha: 26-01-2019
     */
    public function pdf_all()
    {
        try {

            $items = Sysapps::all();

            $h = 6;
            $w = 25;
            $border = 0;

            $font = 'Arial';

            $this->pdf->title = "Registros";
            $this->pdf->footerText = "";
            $this->pdf->font = $font;
            $this->pdf->AliasNbPages(false);
            $this->pdf->SetAutoPageBreak(false);
            $this->pdf->SetMargins(5, 10, 10);
            $this->pdf->AddPage('L', 'letter');
            $this->pdf->SetMargins(12, 12);

            $this->pdf->ln();


            if ($items != null) {


                $this->pdf->SetFont($font, 'B', 8);

                $this->pdf->FancyTable([
                    'id',
                    'areaid',
                    'nombre',
                    'descripcion',
                    'status',
                    'icon',
                    'version',
                    'route',
                    'grupo',
                    'color',
                    'created_at',
                    'updated_at',

                ], $items->toArray());

            }

            $this->pdf->Output('I', $this->pdf->title, true);

        } catch (Exception $e) {
            dd($e);
        }

    }

    /**
     * Impresion de los registros a excel
     */
    public function xls()
    {
        try {

            $items = Sysapps::all();
            set_excel("Sysapps.xls");
            array_as_table($items->toArray());

        } catch (Exception $e) {
            dd($e);
        }
    }

    /**
     * Funcion para utilizar el xeditor automaticamnte
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function qedit(Request $request)
    {
        if ($request->name != null) {
            try {
                $item = Sysapps::findorfail($request->pk);
                $item[$request->name] = $request->value;
                $item->save();
                return response()->json(true);
            } catch (\Exception $e) {
                return response()->json($e->getMessage(), 404);
            }
        }

    }

    public function getFields(Request $request)
    {
        $connection = $request->c;
        $table = $request->t;

        switch (DB::connection($connection)->getConfig('driver')) {
            case 'pgsql':
                $query = "SELECT column_name FROM information_schema.columns WHERE table_name = '" . $table . "'";
                $column_name = 'column_name';
                $reverse = true;
                break;

            case 'mysql':
                $query = 'SHOW COLUMNS FROM ' . $table;
                $column_name = 'Field';
                $reverse = false;
                break;

            case 'sqlsrv':
                $parts = explode('.', $table);
                $num = (count($parts) - 1);
                $table = $parts[$num];
                $query = "SELECT column_name FROM " . DB::connection($connection)->getConfig('database') . ".INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = N'" . $table . "'";
                $column_name = 'column_name';
                $reverse = false;
                break;

            default:
                $error = 'Database driver not supported: ' . DB::connection($connection)->getConfig('driver');
                throw new \Exception($error);
                break;
        }
        $columns = array();

        foreach (DB::connection($connection)->select($query) as $column) {
            $columns[] = $column->$column_name;
        }

        $f = "";
        foreach ($columns as $column) {
            $f .= view('mods.Sysapps.frow', compact('column'));
        }
        return "<table class='table table-condensed'>
<tr>
    <th>Nombre</th>
    <th>Label</th>
    <th>Clave primaria</th>
    <th><a href=\"javascript:sino('editable')\">editable</a></th>
    <th><a href=\"javascript:sino('visible')\">visible</a></th>
    <th><a href=\"javascript:sino('searchable')\">searchable</a></th>
    <th><a href=\"javascript:sino('required')\">required</a></th>
    <th>edittype</th>
    <th>BS3 - col</th>
</tr>
$f</table>";


    }

    public function make(Request $request)
    {
        try {

            $template_folder = "smartadmin";
            $folderName = 'mods';

            $areaName = $request->area;
            $titulo = ucwords(str_replace("_", " ", $request->nombre));
            $nombre = $titulo;
            $descripcion = $request->descripcion;
            $appStatus = $request->status != null;
            $connection = $request->db_connection;
            $table = $request->db_tabla;
            $modelName = $request->modelo;
            $viewsFolderName = $request->viewsFolderName;
            $controllerName = $request->controlador;
            $fields = $request->field;

            $ds = DIRECTORY_SEPARATOR;

            if ($table == "") {

                /**
                 * Contruccion de la clase controladora
                 */
                $content = $this->get_tpl([
                    'title' => $titulo,
                    'description' => $descripcion,
                    'folder' => $folderName,
                    'viewsFolderName' => $viewsFolderName,
                    'controllerName' => $controllerName,
                    'name' => $nombre
                ], 'Controller_blank');

//                Artisan::call('make:controller',[
//                    'name'=>$controllerName,
//                    '--resource'=>true,
//                ]);

                $this->saveFile('controller', $controllerName . '.php', $content, $folderName);

                /**
                 * Creacion de las pantallas y vistas del modulo
                 */
                $content = $this->get_tpl([
                    'folder' => $folderName,
                    'title' => $titulo,
                    'description' => $descripcion,
                    'name' => $nombre,
                    'model' => $modelName,
                ], 'index_blank', $template_folder);

                $this->saveFile('index', $viewsFolderName . $ds . 'index.blade.php', $content, $folderName);


                /**
                 * Agregar las rutas de la aplicación al final del
                 * archivo de rutas
                 */

                if ($request->rutas == 'S') {

                    $routes = PHP_EOL;
                    $routes .= "// ------------------------------------------------------------------" . PHP_EOL;
                    $routes .= "//  Description: Rutas para el modulo $nombre " . PHP_EOL;
                    $routes .= "//  Created by modulo:simple helper " . PHP_EOL;
                    $routes .= "//  Created at " . Carbon::now() . PHP_EOL;
                    $routes .= "// ------------------------------------------------------------------" . PHP_EOL;
                    $routes .= "Route::middleware('auth')->resource('" . $request->rutasName . "', '" . $request->controlador . "');" . PHP_EOL;
                    $routes .= "// ------------------------------------------------------------------" . PHP_EOL;

                    $file = dirname(dirname(dirname(__DIR__))) . $ds . $ds . 'routes' . $ds . 'web.php';
                    $web = fopen($file, 'a');

                    fwrite($web, $routes);
                    fclose($web);
                }
                /**
                 * Crear el registro en la base de datos de aplicaciónes
                 * para crear el menu
                 */
                $area = sys_areas::where("nombre", $areaName)->first();
                if (is_null($area)) {
                    $area = sys_areas::create([
                        'nombre' => $areaName,
                        'descripcion' => $areaName,
                        'status' => true,
                        'icon' => 'fa-desktop'
                    ]);
                }
                $app = sys_apps::where('areaid', $area->id)->where('nombre', $titulo)->first();
                if (is_null($app)) {
                    sys_apps::create([
                        'areaid' => $area->id,
                        'nombre' => $titulo,
                        'descripcion' => $descripcion,
                        'status' => true,
                        'icon' => 'fa-desktop',
                        'version' => 0,
                        'route' => $viewsFolderName . ".index",
                        'grupo' => "",
                        'color' => ""
                    ]);


                    GroupApp::create([
                        'group_id' => 1, 'app_id' => $app->id
                    ]);

                } else {
                    $app->version += 1;
                    $app->save();
                }

            } else {

                $f = "";
                $f_insert = "";
                $f_columns = "";
                $f_select = "";
                $f_data = "";
                $f_format = "";
                $pdf_ids = "";
                $pdf_all = "";
                $fillable = "";
                $pk = "";
                $i = 0;
                foreach ($fields as $campo => $field) {
                    $type = $field['type'];
                    switch ($campo) {
                        case 'id':

                            $pk = "id";
                            $f_columns .= "\t\t" . '{data: \'' . $campo . '\', title: \'' . $campo . '\', searchable: false, visible: false, type:"num"},' . PHP_EOL;
                            $f_select .= ",$campo";
                            $pdf_ids .= $this->get_pdf($campo);
                            $i++;

                            break;
                        case 'created_at':
                        case 'updated_at':

                            $f_select .= ",$campo";
                            $f_columns .= "\t\t" . '{data: \'' . $campo . '\', title: \'' . $campo . '\', searchable: false, visible: false, type:"date"},' . PHP_EOL;
                            $pdf_ids .= $this->get_pdf($campo, 'date');

                            break;
                        default:

                            if ($pk == "") {
                                if ($field['primary_key'] == 'true') {
                                    $pk = $campo;
                                }
                            }

                            $i++;
                            $f .= ",'$campo'";
                            $f_insert .= ($field['editable'] == 'true') ? "\t\t" . '$item->' . $campo . ' = $request->' . $campo . ';' . PHP_EOL : "";
                            $f_select .= ",$campo";
                            $f_columns .= $this->get_datatable_column($campo, $type, $field);
                            $pdf_ids .= $this->get_pdf($campo);
                            $f_data .= $this->get_bs($field);
                            $fillable .= ($field['editable'] == 'true') ? ', \'' . $field['name'] . '\'' : "";

                            break;
                    }


                    $pdf_all .= "\t\t" . "'$campo'," . PHP_EOL;

                }


                $f = substr($f, 1);
                $f_select = substr($f_select, 1);
                $f_columns = substr($f_columns, 0, strlen($f_columns) - 2);

                if ($request->crearModel == 'S') {

                    /**
                     * CONSTRUCCION DEL MODELO DE LA BASE DE DATOS
                     */
                    $content = $this->get_tpl([
                        'class' => $modelName,
                        'table' => $request->db_tabla,
                        'fillable' => (strlen($fillable) > 0) ? substr($fillable, 1) : "",
                        'pk' => ($pk != "") ? 'protected $primaryKey = \'' . $pk . '\';' . PHP_EOL : "",
                        'connection' => $request->db_connection,
                    ], 'Model');

                    $this->saveFile('model', $modelName . '.php', $content, "Models");
                }

                if ($request->crearController == 'S') {

                    /**
                     * Contruccion de la clase controladora
                     */
                    $content = $this->get_tpl([
                        'title' => $titulo,
                        'description' => $descripcion,
                        'folder' => $folderName,
                        'folderName' => $request->viewsFolderName,
                        'controllerName' => $request->controlador,
                        'rutasName' => $request->rutasName,
                        'model' => $modelName,
                        'name' => $nombre,
                        'table' => $table,
                        'create_fields' => $f_insert,
                        'update_fields' => $f_insert,
                        'select_fields' => $f_select,
                        'pdf_ids' => $pdf_ids,
                        'pdf_all' => $pdf_all,
                    ], 'Controller');

                    $this->saveFile('controller', $request->controlador . '.php', $content, $folderName);

                }
                /**
                 * Creacion de las pantallas y vistas del modulo
                 */
                $content = $this->get_tpl([
                    'folder' => $folderName,
                    'title' => $titulo,
                    'description' => $descripcion,
                    'name' => $nombre,
                    'model' => $modelName,
                    'rutasName' => $request->rutasName,
                    'boxTitle' => $descripcion,
                    'columns' => $f_columns,
                ], 'index', $template_folder);

                $this->saveFile('index', $viewsFolderName . DIRECTORY_SEPARATOR . 'index.blade.php', $content, $folderName);

                /**
                 * Cre-acion de la vista de formularoip para CRUD
                 */
                $content = $this->get_tpl([
                    'fields' => $f_data,
                ], 'form', $template_folder);

                $this->saveFile('index', $viewsFolderName . DIRECTORY_SEPARATOR . 'form.blade.php', $content, $folderName);


                /**
                 * Agregar las rutas de la aplicación al final del
                 * archivo de rutas
                 */

                if ($request->rutas == 'S') {

                    $routes = PHP_EOL;
                    $routes .= "// ------------------------------------------------------------------" . PHP_EOL;
                    $routes .= "//  Description: Rutas para el modulo $nombre " . PHP_EOL;
                    $routes .= "//  Created by modulo:simple helper " . PHP_EOL;
                    $routes .= "//  Created at " . Carbon::now() . PHP_EOL;
                    $routes .= "// ------------------------------------------------------------------" . PHP_EOL;
                    $routes .= "Route::prefix('" . $request->rutasName . "')->group(function () {" . PHP_EOL;
                    $routes .= "    Route::get('pdf/{id}', '" . $request->controlador . "" . "@pdf_id')->name('" . $request->rutasName . ".pdf_id'); " . PHP_EOL;
                    $routes .= "    Route::get('pdfall', '" . $request->controlador . "" . "@pdf_all')->name('" . $request->rutasName . ".pdf_all'); " . PHP_EOL;
                    $routes .= "    Route::get('xls', '" . $request->controlador . "" . "@xls')->name('" . $request->rutasName . ".xls'); " . PHP_EOL;
                    $routes .= "    Route::get('r', '" . $request->controlador . "" . "@records')->name('" . $request->rutasName . ".records'); " . PHP_EOL;
                    $routes .= "    Route::post('qedit', '" . $request->controlador . "" . "@qedit')->name('" . $request->rutasName . ".qedit'); " . PHP_EOL;
                    $routes .= " });" . PHP_EOL;
                    $routes .= "Route::resource('" . $request->rutasName . "', '" . $request->controlador . "');" . PHP_EOL;
                    $routes .= "// ------------------------------------------------------------------" . PHP_EOL;

                    $file = dirname(dirname(dirname(__DIR__))) . $ds . $ds . 'routes' . $ds . 'web.php';
                    $web = fopen($file, 'a');

                    fwrite($web, $routes);
                    fclose($web);
                }
                /**
                 * Crear el registro en la base de datos de aplicaciónes
                 * para crear el menu
                 */
                $area = sys_areas::where("nombre", $areaName)->first();
                if (is_null($area)) {
                    $area = sys_areas::create([
                        'nombre' => $areaName,
                        'descripcion' => $areaName,
                        'status' => true,
                        'icon' => 'fa-desktop'
                    ]);
                }
                $app = sys_apps::where('areaid', $area->id)->where('nombre', $titulo)->first();
                if (is_null($app)) {
                    $app = sys_apps::create([
                        'areaid' => $area->id,
                        'nombre' => $titulo,
                        'descripcion' => $descripcion,
                        'status' => true,
                        'icon' => 'fa-desktop',
                        'version' => 1,
                        'route' => $request->rutasName . ".index",
                        'grupo' => "",
                        'color' => ""
                    ]);

                    GroupApp::create([
                        'group_id' => 1, 'app_id' => $app->id
                    ]);


                } else {
                    $app->version += 1;
                    $app->save();
                }
            }


            return response()->json(['ok' => true]);
        } catch (\Exception $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage(), 'line' => $e->getLine()], 404);
        }


    }


    private
    function get_tpl($data, $template, $template_folder = "")
    {
        $out = "";
        $ds = DIRECTORY_SEPARATOR;

        $file = dirname(dirname(dirname(__DIR__))) . $ds . 'luepow' . $ds . 'templates' . $ds . (($template_folder != "") ? $template_folder . $ds : "") . $template . '.tpl';

        if (is_file($file)) {
            $f = fopen($file, 'r');
            $out = fread($f, filesize($file));

            if (is_array($data)) {
                foreach ($data as $key => $value) {
                    $out = str_replace("{{" . $key . "}}", $value, $out);
                }
            }
        }

        return $out;

    }

    private
    function get_bs($field)
    {


        $label = $field['label'];
        $name = $field['name'];

        $tmp = PHP_EOL;

        switch ($field['type']) {

            case 'checkbox':
                $tmp .= "\t\t" . '@include(\'components.form.checkbox\', [\'label\'=>\'' . $label . '\', \'name\'=>\'' . $name . '\', \'value\' =>(isset($item->' . $name . ') && $item->' . $name . '!="")?$item->' . $name . ':"", \'required\'=>\'' . $field['required'] . '\', \'col\'=>\'' . $field['col'] . '\' ])' . PHP_EOL;
                break;
            case 'datepicker':
                $tmp .= "\t\t" . '@include(\'components.form.datepicker\', [\'label\'=>\'' . $label . '\', \'name\'=>\'' . $name . '\', \'value\' =>(isset($item->' . $name . ') && $item->' . $name . '!="")?$item->' . $name . ':"", \'required\'=>\'' . $field['required'] . '\' , \'col\'=>\'' . $field['col'] . '\' ])' . PHP_EOL;
                break;
            case 'email':
                $tmp .= "\t\t" . '@include(\'components.form.email\', [\'label\'=>\'' . $label . '\', \'name\'=>\'' . $name . '\', \'value\' =>(isset($item->' . $name . ') && $item->' . $name . '!="")?$item->' . $name . ':"" , \'required\'=>\'' . $field['required'] . '\' , \'col\'=>\'' . $field['col'] . '\'])' . PHP_EOL;
                break;
            case 'number':
                $tmp .= "\t\t" . '@include(\'components.form.number\', [\'label\'=>\'' . $label . '\', \'name\'=>\'' . $name . '\', \'value\' =>(isset($item->' . $name . ') && $item->' . $name . '!="")?$item->' . $name . ':"" , \'required\'=>\'' . $field['required'] . '\', \'col\'=>\'' . $field['col'] . '\' ])' . PHP_EOL;
                break;
            case 'select':
                $tmp .= "\t\t" . '@include(\'components.form.select\', [\'label\'=>\'' . $label . '\', \'data\'=>\'\', \'selected\'=>\'' . $name . '\', \'value\' =>(isset($item->' . $name . ') && $item->' . $name . '!="")?$item->' . $name . ':"" , \'required\'=>\'' . $field['required'] . '\' , \'col\'=>\'' . $field['col'] . '\'])' . PHP_EOL;
                break;
            case 'select2':
                $tmp .= "\t\t" . '@include(\'components.form.select2\', [\'label\'=>\'' . $label . '\', \'data\'=>\'\', \'selected\'=>\'' . $name . '\', \'value\' =>(isset($item->' . $name . ') && $item->' . $name . '!="")?$item->' . $name . ':"", \'required\'=>\'' . $field['required'] . '\' , \'col\'=>\'' . $field['col'] . '\' ])' . PHP_EOL;
                break;
            case 'span':
                $tmp .= "\t\t" . '@include(\'components.form.span\', [\'label\'=>\'' . $label . '\', \'name\'=>\'' . $name . '\', \'value\' =>(isset($item->' . $name . ') && $item->' . $name . '!="")?$item->' . $name . ':"", \'col\'=>\'' . $field['col'] . '\' ])' . PHP_EOL;
                break;
            case 'text':
                $tmp .= "\t\t" . '@include(\'components.form.text\', [\'label\'=>\'' . $label . '\', \'name\'=>\'' . $name . '\', \'value\' =>(isset($item->' . $name . ') && $item->' . $name . '!="")?$item->' . $name . ':"", \'required\'=>\'' . $field['required'] . '\' , \'col\'=>\'' . $field['col'] . '\' ])' . PHP_EOL;
                break;
            case 'password':
                $tmp .= "\t\t" . '@include(\'components.form.password\', [\'label\'=>\'' . $label . '\', \'name\'=>\'' . $name . '\', \'value\' =>(isset($item->' . $name . ') && $item->' . $name . '!="")?$item->' . $name . ':"", \'required\'=>\'' . $field['required'] . '\' , \'col\'=>\'' . $field['col'] . '\' ])' . PHP_EOL;
                break;
            case 'textarea':
                $tmp .= "\t\t" . '@include(\'components.form.textarea\', [\'label\'=>\'' . $label . '\', \'name\'=>\'' . $name . '\', \'value\' =>(isset($item->' . $name . ') && $item->' . $name . '!="")?$item->' . $name . ':"" , \'required\'=>\'' . $field['required'] . '\' , \'col\'=>\'' . $field['col'] . '\'])' . PHP_EOL;
                break;
            case 'hidden':
                $tmp .= "\t\t" . '@include(\'components.form.hidden\', [\'label\'=>\'' . $label . '\', \'name\'=>\'' . $name . '\', \'value\' =>(isset($item->' . $name . ') && $item->' . $name . '!="")?$item->' . $name . ':"" ])' . PHP_EOL;
                break;
            default:
//                $tmp .= ""; "\t\t" . '@include(\'components.form.text\', [\'label\'=>\'' . $label . '\', \'name\'=>\'' . $name . '\', \'value\' =>(isset($item->' . $name . ') && $item->' . $name . '!="")?$item->' . $name . ':"", \'required\'=>\'' . $field['required'] . '\' , \'col\'=>\'' . $field['col'] . '\'])' . PHP_EOL;
                break;
        }


        return $tmp;
    }

    private
    function saveFile($type, $name, $content, $folderName = "")
    {

        $ds = DIRECTORY_SEPARATOR;
        $baseDir = dirname(dirname(dirname(__DIR__))) . $ds;
        $file = "";
        switch ($type) {
            case 'model':
                $file = $baseDir . 'app' . $ds . 'Models' . $ds . $name;
                break;
            case 'controller':
                $file = $baseDir . 'app' . $ds . 'Http' . $ds . 'Controllers' . $ds . $name;
                break;
            case 'index':
            case 'form':
                $file = $baseDir . 'resources' . $ds . 'views' . $ds . (($folderName != "") ? $folderName . $ds : "mods") . $ds . $name;
                break;
        }


        $dirname = dirname($file);
        if (!is_dir($dirname)) {
            mkdir($dirname, 0755, true);
        }

        $f = fopen($file, 'w');
        fwrite($f, $content);
        fclose($f);
    }


    private function get_datatable_column($campo, $type, $field = "")
    {
        $tmp = "";
        $label = ucwords(str_replace("_", " ", $campo));

        switch ($type) {
            case  'number':
            case  'integer':
            case  'double':
            case  'real':
                $tmp = "\t\t" . '{data: \'' . $campo . '\', title: \'' . $label . '\', searchable: ' . $field['searchable'] . ', visible: ' . $field['visible'] . ', type:"num", render: $.fn.dataTable.render.number(\',\', \'.\', 2, \'\')},' . PHP_EOL;
                break;
            case  'date':
            case  'datepicker':
            case  'datetime':
            case  'timestamp':
                $tmp = "\t\t" . '{data: \'' . $campo . '\', title: \'' . $label . '\', searchable: ' . $field['searchable'] . ', visible: ' . $field['visible'] . ', type:"date", render: $.fn.dataTable.render.moment(\'YYYY-MM-DD HH:mm:ss\', \'DD-MM-YYYY\')},' . PHP_EOL;
                break;
            default:
                $tmp = "\t\t" . '{data: \'' . $campo . '\', title: \'' . $label . '\', searchable: ' . $field['searchable'] . ', visible: ' . $field['visible'] . '},' . PHP_EOL;
                break;
        }
        return $tmp;
    }

    private function get_pdf($campo, $type = 'text')
    {

        $pdf_ids = "";

        switch ($type) {
            case 'date':
                $pdf_ids .= "\t\t" . "// ----------------------------------------------" . PHP_EOL;
                $pdf_ids .= "\t\t" . "// Field: $campo" . PHP_EOL;
                $pdf_ids .= "\t\t" . "// ----------------------------------------------" . PHP_EOL;
                $pdf_ids .= "\t\t" . "\$this->pdf->ln();" . PHP_EOL;
                $pdf_ids .= "\t\t" . "\$this->pdf->SetFont(\$font, 'B', 12);" . PHP_EOL;
                $pdf_ids .= "\t\t" . "\$this->pdf->Cell(\$w, \$h, '$campo');" . PHP_EOL;
                $pdf_ids .= "\t\t" . "\$this->pdf->SetFont(\$font, '', 12);" . PHP_EOL;
                $pdf_ids .= "\t\t" . "\$this->pdf->Cell(\$w, \$h, \$item->$campo" . '->format(\'d-m-Y H:i a\')' . ");" . PHP_EOL;
                break;
            default:
                $pdf_ids .= "\t\t" . "// ----------------------------------------------" . PHP_EOL;
                $pdf_ids .= "\t\t" . "// Field: $campo" . PHP_EOL;
                $pdf_ids .= "\t\t" . "// ----------------------------------------------" . PHP_EOL;
                $pdf_ids .= "\t\t" . "\$this->pdf->ln();" . PHP_EOL;
                $pdf_ids .= "\t\t" . "\$this->pdf->SetFont(\$font, 'B', 12);" . PHP_EOL;
                $pdf_ids .= "\t\t" . "\$this->pdf->Cell(\$w, \$h, '$campo');" . PHP_EOL;
                $pdf_ids .= "\t\t" . "\$this->pdf->SetFont(\$font, '', 12);" . PHP_EOL;
                $pdf_ids .= "\t\t" . "\$this->pdf->Cell(\$w, \$h, \$item->$campo);" . PHP_EOL;

                break;
        }
        return $pdf_ids;

    }

    public function getTables(Request $request)
    {
        if ($request->connection != null) {

            try {
                $info = Config::get('database')['connections'][$request->connection];
                switch ($info['driver']) {
                    case 'mysql':
                        $tablas = DB::connection($request->connection)->select('SHOW TABLES');
                        $tablas = array_map('current', $tablas);
                        return $tablas;
                        break;
                    case 'oracle':
                        $tablas = DB::connection($request->connection)->select("SELECT TABLE_NAME FROM user_tables");
                        $tablas = array_map('current', $tablas);
                        return $tablas;
                        break;
                    case 'sqlite':
                        //                    $tablas = DB::connection($request->connection)->select('SHOW TABLES');
                        //                    $tablas = array_map('current', $tablas);
                        //                    return $tablas;
                        break;
                    case 'sqlsrv':
                        $tablas = DB::connection($request->connection)->select("SELECT TABLE_NAME FROM $info[database].INFORMATION_SCHEMA.TABLES ORDER BY TABLE_NAME");
                        $tablas = array_map('current', $tablas);
                        return $tablas;
                        break;
                }
            } catch (\Exception $e) {
                return [
                    'ok' => false,
                    'error' => $e->getMessage(),
                    'info' => $info
                ];
            }
        }
    }

}
