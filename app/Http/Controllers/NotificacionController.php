<?php

namespace App\Http\Controllers;

//use App\Models\Pdf;
use App\Models\sys_apps;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\DataTables;
use Codedge\Fpdf\Fpdf\Fpdf;
use App\Models\exception_logs;
use App\Models\notificacion;
use Illuminate\Support\Facades\Storage;


class NotificacionController extends Controller
{


    public $title;
    public $description;
    public $privileges = [];

    function __construct()
    {
        $this->title = 'Notificacion';
        $this->description = 'Subida de archivo para el Dashboard principal.';

        $this->privileges['add'] = true;
        $this->privileges['edit'] = true;
        $this->privileges['delete'] = true;
        $this->privileges['xls'] = true;

    }



    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        try {
            $title = $this->title;
            $description = $this->description;
            $privileges = $this->privileges;


            return view('mods.notificacion.index', compact('title', 'description', 'privileges'));

        }catch (\Exception $e) {
            $this->logs('Index Notificacion: ' . $e->getMessage(), $e->getLine(), $e->getFile());
            return response()->json('Error de al iniciar la vista');

        }
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        try {
            $user= Auth::user();
            $title='Subida de Archivo para la notificacion';

            return view('mods.notificacion.form')->with([
                'title' => $title,
                'id' => $user->id,
                'route' => route('notificacion.store')
            ]);

        }catch (\Exception $e) {
            $this->logs('Create view Notificacion: ' . $e->getMessage(), $e->getLine(), $e->getFile());

            return response()->json('Error de al iniciar la vista');
        }
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        try {
            $user = Auth::user();
            $archivo = notificacion::first();
            if($archivo != null){
                Storage::disk('local')->delete($user->file_path);
                $archivo->delete();
            }

            $file = $request->file('archivo');

            if ($file->getSize() > 2000000) {
                throw new \Exception('El archivo debe ser MENOR a 2MB');
            }

            $fileName = 'ImagenDeNotifiacion.'.$file->getClientOriginalExtension();

            if ($file->getClientOriginalExtension() != 'jpg' && $file->getClientOriginalExtension() != 'jpeg')
                throw new \Exception('El archivo debe ser JPG o JPEG');
            $destinationPath = public_path($fileName);

            $s = new notificacion();
            $s->file_path=$destinationPath;
            $s->file_name=$fileName;
            $s->file_description=$request->descripcion;
            $s->file_size= $file->getSize();
            $s->file_type=$file->getClientOriginalExtension();
            $s->user_id=$user->id;
            $s->user_name=$user->nombre .' '.$user->apellido;
            $s->save();

            $file->move(public_path(),$fileName);

            return response()->json(['ok' => true]);

        }catch (\Exception $e) {
            $this->logs('Store Upload file Notificacion: ' . $e->getMessage(), $e->getLine(), $e->getFile());
            return response()->json(['ok' => false, 'msg' =>'Error en el Guardado de Archivo: '.$e->getMessage() ]);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }


    public function destroy_view($id)
    {
        try {
            $title = 'Eliminar archivo de notificación';
            $route = route('notificacion.destroy');
            $id = notificacion::find($id);

            return view('mods.notificacion.delete', compact('title', 'route', 'id'));

        }catch (\Exception $e) {
            $this->logs('Delete View Notificacion: ' . $e->getMessage(), $e->getLine(), $e->getFile());
            return response()->json('Error al ingresar a la vista.');

        }
    }


    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy(Request $request)
    {
        try {
            $id = notificacion::find($request->id);
            Storage::disk('local')->delete($id->file_path);
            $id->delete();
            return response()->json(['ok' => true]);

        }catch (\Exception $e) {
            $this->logs('Delete Notificacion: ' . $e->getMessage(), $e->getLine(), $e->getFile());
            return response()->json('Error al borrar la data.');

        }
    }

    public function records()
    {
        try {

            $model = notificacion::query();
            return Datatables::of($model)->make();

        } catch (\Exception $e) {
            $this->logs('records Notificacion: ' . $e->getMessage(), $e->getLine(), $e->getFile());

            return response()->json($e->getMessage());
        }
    }


    private function logs($mensaje= null , $linea = null, $archivo=null)
    {
       try {
           $user = Auth::user();
           $logs = new exception_logs();
           $logs->user_id = 1;
           $logs->user_name = $user->nombre . ' ' . $user->apellido;
           $logs->mensaje =$mensaje;
           $logs->linea = $linea;
           $logs->archivo = $archivo;
           $logs->save();
       }catch (\Exception $e) {
       }
    }


}
