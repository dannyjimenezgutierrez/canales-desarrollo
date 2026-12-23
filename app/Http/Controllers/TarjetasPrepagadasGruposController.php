<?php

namespace App\Http\Controllers;

use App\Models\sys_apps;
use App\Models\SolTdc;
use App\Models\tb_parametros;
use Illuminate\Encryption\Encrypter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Extentions\Utils;
use Yajra\DataTables\DataTables;
use App\Models\Persona;
use App\Models\Cuentas;
use App\Models\PersonaDirecciones;
use App\Models\tbl_cb_telefonos;
use App\Models\cmu_sol_tdc_request;
use App\Models\cmu_sol_tdc_recarga;
use App\Models\cmu_sol_tdc_comisiones;
use App\Models\cmu_sol_tdc_limites;
use App\Models\cmu_sol_tdc_aud;
use App\Models\cmu_sol_tdc_aud_rec;
use App\Models\cmu_sol_tdc_grupo_usuario;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TarjetasPrepagadasGruposController extends Controller
{
    public $title;
    public $description;
    public $privileges = [];

    function __construct()
    {
        $this->title = 'Gestión de Grupo de Usuarios';
        $this->description = 'Gestión de Grupo de usuarios para limites especiales';
    }


    public function index()
    {
        try {
            $user = Auth::user();
            $title = $this->title;
            $description = $this->description;
            $privileges = $this->privileges;

            Utils::MakeLog('TarjetaPrepagada', 'ingreso al modulo', 'El ususario ingreso al modulo de Gestión de Grupo de usuarios', $user->id);

            return view('mods.tarjetasPrepagadas.grupos.index', compact('title', 'description', 'privileges'));

        } catch (\Exception $e) {
            $user = Auth::user();
            Utils::MakeLog('TarjetaPrepagada', 'Error ingreso al modulo', 'Error al ingresar al modulo de Gestión de Grupo de usuarios: ' . $e->getMessage(), $user->id);
            die('En estos momentos no puede ingresar al modulo.');
        }
    }

    public function records(Request $request)
    {
        try {
            $model = cmu_sol_tdc_grupo_usuario::select('*');
            return Datatables::of($model)->make();
        } catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error records', 'Error en el records de grupos de usuarios error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), 1);

        }
    }

    public function create(){
        try {
            $user = Auth::user();

         $title = 'Creación de grupo de usuarios';

         $route =route('tdp.grupos.crear_save');
         Utils::MakeLog('TarjetaPrepagada', 'searchUser', 'El usuario ingreso al modulo de creacion de grupo de limites', $user->id);

         return view('mods.tarjetasPrepagadas.grupos.crearGrupo', compact('title', 'route'));
        } catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error records', 'Error en el records error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), 1);
            die('Ha ocurrido un error.');

        }
    }

    public function create_save(Request $request)
    {
        try {
            $user = Auth::user();

            $grupo = new cmu_sol_tdc_grupo_usuario();
            $min= str_replace(',','',$request->min);
            $max=str_replace(',','',$request->max);
            $men=str_replace(',','',$request->men);

            $grupo->nombre_grupo = $request->nombre;
            $grupo->limite_diario_min= floatval($min);
            $grupo->limite_diario_max= floatval($max);
            $grupo->limite_mensual =   floatval($men);
            $grupo->save();
            Utils::MakeLog("TarjetaPrepagada', 'searchUser", "El usuario creo un grupo: {$grupo->nombre_grupo}", $user->id);


            return response()->json(['ok' => true]);
        } catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error create_save', 'Error en la creacion de grupos error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), 1);
            die('Ha ocurrido un error.');

        }

    }


    public function editar($id){
        try {
            $user = Auth::user();

            $title = 'Editar Grupo de usuarios';
            $route =route('tdp.grupos.editar_save');
            $oper = 'editar';

            $limite=cmu_sol_tdc_grupo_usuario::find($id);
            Utils::MakeLog('TarjetaPrepagada', 'searchUser', 'El usuario ingreso al modulo de edicion de grupo de limites', $user->id);

            return view('mods.tarjetasPrepagadas.grupos.crearGrupo', compact('title', 'route', 'oper', 'limite'));
        } catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error editar', 'Error al entrar a la vista de editar:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), 1);
            die('Ha ocurrido un error.');

        }
    }

    public function editar_save(Request $request)
    {
        try {
            $user = Auth::user();

            $grupo = cmu_sol_tdc_grupo_usuario::find($request->id);

            $min= str_replace(',','',$request->min);
            $max=str_replace(',','',$request->max);
            $men=str_replace(',','',$request->men);

            $grupo->nombre_grupo = $request->nombre;
            $grupo->limite_diario_min= floatval($min);
            $grupo->limite_diario_max= floatval($max);
            $grupo->limite_mensual =   floatval($men);
            $grupo->save();
            Utils::MakeLog('TarjetaPrepagada', 'searchUser', "El usuario edito un grupo: {$grupo->nombre_grupo}", $user->id);

            return response()->json(['ok' => true]);
        } catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error editar_save', 'Error en la edicion de grupos error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), 1);
            die('Ha ocurrido un error.');

        }

    }


    public function eliminar($id){
        try {
            $user = Auth::user();

            $title = 'Eliminar Grupo de Usuarios';
            $route = route('tdp.grupos.eliminar_save');
            $item=cmu_sol_tdc_grupo_usuario::find($id);
            $tarjetas = SolTdc::where('limite_especial',$id)->get();
            Utils::MakeLog('TarjetaPrepagada', 'searchUser', 'El usuario ingreso a la vista de eliminar de tarjeta', $user->id);

            return view('mods.tarjetasPrepagadas.grupos.eliminarGrupo', compact('title', 'route', 'item', 'tarjetas'));
        } catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error eliminar', 'Error en el records error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), 1);
            die('Ha ocurrido un error.');

        }
    }

    public function eliminar_save(Request $request)
    {
        try {
            $user = Auth::user();

            $limite=cmu_sol_tdc_grupo_usuario::findOrFail($request->id);
            $limite->delete();
            DB::select("UPDATE ebanking_new.cmu_sol_tdc  SET limite_especial = 0 WHERE limite_especial = $request->id ");

            Utils::MakeLog('TarjetaPrepagada', 'searchUser', "El usuario elimino el grupo que tenia id: {$request->id}", $user->id);
            return response()->json(['ok' => true]);
        } catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error eliminar save', 'Error en la eliminacion de grupos error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), 1);
            die('Ha ocurrido un error.');

        }

    }


    /**
     * retorna la voista del foirmulario de replaciones
     *
     * @param Request $request
     * @return \Illuminate\Contracts\View\Factory|\Illuminate\View\View
     */
    public function asignar(Request $request)
    {
        try {
            $user = Auth::user();
            $item = cmu_sol_tdc_grupo_usuario::find($request->id);
            $tarjetas=SolTdc::whereIn('limite_especial',[0,$item->id])->get() ;
            $titulo='Asignar Tarjetas a Grupo';
            Utils::MakeLog('TarjetaPrepagada', 'searchUser', 'El usuario ingreso a la vista de asignacion de tarjeta', $user->id);
            return view('mods.tarjetasPrepagadas.grupos.limites_especiales', compact('item', 'titulo', 'tarjetas'));
        }catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error asignar', 'Error al ingresar a la vista de asignar error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), null);
            return response()->json(["ok" => false, "message" => $e->getMessage()]);
        }
    }

    /**
     * Crea las relaciones, segun la data suministrada desde el formulario
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function asignarTarjetas(Request $request)
    {
        try {
            $user = Auth::user();

            if ($request->group != null) {
                $grupo=cmu_sol_tdc_grupo_usuario::find($request->group);

                DB::select("UPDATE ebanking_new.cmu_sol_tdc  SET limite_especial = 0 WHERE limite_especial = $request->group");
                if ($request->td != null && count($request->td) > 0) {
                    foreach ($request->td as $td) {
                        $asignar = SolTdc::find($td);
                        $asignar->limite_especial = $request->group ;
                        $asignar->save();
                        cmu_sol_tdc_aud::create([
                            'user_id' => $user->id,
                            'user_name' => $user->nombre,
                            'solicitud_id' => $asignar->id,
                            'action' => "Crear",
                            'description' => 'El usuario Asigno la tarjeta al grupo: ' . $grupo->nombre_grupo,
                        ]);
                    }
                }
            }

            Utils::MakeLog('TarjetaPrepagada', 'searchUser', 'El usuario asigno una tarjeta ', $user->id);

            return response()->json([true]);

        } catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error asignar', 'Error al asignar tarjetas error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), null);
            return response()->json([$e->getMessage()], 404);
        }
    }



    public function searchUser(Request $request)
    {
        try {
            if (!isset($request->text)) {
                throw new \Exception('No se proporciono texto para la busqueda');
            }
            $usersEbanking = Persona::where('nombrelegal', 'like', '%' . strtoupper($request->text) . '%')->where('FHASTA', Utils::FNCFHASTA())->limit(499)->get();

            return response()->json(["ok" => true, 'users' => $usersEbanking]);
        } catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error Info cliente', 'Error al buscar la infotmacion del cliente error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), null);
            return response()->json(["ok" => false, "message" => $e->getMessage()]);
        }
    }


    public function searchTarjetas($codId)
    {
        try {
            $td = SolTdc::where('cod_cli', $codId)->where('limite_especial', 0)->get();

            $info = [
                'td' => $td,
            ];
            Utils::MakeLog('TarjetaPrepagada', 'searchTarjetas', 'El Usuario busco las tarjetas preagadas en el ebanking', null);
            return response()->json(["ok" => true, 'information' => $info]);

        } catch (\Exception $e) {
            Utils::MakeLog('TarjetaPrepagada', 'Error Info cliente', 'Error al buscar la infotmacion del cliente error:' . $e->getMessage() . ' | file: ' . $e->getFile() . ' | line: ' . $e->getLine(), null);
            return response()->json(["ok" => false, 'message' => $e->getMessage()]);
        }
    }

}
