<?php

namespace App\Console\Commands;

use App\Models\sys_apps;
use App\Models\sys_areas;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;


class database extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'luepow:db';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Creacion de un modulo luepow desde tabla de base de datos';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $template_folder = "smartadmin";
        $folderName = 'mods';
        $areaName = 'Administracion';

        $ds = DIRECTORY_SEPARATOR;
        $output = [];
        //  $nombre = ucfirst(strtolower($this->argument('nombre')));

        $this->info("|----------------------------------------------------");
        $this->info("|             Developed by: Luis Eduardo Perez ");
        $this->info("|                         : www.luepow.com ");
        $this->info("|                         : @luepow ");
//        $this->info("|             Creación del módulo \'$nombre\'");
        $this->info("|             template_folder: \'$template_folder\'");
        $this->info("|             folderName: \'$folderName\'");
        $this->info("|             areaName: \'$areaName\'");
        $this->info("|----------------------------------------------------");

        $dd = [];
        $tables = DB::select('SHOW TABLES');
        $tables = array_map('current', $tables);
        $i = 0;
        $dbTables = [];
        foreach ($tables as $table) {
            $i++;
            $dd[] = [$i, $table];
            $dbTables[$i] = $table;
        }
        $this->table(['indice', 'nombre'], $dd);
        $tableIndex = $this->ask('Indique el indice numerico de la base de datos');
        if (!$tableIndex > 0) {
            exit;
        }
        $table = $dbTables[$tableIndex];

        $fields = DB::getSchemaBuilder()->getColumnListing($table);
        if (!is_array($fields)) {
            $this->info("La tabla indicada no existe");
            return null;
        }
        $dd = [];
        $this->info("Información de la tabla $table");
        foreach ($fields as $campo) {
            $column = DB::connection()->getDoctrineColumn($table, $campo);
//            $type = DB::connection()->getDoctrineColumn($table, $campo)->getType()->getName();
            $dd[] = [$column->getName(), $column->getType()->getName(), $column->getComment()];
        }
        $this->table(['Nombre', 'Tipo', 'Comentario'], $dd);

        $titulo = ucwords(str_replace("_", " ", $table));
        $nombre = $titulo;
        $descripcion = $titulo;
        $modelName = ucfirst(str_replace("_", "", $table));

        $this->info("Verificación de la tabla $table");
        $this->info("Titulo de app: $titulo");
        $this->info("Descripcion de la app: $descripcion");

        if ($this->confirm('Desea cotinuar?')) {

            $f = "";
            $f_insert = "";
            $f_columns = "";
            $f_select = "";
            $f_data = "";
            $f_format = "";
            $pdf_ids = "";
            $pdf_all = "";

            $i = 0;
            foreach ($fields as $campo) {
                $type = DB::connection()->getDoctrineColumn($table, $campo)->getType()->getName();
                switch ($campo) {
                    case 'id':
                        $f_columns .= "\t\t" . '{data: \'' . $campo . '\', title: \'' . $campo . '\', searchable: false, visible: false, type:"num"},' . PHP_EOL;
                        $f_select .= ",$campo";
                        $pdf_ids .= "\t\t" . "// ----------------------------------------------" . PHP_EOL;
                        $pdf_ids .= "\t\t" . "// Field: $campo" . PHP_EOL;
                        $pdf_ids .= "\t\t" . "// ----------------------------------------------" . PHP_EOL;
                        $pdf_ids .= "\t\t" . "\$this->pdf->ln();" . PHP_EOL;
                        $pdf_ids .= "\t\t" . "\$this->pdf->SetFont(\$font, 'B', 12);" . PHP_EOL;
                        $pdf_ids .= "\t\t" . "\$this->pdf->Cell(\$w, \$h, '$campo');" . PHP_EOL;
                        $pdf_ids .= "\t\t" . "\$this->pdf->SetFont(\$font, '', 12);" . PHP_EOL;
                        $pdf_ids .= "\t\t" . "\$this->pdf->Cell(\$w, \$h, \$item->$campo);" . PHP_EOL;

                        $i++;
                        break;
                    case 'created_at':
                    case 'updated_at':
                        $f_select .= ",$campo";
                        $f_columns .= "\t\t" . '{data: \'' . $campo . '\', title: \'' . $campo . '\', searchable: false, visible: false, type:"date"},' . PHP_EOL;
                        $f_format .= $this->get_format($i, $type);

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
                        $f .= ",'$campo'";
                        $f_insert .= "\t\t" . '$item->' . $campo . ' = $request->' . $campo . ';' . PHP_EOL;
                        $f_select .= ",$campo";
                        $f_columns .= $this->get_datatable_column($campo, $type);

                        $pdf_ids .= "\t\t" . "// ----------------------------------------------" . PHP_EOL;
                        $pdf_ids .= "\t\t" . "// Field: $campo" . PHP_EOL;
                        $pdf_ids .= "\t\t" . "// ----------------------------------------------" . PHP_EOL;
                        $pdf_ids .= "\t\t" . "\$this->pdf->ln();" . PHP_EOL;
                        $pdf_ids .= "\t\t" . "\$this->pdf->SetFont(\$font, 'B', 12);" . PHP_EOL;
                        $pdf_ids .= "\t\t" . "\$this->pdf->Cell(\$w, \$h, '$campo');" . PHP_EOL;
                        $pdf_ids .= "\t\t" . "\$this->pdf->SetFont(\$font, '', 12);" . PHP_EOL;
                        $pdf_ids .= "\t\t" . "\$this->pdf->Cell(\$w, \$h, \$item->$campo);" . PHP_EOL;

                        $f_format .= $this->get_format($i, $type);
                        $f_data .= $this->get_bs($campo, $type, $template_folder);
                        $i++;
                        break;
                }


                $pdf_all .= "\t\t" . "'$campo'," . PHP_EOL;

            }


            $f = substr($f, 1);
            $f_select = substr($f_select, 1);
            $f_columns = substr($f_columns, 0, strlen($f_columns) - 2);

            /**
             * CONSTRUCCION DEL MODELO DE LA BASE DE DATOS
             */
            $content = $this->get_tpl([
                'class' => $modelName,
                'table' => $table,
                'fields' => $f,
            ], 'Model');

            $this->saveFile('model', $modelName . '.php', $content, "Models");
            $output[] = [1, 'modelo', $modelName . '.php'];

            /**
             * Contruccion de la clase controladora
             */
            $content = $this->get_tpl([
                'title' => $titulo,
                'description' => $descripcion,
                'folder' => $folderName,
                'model' => $modelName,
                'name' => $nombre,
                'table' => $table,
                'create_fields' => $f_insert,
                'update_fields' => $f_insert,
                'select_fields' => $f_select,
                'pdf_ids' => $pdf_ids,
                'pdf_all' => $pdf_all,
            ], 'Controller');

            $this->saveFile('controller', $modelName . 'Controller.php', $content, $folderName);
            $output[] = [1, 'controller', $modelName . 'Controller.php'];

            /**
             * Creacion de las pantallas y vistas del modulo
             */
            $content = $this->get_tpl([
                'folder' => $folderName,
                'title' => $titulo,
                'description' => $descripcion,
                'name' => $nombre,
                'model' => $modelName,
                'columns' => $f_columns,
            ], 'index', $template_folder);

            $this->saveFile('index', $modelName . DIRECTORY_SEPARATOR . 'index.blade.php', $content, $folderName);
            $output[] = [1, 'view', $modelName . DIRECTORY_SEPARATOR . 'index.blade.php'];

            /**
             * Cre-acion de la vista de formularoip para CRUD
             */
            $content = $this->get_tpl([
                'fields' => $f_data,
            ], 'form', $template_folder);

            $this->saveFile('index', $modelName . DIRECTORY_SEPARATOR . 'form.blade.php', $content, $folderName);
            $output[] = [1, 'view', $modelName . DIRECTORY_SEPARATOR . 'form.blade.php'];


            /**
             * Agregar las rutas de la aplicación al final del
             * archivo de rutas
             */
            $dd = [];
            $dd[] = [1, "Route::middleware('auth')->get('" . $modelName . "/r', '" . $modelName . "Controller" . "@records')->name('" . $modelName . ".records');"];
            $dd[] = [2, "Route::middleware('auth')->resource('" . $modelName . "', '" . $modelName . "Controller" . "');"];
            $dd[] = [3, "Route::middleware('auth')->get('" . $modelName . "/pdf/{id}', '" . $modelName . "Controller" . "@pdf_id')->name('" . $modelName . ".pdf_id'); "];
            $dd[] = [4, "Route::middleware('auth')->get('" . $modelName . "/pdfall', '" . $modelName . "Controller" . "@pdf_all')->name('" . $modelName . ".pdf_all'); "];
            $dd[] = [5, "Route::middleware('auth')->get('" . $modelName . "/xls', '" . $modelName . "Controller" . "@xls')->name('" . $modelName . ".xls'); "];
            $dd[] = [5, "Route::middleware('auth')->posy('" . $modelName . "/qedit', '" . $modelName . "Controller" . "@qedit')->name('" . $modelName . ".qedit'); "];

            $this->table(['ruta', 'contenido'], $dd);

            if ($this->confirm('Desea agregar las rutas para el modulo ' . $nombre . '?')) {

                $routes = PHP_EOL;
                $routes .= "// ------------------------------------------------------------------" . PHP_EOL;
                $routes .= "//  Description: Rutas para el modulo $nombre " . PHP_EOL;
                $routes .= "//  Created by modulo:simple helper " . PHP_EOL;
                $routes .= "//  Created at " . Carbon::now() . PHP_EOL;
                $routes .= "// ------------------------------------------------------------------" . PHP_EOL;
                $routes .= "Route::middleware('auth')->get('" . $modelName . "/pdf/{id}', '" . $modelName . "Controller" . "@pdf_id')->name('" . $modelName . ".pdf_id'); " . PHP_EOL;
                $routes .= "Route::middleware('auth')->get('" . $modelName . "/pdfall', '" . $modelName . "Controller" . "@pdf_all')->name('" . $modelName . ".pdf_all'); " . PHP_EOL;
                $routes .= "Route::middleware('auth')->get('" . $modelName . "/xls', '" . $modelName . "Controller" . "@xls')->name('" . $modelName . ".xls'); " . PHP_EOL;
                $routes .= "Route::middleware('auth')->get('" . $modelName . "/r', '" . $modelName . "Controller" . "@records')->name('" . $modelName . ".records'); " . PHP_EOL;
                $routes .= "Route::middleware('auth')->post('" . $modelName . "/r', '" . $modelName . "Controller" . "@qedit')->name('" . $modelName . ".qedit'); " . PHP_EOL;
                $routes .= "Route::middleware('auth')->resource('" . $modelName . "', '" . $modelName . "Controller" . "');" . PHP_EOL;
                $routes .= "// ------------------------------------------------------------------" . PHP_EOL;
//                Route::post('Sysapps/qedit', 'SysappsController@qedit')->name('Sysapps.qedit');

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
                    'icon' => 'nc-layout-11'
                ]);
            }
            $app = sys_apps::where('areaid', $area->id)->where('nombre', $titulo)->first();
            if (is_null($app)) {
                sys_apps::create([
                    'areaid' => $area->id,
                    'nombre' => $titulo,
                    'descripcion' => $descripcion,
                    'status' => true,
                    'icon' => 'nc-atom',
                    'version' => 0,
                    'route' => $modelName . ".index",
                    'grupo' => "",
                    'color' => ""
                ]);
            } else {
                $app->version += 1;
                $app->save();
            }

            $this->info('Módulo generado con los siguientes resultados');
            $this->table(['indice', 'tipo', 'nombre'], $output);
        }

        $this->info('Fin de la aplicación');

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
    function get_bs($campo, $type, $template_folder = "")
    {

        $label = str_replace("_", " ", $campo);
        $label = ucfirst($label);
        $tmp = PHP_EOL;

        switch ($type) {
            //SmartAmin
            case 'text':
                $tmp .= "\t\t" . '<section class="col col-6">' . PHP_EOL;
                $tmp .= "\t\t" . '<label class="label" for="' . $campo . '">' . $label . '</label>' . PHP_EOL;
                $tmp .= "\t\t" . '<label class="textarea">' . PHP_EOL;
                $tmp .= "\t\t" . '<textarea class="form-control" name="' . $campo . '" id="' . $campo . '" rows="3">{!! (isset($item->' . $campo . ') && $item->' . $campo . '!="")?$item->' . $campo . ':"" !!}</textarea>' . PHP_EOL;
                $tmp .= "\t\t" . '</label>' . PHP_EOL;
                $tmp .= "\t\t" . '</section>' . PHP_EOL;
                break;
            case 'boolean':
                $tmp .= "\t\t" . '<section>' . PHP_EOL;
                $tmp .= "\t\t" . '<label class="checkbox">' . $label . PHP_EOL;
                $tmp .= "\t\t" . '<input type="checkbox" name="' . $campo . '" id="' . $campo . '" value="S" {!! (isset($item->' . $campo . ') && $item->' . $campo . '!="")?"checked":"" !!} /><i></i>' . PHP_EOL;
                $tmp .= "\t\t" . '</label>' . PHP_EOL;
                $tmp .= "\t\t" . '</section>' . PHP_EOL;
                break;
//
//            case 'boolean.old2':
//                $tmp .= "\t\t" . '<div class="col-md-6">' . PHP_EOL;
//                $tmp .= "\t\t" . '<div class="form-group form-check">' . PHP_EOL;
//                $tmp .= "\t\t" . '<input class="form-control" type="checkbox" name="' . $campo . '" id="' . $campo . '" value="S" {!! (isset($item->' . $campo . ') && $item->' . $campo . '!="")?"checked":"" !!} data-toggle="switch" data-on-color="info" data-off-color="info" data-on-text="<i class=\'fa fa-check\'></i>" data-off-text="<i class=\'fa fa-times\'></i>"/>' . PHP_EOL;
//                $tmp .= "\t\t" . '<label for="' . $campo . '">' . $label . '</label>' . PHP_EOL;
//                $tmp .= "\t\t" . '</div>' . PHP_EOL;
//                $tmp .= "\t\t" . '</div>' . PHP_EOL;
//                break;
//            case 'boolean.old':
//
//                $tmp .= "\t\t" . '<div class="col-md-6">' . PHP_EOL;
//                $tmp .= "\t\t" . '<div class="form-group form-check">' . PHP_EOL;
//                $tmp .= "\t\t" . '<input class="form-control" type="checkbox" name="' . $campo . '" id="' . $campo . '" value="{!! (isset($item->' . $campo . ') && $item->' . $campo . '!="")?$item->' . $campo . ':"" !!}" />' . PHP_EOL;
//                $tmp .= "\t\t" . '<label for="' . $campo . '">' . $label . '</label>' . PHP_EOL;
//                $tmp .= "\t\t" . '</div>' . PHP_EOL;
//                $tmp .= "\t\t" . '</div>' . PHP_EOL;
//
//                break;
//            case 'text.old':
//                $tmp .= "\t\t" . '<div class="col-md-6">' . PHP_EOL;
//                $tmp .= "\t\t" . '<div class="form-group">' . PHP_EOL;
//                $tmp .= "\t\t" . '<label for="' . $campo . '">' . $label . '</label>' . PHP_EOL;
//                $tmp .= "\t\t" . '<textarea class="form-control" name="' . $campo . '" id="' . $campo . '" rows="3">{!! (isset($item->' . $campo . ') && $item->' . $campo . '!="")?$item->' . $campo . ':"" !!}</textarea>' . PHP_EOL;
//                $tmp .= "\t\t" . '</div>' . PHP_EOL;
//                $tmp .= "\t\t" . '</div>' . PHP_EOL;
//                break;
//            case 'integer':
//                $tmp .= "\t\t" . '<div class="col-md-6">' . PHP_EOL;
//                $tmp .= "\t\t" . '<div class="form-group">' . PHP_EOL;
//                $tmp .= "\t\t" . '<label for="' . $campo . '">' . $label . '</label>' . PHP_EOL;
//                $tmp .= "\t\t" . '<input class="form-control" type="number" name="' . $campo . '" id="' . $campo . '" value="{!! (isset($item->' . $campo . ') && $item->' . $campo . '!="")?$item->' . $campo . ':"" !!}" />' . PHP_EOL;
//                $tmp .= "\t\t" . '</div>' . PHP_EOL;
//                $tmp .= "\t\t" . '</div>' . PHP_EOL;
//                break;
//            case 'datetime':
//                $tmp .= "\t\t" . '<div class="col-md-6">' . PHP_EOL;
//                $tmp .= "\t\t" . '<div class="form-group">' . PHP_EOL;
//                $tmp .= "\t\t" . '<label for="' . $campo . '">' . $label . '</label>' . PHP_EOL;
//                $tmp .= "\t\t" . '<input class="form-control datetime" type="text" name="' . $campo . '" id="' . $campo . '" value="{!! (isset($item->' . $campo . ') && $item->' . $campo . '!="")?$item->' . $campo . ':"" !!}" />' . PHP_EOL;
//                $tmp .= "\t\t" . '</div>' . PHP_EOL;
//                $tmp .= "\t\t" . '</div>' . PHP_EOL;
//                break;
//            case 'date':
//                $tmp .= "\t\t" . '<div class="col-md-6">' . PHP_EOL;
//                $tmp .= "\t\t" . '<div class="form-group">' . PHP_EOL;
//                $tmp .= "\t\t" . '<label for="' . $campo . '">' . $label . '</label>' . PHP_EOL;
//                $tmp .= "\t\t" . '<input class="form-control date" type="text" name="' . $campo . '" id="' . $campo . '" value="{!! (isset($item->' . $campo . ') && $item->' . $campo . '!="")?$item->' . $campo . ':"" !!}" />' . PHP_EOL;
//                $tmp .= "\t\t" . '</div>' . PHP_EOL;
//                $tmp .= "\t\t" . '</div>' . PHP_EOL;
//                break;
            default:
                $tmp .= "\t\t" . '<section class="col col-6">' . PHP_EOL;
                $tmp .= "\t\t" . '<label class="label" for="' . $campo . '">' . $label . '</label>' . PHP_EOL;
                $tmp .= "\t\t" . '<label class="input">' . PHP_EOL;
                $tmp .= "\t\t" . '<input type="text" name="' . $campo . '" id="' . $campo . '" value="{!! (isset($item->' . $campo . ') && $item->' . $campo . '!="")?$item->' . $campo . ':"" !!}" />' . PHP_EOL;
                $tmp .= "\t\t" . '</label>' . PHP_EOL;
                $tmp .= "\t\t" . '</section>' . PHP_EOL;
                break;
        }


        return $tmp;
    }

    private
    function get_format($i, $type)
    {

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

    private function get_datatable_column($campo, $type)
    {
        $tmp = "";
        $label = ucwords(str_replace("_", " ", $campo));
        switch ($type) {
            case  'integer':
            case  'double':
            case  'real':
                $tmp = "\t\t" . '{data: \'' . $campo . '\', title: \'' . $label . '\', searchable: true, visible: true, type:"num"},' . PHP_EOL;
                break;
            case  'date':
            case  'datetime':
            case  'timestamp':
                $tmp = "\t\t" . '{data: \'' . $campo . '\', title: \'' . $label . '\', searchable: true, visible: true, type:"date"},' . PHP_EOL;
                break;
            default:
                $tmp = "\t\t" . '{data: \'' . $campo . '\', title: \'' . $label . '\', searchable: true, visible: true},' . PHP_EOL;
                break;
        }
        return $tmp;
    }

}
