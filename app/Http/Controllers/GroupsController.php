<?php

namespace App\Http\Controllers;

use App\Models\GroupApp;
use App\Models\Groups;
use App\Services\Audit\AuditLogger;
use Codedge\Fpdf\Fpdf\Fpdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;
use function Luepow\array_as_table;
use function Luepow\set_excel;

class GroupsController extends Controller
{


    public $fpdf;
    public $title;
    public $description;
    public $privileges = [];

    function __construct(fpdf $fpdf)
    {
        $this->pdf = $fpdf;
        $this->title = 'Grupo De Usuarios';
        $this->description = 'Grupo de usuarios';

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

        return view('mods.Groups.index', compact('title', 'description', 'privileges'));
    }

    /**
     * Retorna la vista principal del home
     *
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function home()
    {
        $title = $this->title;
        $description = $this->description;
        $privileges = $this->privileges;

        return view('mods.Groups.home', compact('title', 'description', 'privileges'));
    }

    /**
     * retorna la voista del foirmulario de replaciones
     *
     * @param Request $request
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function relacion(Request $request)
    {

        $item = Groups::find($request->id);

        return view('mods.Groups.relacion', compact('item'));
    }

    /**
     * Crea las relaciones, segun la data suministrada desde el formulario
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function setApps(Request $request)
    {

        try {
            if ($request->group != null) {

                $before = $this->appsOf($request->group);

                DB::select("DELETE FROM groups_apps WHERE group_id = $request->group and id>0;");

                if ($request->apps != null && count($request->apps) > 0) {

                    foreach ($request->apps as $app_id) {
                        GroupApp::create([
                            'group_id' => $request->group,
                            'app_id' => $app_id,
                        ]);
                    }
                }

                $this->auditApps($request->group, $before);
            }
            return response()->json([true]);

        } catch (\Exception $e) {
            return response()->json([$e->getMessage()], 404);
        }
    }

    /**
     * null si la consulta falla: la auditoria no debe cortar la asignacion.
     */
    private function appsOf($groupId)
    {
        try {
            return DB::table('groups_apps as ga')
                ->join('sys_apps as a', 'a.id', '=', 'ga.app_id')
                ->where('ga.group_id', $groupId)
                ->orderBy('a.id')
                ->pluck('a.nombre', 'a.id')
                ->all();
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function auditApps($groupId, $before)
    {
        try {
            $after = $this->appsOf($groupId);

            if ($before === null || $after === null) {
                return;
            }

            $changes = AuditLogger::listDiff($before, $after);

            if (empty($changes['added']) && empty($changes['removed'])) {
                return;
            }

            $group = Groups::find($groupId);

            app(AuditLogger::class)->log('admin.group.apps_changed', [
                'description' => 'Cambió las aplicaciones del grupo #' . $groupId . ($group ? ' (' . $group->nombre . ')' : ''),
                'entity_type' => 'groups',
                'entity_id'   => $groupId,
                'changes'     => ['aplicaciones' => $changes],
            ]);
        } catch (\Throwable $e) {
        }
    }


    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        return view('mods.Groups.form')->with([
            'oper' => 'add',
            'item' => null,
            'title' => 'Nuevo registro',
            'route' => route('Groups.store')
        ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        try {

            $item = new Groups();
            $item->nombre = $request->nombre;

            $item->save();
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
        $item = Groups::find($id);
        return view('mods.Groups.form')->with([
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
        $item = Groups::find($id);
        return view('mods.Groups.form')->with([
            'oper' => 'edit',
            'item' => $item,
            'title' => 'Modificacion de registro',
            'route' => route('Groups.update', ['id' => $id])
        ]);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request $request
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $item = Groups::find($id);
        if ($item !== null) {
            $item->nombre = $request->nombre;

            $item->save();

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
        $item = Groups::find($id);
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

            $model = Groups::query();
            return Datatables::of($model)->toJson();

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

            $item = Groups::findorfail($id);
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
            // Field: nombre
            // ----------------------------------------------
            $this->pdf->ln();
            $this->pdf->SetFont($font, 'B', 12);
            $this->pdf->Cell($w, $h, 'nombre');
            $this->pdf->SetFont($font, '', 12);
            $this->pdf->Cell($w, $h, $item->nombre);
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

            $items = Groups::all();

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
                    'nombre',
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

            $items = Groups::all();
            set_excel("Groups.xls");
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
                $item = Groups::findorfail($request->pk);
                $item[$request->name] = $request->value;
                $item->save();
                return response()->json(true);
            } catch (\Exception $e) {
                return response()->json($e->getMessage(), 404);
            }
        }

    }


}
